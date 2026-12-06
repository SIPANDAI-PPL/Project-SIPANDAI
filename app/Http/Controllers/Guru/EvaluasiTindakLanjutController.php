<?php

namespace App\Http\Controllers\Guru;

use App\Enums\KategoriRespons;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\SimpanEvaluasiTindakLanjutRequest;
use App\Http\Requests\Guru\TautkanObservasiRequest;
use App\Models\EvaluasiTindakLanjut;
use App\Models\Observasi;
use App\Models\RiwayatPerubahan;
use App\Models\TindakLanjut;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EvaluasiTindakLanjutController extends Controller
{
    // Fitur: PBI-18 Evaluasi Tindak Lanjut

    public const STATUS_SELESAI = 'selesai';

    public const STATUS = [
        'direncanakan' => 'Direncanakan',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ];

    private const PER_HALAMAN = 10;

    /**
     * Daftar tindak lanjut untuk dievaluasi. Hanya anak di kelas yang diampu guru (NFR-04).
     * Kartu ringkasan hanya mengikuti filter kelas; filter lain hanya memengaruhi tabel.
     */
    public function index(Request $request): View
    {
        $daftarKelas = $request->user()->kelasDiampu()->orderBy('kelompok')->orderBy('nama_kelas')->get();

        $kelasDipilih = $daftarKelas->firstWhere('id', $request->integer('kelas'));
        $idKelas = $kelasDipilih ? [$kelasDipilih->id] : $daftarKelas->modelKeys();

        $dasar = fn (): Builder => TindakLanjut::query()
            ->whereHas('alternatif.anak', fn (Builder $query) => $query->whereIn('kelas_id', $idKelas));

        $awalPekan = Carbon::today()->startOfWeek(Carbon::MONDAY);
        $ringkasan = [
            'berjalan' => $dasar()->where('status', 'berjalan')->count(),
            'belum_dievaluasi' => $dasar()->where('status', '!=', self::STATUS_SELESAI)->whereDoesntHave('evaluasi')->count(),
            'observasi_pekan_ini' => Observasi::query()
                ->whereIn('tindak_lanjut_id', $dasar()->select('id'))
                ->whereBetween('tanggal', [$awalPekan->toDateString(), $awalPekan->copy()->endOfWeek(Carbon::SUNDAY)->toDateString()])
                ->count(),
            'selesai' => $dasar()->where('status', self::STATUS_SELESAI)->whereHas('evaluasi')->count(),
        ];

        $filter = [
            'cari' => trim((string) $request->query('cari', '')),
            'status' => array_key_exists($request->query('status'), self::STATUS) ? $request->query('status') : '',
            'kesimpulan' => in_array($request->query('kesimpulan'), ['belum', ...array_keys(EvaluasiTindakLanjut::KESIMPULAN)], true)
                ? $request->query('kesimpulan') : '',
            'periode' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('periode')) === 1 ? $request->query('periode') : '',
        ];

        // Kesimpulan evaluasi terakhir (tanggal terbaru, lalu id terbesar) per tindak lanjut.
        $kesimpulanTerakhir = EvaluasiTindakLanjut::query()
            ->select('kesimpulan')
            ->whereColumn('tindak_lanjut_id', 'tindak_lanjut.id')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(1);

        $daftarTindakLanjut = $dasar()
            ->when($filter['cari'] !== '', fn (Builder $query) => $query->whereHas(
                'alternatif.anak',
                fn (Builder $anak) => $anak->where('nama', 'like', '%'.addcslashes($filter['cari'], '%_\\').'%'),
            ))
            ->when($filter['status'] !== '', fn (Builder $query) => $query->where('status', $filter['status']))
            ->when($filter['kesimpulan'] === 'belum', fn (Builder $query) => $query->whereDoesntHave('evaluasi'))
            ->when(
                $filter['kesimpulan'] !== '' && $filter['kesimpulan'] !== 'belum',
                fn (Builder $query) => $query->where($kesimpulanTerakhir, $filter['kesimpulan']),
            )
            ->when($filter['periode'] !== '', function (Builder $query) use ($filter) {
                $awal = Carbon::createFromFormat('Y-m-d', $filter['periode'].'-01')->startOfDay();
                $query->whereBetween('tanggal_mulai', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()]);
            })
            ->withCount('observasi')
            ->with([
                'alternatif.anak.kelas',
                'alternatif.strategi',
                'evaluasi' => fn ($query) => $query->orderByDesc('tanggal')->orderByDesc('id'),
            ])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('guru.evaluasi-tindak-lanjut.index', [
            'daftarKelas' => $daftarKelas,
            'kelasDipilih' => $kelasDipilih,
            'ringkasan' => $ringkasan,
            'filter' => $filter,
            'daftarTindakLanjut' => $daftarTindakLanjut,
        ]);
    }

    /**
     * Detail tindak lanjut: ringkasan, observasi lanjutan tertaut, riwayat evaluasi,
     * dan kandidat observasi untuk modal "Tautkan observasi berikutnya".
     */
    public function show(Request $request, TindakLanjut $tindakLanjut): View
    {
        $this->pastikanAkses($request, $tindakLanjut);

        $tindakLanjut->load([
            'alternatif.aturan.strategiAsal',
            'observasi' => fn ($query) => $query->orderBy('tanggal')->orderBy('id')->with('aktivitas', 'aspek', 'strategi'),
            'evaluasi' => fn ($query) => $query->orderByDesc('tanggal')->orderByDesc('id')->with('pencatat'),
            'riwayatPerubahan' => fn ($query) => $query->whereIn('aksi', ['tambah', 'ubah'])->orderBy('id')->with('pengguna'),
        ]);

        $kandidatObservasi = $this->kandidatObservasi($tindakLanjut, $tindakLanjut->alternatif->anak_id)
            ->with('aktivitas', 'aspek', 'strategi')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('guru.evaluasi-tindak-lanjut.detail', [
            'tindakLanjut' => $tindakLanjut,
            'kandidatObservasi' => $kandidatObservasi,
        ]);
    }

    /**
     * Tautkan beberapa observasi sekaligus. Semua observasi harus milik anak yang sama,
     * bertanggal >= tanggal mulai, dan belum tertaut ke tindak lanjut lain.
     */
    public function tautkan(TautkanObservasiRequest $request, TindakLanjut $tindakLanjut): RedirectResponse
    {
        $ids = array_map('intval', $request->validated('observasi_ids'));
        $anakId = $tindakLanjut->alternatif->anak_id;

        $hasil = DB::transaction(function () use ($ids, $anakId, $request, $tindakLanjut) {
            // Kunci baris agar tidak bentrok dengan evaluasi yang menyelesaikan tindak lanjut bersamaan.
            $terkini = TindakLanjut::query()->lockForUpdate()->findOrFail($tindakLanjut->id);
            if ($terkini->status === self::STATUS_SELESAI) {
                return 'selesai';
            }

            $cocok = $this->kandidatObservasi($terkini, $anakId)->whereKey($ids)->lockForUpdate()->orderBy('tanggal')->get();
            if ($cocok->count() !== count($ids)) {
                return 'tidak-cocok';
            }

            // toBase(): menautkan bukan mengubah isi observasi, jadi diubah_pada tidak ikut berubah.
            Observasi::query()->whereKey($ids)->toBase()->update(['tindak_lanjut_id' => $terkini->id]);

            RiwayatPerubahan::create([
                'dilakukan_oleh' => $request->user()->id,
                'tindak_lanjut_id' => $terkini->id,
                'aksi' => 'tautkan',
                'keterangan' => $cocok->count().' observasi lanjutan ditautkan ('
                    .$cocok->map(fn (Observasi $observasi) => $observasi->tanggal->format('d/m/Y'))->implode(', ').').',
                'waktu' => now(),
            ]);

            return 'berhasil';
        });

        return match ($hasil) {
            'selesai' => $this->tolakSelesai($tindakLanjut),
            'tidak-cocok' => redirect()
                ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
                ->withErrors(['observasi_ids' => 'Sebagian observasi tidak dapat ditautkan karena sudah tertaut ke tindak lanjut lain atau tanggalnya sebelum tanggal mulai. Muat ulang halaman lalu coba lagi.']),
            default => redirect()
                ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
                ->with('status', count($ids).' observasi berhasil ditautkan.'),
        };
    }

    public function lepasTautan(Request $request, TindakLanjut $tindakLanjut, Observasi $observasi): RedirectResponse
    {
        $this->pastikanAkses($request, $tindakLanjut);
        abort_unless((int) $observasi->tindak_lanjut_id === (int) $tindakLanjut->id, 404);

        $hasil = DB::transaction(function () use ($request, $tindakLanjut, $observasi) {
            $terkini = TindakLanjut::query()->lockForUpdate()->findOrFail($tindakLanjut->id);
            if ($terkini->status === self::STATUS_SELESAI) {
                return 'selesai';
            }

            Observasi::query()->whereKey($observasi->id)->where('tindak_lanjut_id', $terkini->id)
                ->toBase()->update(['tindak_lanjut_id' => null]);

            RiwayatPerubahan::create([
                'dilakukan_oleh' => $request->user()->id,
                'tindak_lanjut_id' => $terkini->id,
                'aksi' => 'lepas',
                'keterangan' => 'Tautan observasi '.$observasi->tanggal->format('d/m/Y').' dilepas.',
                'waktu' => now(),
            ]);

            return 'berhasil';
        });

        if ($hasil === 'selesai') {
            return $this->tolakSelesai($tindakLanjut);
        }

        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('status', 'Tautan observasi '.$observasi->tanggal->format('d/m/Y').' berhasil dilepas.');
    }

    public function create(Request $request, TindakLanjut $tindakLanjut): View|RedirectResponse
    {
        $this->pastikanAkses($request, $tindakLanjut);

        if ($tindakLanjut->status === self::STATUS_SELESAI) {
            return $this->tolakSelesai($tindakLanjut);
        }

        return $this->tampilkanFormulir($tindakLanjut, null);
    }

    /**
     * Setiap evaluasi disimpan sebagai baris baru, jadi evaluasi sebelumnya tetap tersimpan.
     * Kesimpulan "dihentikan" atau centang "Tandai selesai" mengubah status tindak lanjut menjadi selesai.
     */
    public function store(SimpanEvaluasiTindakLanjutRequest $request, TindakLanjut $tindakLanjut): RedirectResponse
    {
        $data = $request->validated();

        $evaluasi = DB::transaction(function () use ($data, $request, $tindakLanjut) {
            $terkini = TindakLanjut::query()->lockForUpdate()->findOrFail($tindakLanjut->id);
            if ($terkini->status === self::STATUS_SELESAI) {
                return null;
            }

            $evaluasi = EvaluasiTindakLanjut::create([
                'tindak_lanjut_id' => $terkini->id,
                'tanggal' => $data['tanggal'],
                'kesimpulan' => $data['kesimpulan'],
                'catatan' => $data['catatan'] ?? null,
                'dicatat_oleh' => $request->user()->id,
            ]);

            $selesai = self::menyelesaikan($data, $request);
            if ($selesai) {
                $terkini->update(['status' => self::STATUS_SELESAI]);
            }

            // NFR-08: setiap evaluasi tercatat beserta pengguna dan waktunya.
            RiwayatPerubahan::create([
                'dilakukan_oleh' => $request->user()->id,
                'tindak_lanjut_id' => $terkini->id,
                'aksi' => 'evaluasi',
                'keterangan' => 'Evaluasi '.$evaluasi->tanggal->format('d/m/Y').' dicatat dengan kesimpulan '.$evaluasi->labelKesimpulan().'.'
                    .($selesai ? ' Status tindak lanjut menjadi selesai.' : ''),
                'waktu' => now(),
            ]);

            return $evaluasi;
        });

        if ($evaluasi === null) {
            return $this->tolakSelesai($tindakLanjut);
        }

        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('status', "Evaluasi tindak lanjut untuk {$tindakLanjut->alternatif->anak->nama} berhasil disimpan.");
    }

    public function edit(Request $request, EvaluasiTindakLanjut $evaluasi): View
    {
        $tindakLanjut = $evaluasi->tindakLanjut;
        $this->pastikanAkses($request, $tindakLanjut);

        return $this->tampilkanFormulir($tindakLanjut, $evaluasi);
    }

    /**
     * Perubahan dicatat di riwayat_perubahan (aksi "evaluasi"). Status tindak lanjut hanya
     * mengikuti evaluasi terbaru: bila evaluasi terbaru tidak lagi menyelesaikan, status kembali berjalan.
     */
    public function update(SimpanEvaluasiTindakLanjutRequest $request, EvaluasiTindakLanjut $evaluasi): RedirectResponse
    {
        $data = $request->validated();
        $tindakLanjut = $evaluasi->tindakLanjut;

        $hasil = DB::transaction(function () use ($data, $request, $evaluasi, $tindakLanjut) {
            $terkini = TindakLanjut::query()->lockForUpdate()->findOrFail($tindakLanjut->id);
            $terbaru = self::evaluasiTerbaru($terkini)?->is($evaluasi) ?? false;

            $sebelum = [
                'tanggal' => $evaluasi->tanggal->format('d/m/Y'),
                'kesimpulan' => $evaluasi->labelKesimpulan(),
                'catatan' => $evaluasi->catatan,
            ];

            $evaluasi->fill([
                'tanggal' => $data['tanggal'],
                'kesimpulan' => $data['kesimpulan'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            $perubahan = array_filter([
                $sebelum['tanggal'] !== $evaluasi->tanggal->format('d/m/Y')
                    ? "Tanggal {$sebelum['tanggal']} menjadi ".$evaluasi->tanggal->format('d/m/Y') : null,
                $sebelum['kesimpulan'] !== $evaluasi->labelKesimpulan()
                    ? "Kesimpulan {$sebelum['kesimpulan']} menjadi ".$evaluasi->labelKesimpulan() : null,
                $sebelum['catatan'] !== $evaluasi->catatan ? 'Catatan evaluasi diubah' : null,
            ]);

            if ($terbaru) {
                $selesai = self::menyelesaikan($data, $request);
                if ($selesai && $terkini->status !== self::STATUS_SELESAI) {
                    $terkini->status = self::STATUS_SELESAI;
                    $perubahan[] = 'Status tindak lanjut menjadi selesai';
                } elseif (! $selesai && $terkini->status === self::STATUS_SELESAI) {
                    $terkini->status = $terkini->tanggal_mulai?->isFuture() ? 'direncanakan' : 'berjalan';
                    $perubahan[] = "Status tindak lanjut kembali menjadi {$terkini->status}";
                }
            }

            if ($perubahan === []) {
                return 'tetap';
            }

            $evaluasi->save();
            $terkini->save();

            RiwayatPerubahan::create([
                'dilakukan_oleh' => $request->user()->id,
                'tindak_lanjut_id' => $terkini->id,
                'aksi' => 'evaluasi',
                'keterangan' => 'Evaluasi diubah: '.implode('; ', $perubahan).'.',
                'waktu' => now(),
            ]);

            return 'diubah';
        });

        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('status', $hasil === 'tetap' ? 'Tidak ada perubahan pada evaluasi.' : 'Evaluasi berhasil diubah.');
    }

    private function tampilkanFormulir(TindakLanjut $tindakLanjut, ?EvaluasiTindakLanjut $evaluasi): View
    {
        $tindakLanjut->load(['observasi' => fn ($query) => $query->orderBy('tanggal')->orderBy('id')]);
        $observasi = $tindakLanjut->observasi;

        return view('guru.evaluasi-tindak-lanjut.form', [
            'tindakLanjut' => $tindakLanjut,
            'evaluasi' => $evaluasi,
            // Centang "Tandai selesai" hanya berlaku pada evaluasi baru atau evaluasi terbaru.
            'bisaMenyelesaikan' => $evaluasi === null || (self::evaluasiTerbaru($tindakLanjut)?->is($evaluasi) ?? false),
            'ringkasanRespons' => [
                'jumlah' => $observasi->count(),
                'awal' => $tindakLanjut->kategori_respons_awal,
                'terakhir' => $observasi->last()?->kategori_respons,
                'sebaran' => collect(KategoriRespons::cases())
                    ->mapWithKeys(fn (KategoriRespons $kategori) => [
                        $kategori->value => $observasi->filter(fn (Observasi $item) => $item->kategori_respons === $kategori)->count(),
                    ])
                    ->all(),
            ],
        ]);
    }

    /**
     * Observasi anak yang sama, bertanggal >= tanggal mulai, dan belum tertaut ke tindak lanjut mana pun.
     */
    private function kandidatObservasi(TindakLanjut $tindakLanjut, int $anakId): Builder
    {
        return Observasi::query()
            ->where('anak_id', $anakId)
            ->whereNull('tindak_lanjut_id')
            ->when($tindakLanjut->tanggal_mulai, fn (Builder $query, $mulai) => $query->whereDate('tanggal', '>=', $mulai->toDateString()));
    }

    /**
     * NFR-04: hanya guru pengampu kelas anak.
     */
    private function pastikanAkses(Request $request, TindakLanjut $tindakLanjut): void
    {
        $tindakLanjut->loadMissing('alternatif.anak.kelas', 'alternatif.strategi');
        abort_unless($request->user()->can('kelola', $tindakLanjut->alternatif->anak), 403, 'Akses ditolak.');
    }

    private function tolakSelesai(TindakLanjut $tindakLanjut): RedirectResponse
    {
        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('gagal', 'Tindak lanjut ini sudah selesai, jadi observasi dan evaluasi baru tidak dapat ditambahkan.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function menyelesaikan(array $data, Request $request): bool
    {
        return $data['kesimpulan'] === 'dihentikan' || $request->boolean('tandai_selesai');
    }

    private static function evaluasiTerbaru(TindakLanjut $tindakLanjut): ?EvaluasiTindakLanjut
    {
        return $tindakLanjut->evaluasi()->orderByDesc('tanggal')->orderByDesc('id')->first();
    }
}
