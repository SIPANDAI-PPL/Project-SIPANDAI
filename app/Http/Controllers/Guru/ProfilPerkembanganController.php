<?php

namespace App\Http\Controllers\Guru;

use App\Enums\KategoriRespons;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Observasi;
use App\Models\TindakLanjut;
use App\Services\RingkasanPolaResponsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProfilPerkembanganController extends Controller
{
    // Fitur: PBI-13 Profil Perkembangan Anak

    /** Jumlah catatan observasi terbaru yang ditampilkan di profil. */
    private const JUMLAH_CATATAN_TERBARU = 5;

    /** Label status tindak lanjut (nilai kolom tindak_lanjut.status). */
    public const STATUS_TINDAK_LANJUT = [
        'direncanakan' => 'Direncanakan',
        'berjalan' => 'Sedang berjalan',
        'selesai' => 'Selesai',
    ];

    public function __construct(private readonly RingkasanPolaResponsService $ringkasan) {}

    public function show(Request $request, Anak $anak): View|Response
    {
        // NFR-04: hanya guru pengampu kelas anak yang boleh membuka profil (App\Policies\AnakPolicy).
        if (! $request->user()->can('kelola', $anak)) {
            return response()->view('guru.akses-ditolak', [
                'keterangan' => 'Profil perkembangan hanya dapat dilihat oleh guru pengampu kelas anak tersebut.',
            ], 403);
        }

        $anak->load('kelas');

        $observasi = Observasi::query()
            ->where('anak_id', $anak->id)
            ->with(['aspek:id,nama', 'aktivitas:id,nama', 'strategi:id,nama'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $hitungan = $observasi->countBy(fn (Observasi $item) => $item->kategori_respons->value);

        // Strategi yang pernah diterapkan = strategi yang tercatat pada observasi anak.
        $strategiDiterapkan = $observasi
            ->groupBy('strategi_id')
            ->map(fn ($grup) => [
                'nama' => $grup->first()->strategi->nama,
                'jumlah' => $grup->count(),
                'terakhir' => $grup->max('tanggal'),
            ])
            ->sortByDesc('terakhir')
            ->values();

        // Tindak lanjut yang belum selesai (direncanakan atau sedang berjalan).
        $tindakLanjut = TindakLanjut::query()
            ->whereHas('alternatif', fn ($query) => $query->where('anak_id', $anak->id))
            ->where('status', '!=', 'selesai')
            ->with('alternatif.strategi:id,nama')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        return view('guru.profil-anak.show', [
            'anak' => $anak,
            'kelas' => $anak->kelas,
            'statistik' => [
                'total' => $observasi->count(),
                'terakhir' => $observasi->first()?->tanggal,
                'frekuensi' => collect(KategoriRespons::cases())
                    ->mapWithKeys(fn (KategoriRespons $k) => [$k->value => (int) $hitungan->get($k->value, 0)])
                    ->all(),
            ],
            'tren' => $this->ringkasan->trenPerAspek($anak),
            'catatanTerbaru' => $observasi->take(self::JUMLAH_CATATAN_TERBARU)->values(),
            'strategiDiterapkan' => $strategiDiterapkan,
            'tindakLanjut' => $tindakLanjut,
            'labelStatus' => self::STATUS_TINDAK_LANJUT,
        ]);
    }
}
