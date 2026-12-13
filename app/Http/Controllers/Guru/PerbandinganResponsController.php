<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Kelas;
use App\Models\TindakLanjut;
use App\Services\PerbandinganResponsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Validator as ValidatorInstance;
use Illuminate\View\View;

class PerbandinganResponsController extends Controller
{
    // Fitur: PBI-19 Perbandingan Respons Sebelum dan Sesudah Strategi Diterapkan

    /** Nama periode untuk pesan validasi. */
    private const PERIODE = ['sebelum' => 'sebelum strategi', 'sesudah' => 'sesudah strategi'];

    public function __construct(private readonly PerbandinganResponsService $perbandingan) {}

    /**
     * Daftar anak di kelas yang diampu guru (NFR-04), sebagai pintu masuk perbandingan per anak.
     */
    public function index(Request $request): View
    {
        $daftarKelas = Kelas::query()
            ->where('guru_id', $request->user()->id)
            ->with(['anak' => fn ($query) => $query
                ->withCount(['alternatifStrategi as tindak_lanjut_count' => fn ($alternatif) => $alternatif->whereHas('tindakLanjut')])
                ->orderByDesc('aktif')
                ->orderBy('nama')])
            ->orderBy('kelompok')
            ->orderBy('nama_kelas')
            ->get();

        return view('guru.perbandingan-respons.index', ['daftarKelas' => $daftarKelas]);
    }

    /**
     * Perbandingan satu tindak lanjut. Tanpa ?tindak_lanjut= dipakai tindak lanjut dengan tanggal mulai terbaru.
     * Rentang tanggal yang tidak valid diabaikan dan pesannya ditampilkan, tanpa mengalihkan halaman.
     */
    public function show(Request $request, Anak $anak): View|Response
    {
        $kelas = $anak->kelas;

        // NFR-04: hanya guru pengampu kelas anak.
        if ($kelas === null || $kelas->guru_id !== $request->user()->id) {
            return response()->view('guru.akses-ditolak', [
                'keterangan' => 'Perbandingan respons hanya dapat dilihat oleh guru pengampu kelas anak tersebut.',
            ], 403);
        }

        $daftarTindakLanjut = TindakLanjut::query()
            ->whereHas('alternatif', fn ($query) => $query->where('anak_id', $anak->id))
            ->with(['alternatif.strategi', 'alternatif.aturan.strategiAsal'])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $tindakLanjut = $request->filled('tindak_lanjut')
            ? $daftarTindakLanjut->firstWhere('id', (int) $request->query('tindak_lanjut')) ?? abort(404)
            : $daftarTindakLanjut->first();

        $validator = $this->validatorRentang($request);
        $rentang = $this->rentangValid($request, $validator);

        $perbandingan = $tindakLanjut?->tanggal_mulai
            ? $this->perbandingan->bandingkan($tindakLanjut, $rentang)
            : null;

        return view('guru.perbandingan-respons.show', [
            'anak' => $anak,
            'kelas' => $kelas,
            'daftarTindakLanjut' => $daftarTindakLanjut,
            'tindakLanjut' => $tindakLanjut,
            'perbandingan' => $perbandingan,
            'filter' => collect(['sebelum_dari', 'sebelum_sampai', 'sesudah_dari', 'sesudah_sampai'])
                ->mapWithKeys(fn (string $kunci) => [$kunci => (string) $request->query($kunci, '')])
                ->all(),
            'layanan' => $this->perbandingan,
        ])->with('errors', (new ViewErrorBag)->put('default', $validator->errors()));
    }

    private function validatorRentang(Request $request): ValidatorInstance
    {
        $aturan = [];
        $pesan = [];

        foreach (self::PERIODE as $kunci => $nama) {
            foreach (['dari' => 'awal', 'sampai' => 'akhir'] as $ujung => $label) {
                $aturan["{$kunci}_{$ujung}"] = ['nullable', 'date_format:Y-m-d'];
                $pesan["{$kunci}_{$ujung}.date_format"] = "Tanggal {$label} {$nama} tidak valid.";
            }
        }

        $validator = Validator::make($request->query(), $aturan, $pesan);

        $validator->after(function (ValidatorInstance $validator) use ($request) {
            foreach (self::PERIODE as $kunci => $nama) {
                $dari = $request->query("{$kunci}_dari");
                $sampai = $request->query("{$kunci}_sampai");

                if ($this->tanggalValid($dari) && $this->tanggalValid($sampai) && $dari > $sampai) {
                    $validator->errors()->add(
                        "{$kunci}_sampai",
                        "Rentang tanggal {$nama} tidak valid: tanggal awal tidak boleh setelah tanggal akhir.",
                    );
                }
            }
        });

        $validator->passes();

        return $validator;
    }

    /**
     * Rentang per periode; bagian yang tidak valid dikosongkan.
     *
     * @return array{sebelum: array{0: ?string, 1: ?string}, sesudah: array{0: ?string, 1: ?string}}
     */
    private function rentangValid(Request $request, ValidatorInstance $validator): array
    {
        /** @var MessageBag $galat */
        $galat = $validator->errors();
        $rentang = [];

        foreach (array_keys(self::PERIODE) as $kunci) {
            $dari = $request->query("{$kunci}_dari");
            $sampai = $request->query("{$kunci}_sampai");
            $pasanganSalah = $galat->has("{$kunci}_sampai") && $this->tanggalValid($dari) && $this->tanggalValid($sampai);

            $rentang[$kunci] = $pasanganSalah
                ? [null, null]
                : [$this->tanggalValid($dari) ? $dari : null, $this->tanggalValid($sampai) ? $sampai : null];
        }

        return $rentang;
    }

    private function tanggalValid(mixed $nilai): bool
    {
        if (! is_string($nilai) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) !== 1) {
            return false;
        }

        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $nilai));

        return checkdate($bulan, $hari, $tahun);
    }
}
