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

    public const STATUS_SUDAH_DIEVALUASI = TindakLanjut::STATUS_SUDAH_DIEVALUASI;

    public const STATUS = [
        'direncanakan' => 'Direncanakan',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
        self::STATUS_SUDAH_DIEVALUASI => self::STATUS_SUDAH_DIEVALUASI,
    ];

    private const PER_HALAMAN = 10;

    /** Format tanggal pada pesan dan riwayat perubahan, contoh 26/11/2026. */
    private const FORMAT_TANGGAL = 'd/m/Y';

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
            ->whereIn('status', ['berjalan', self::STATUS_SELESAI, self::STATUS_SUDAH_DIEVALUASI])
            ->whereHas('alternatif.anak', fn (Builder $query) => $query->whereIn('kelas_id', $idKelas));

        $awalPekan = Carbon::today()->startOfWeek(Carbon::MONDAY);
        $ringkasan = [
            'berjalan' => $dasar()->where('status', 'berjalan')->count(),
            'belum_dievaluasi' => $dasar()->whereDoesntHave('evaluasi')->count(),
            'observasi_pekan_ini' => Observasi::query()
                ->whereIn('tindak_lanjut_id', $dasar()->select('id'))
                ->whereBetween('tanggal', [$awalPekan->toDateString(), $awalPekan->copy()->endOfWeek(Carbon::SUNDAY)->toDateString()])
                ->count(),
            'selesai' => $dasar()
                ->whereIn('status', [self::STATUS_SELESAI, self::STATUS_SUDAH_DIEVALUASI])
                ->whereHas('evaluasi')
                ->count(),
        ];

        $filter = [
            'cari' => trim((string) $request->query('cari', '')),
            'status' => array_key_exists($request->query('status'), self::STATUS) ? $request->query('status') : '',
            'status_efektivitas' => in_array($request->query('status_efektivitas'), ['belum', ...array_keys(EvaluasiTindakLanjut::STATUS_EFEKTIVITAS)], true)
                ? $request->query('status_efektivitas') : '',
            'periode' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('periode')) === 1 ? $request->query('periode') : '',
        ];

        // Status efektivitas evaluasi terakhir (tanggal terbaru, lalu id terbesar) per tindak lanjut.
        $statusTerakhir = EvaluasiTindakLanjut::query()
            ->select('status_efektivitas')
            ->whereColumn('tindak_lanjut_id', 'tindak_lanjut.id')
            ->orderByDesc('tanggal_evaluasi')
            ->orderByDesc('id')
            ->limit(1);

        $daftarTindakLanjut = $dasar()
            ->when($filter['cari'] !== '', fn (Builder $query) => $query->whereHas(
                'alternatif.anak',
                fn (Builder $anak) => $anak->where('nama', 'like', '%'.addcslashes($filter['cari'], '%_\\').'%'),
            ))
            ->when($filter['status'] !== '', fn (Builder $query) => $query->where('status', $filter['status']))
            ->when($filter['status_efektivitas'] === 'belum', fn (Builder $query) => $query->whereDoesntHave('evaluasi'))
            ->when(
                $filter['status_efektivitas'] !== '' && $filter['status_efektivitas'] !== 'belum',
                fn (Builder $query) => $query->where($statusTerakhir, $filter['status_efektivitas']),
            )
            ->when($filter['periode'] !== '', function (Builder $query) use ($filter) {
                $awal = Carbon::createFromFormat('Y-m-d', $filter['periode'].'-01')->startOfDay();
                $query->whereBetween('tanggal_mulai', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()]);
            })
            ->withCount('observasi')
            ->with([
                'alternatif.anak.kelas',
                'alternatif.strategi',
                'evaluasi' => fn ($query) => $query->orderByDesc('tanggal_evaluasi')->orderByDesc('id'),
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
            'evaluasi' => fn ($query) => $query->orderByDesc('tanggal_evaluasi')->orderByDesc('id')->with('guru'),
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
            if ($this->tautanTerkunci($terkini->status)) {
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
                    .$cocok->map(fn (Observasi $observasi) => $observasi->tanggal->format(self::FORMAT_TANGGAL))->implode(', ').').',
                'waktu' => now(),
            ]);

            return 'berhasil';
        });

        return match ($hasil) {
            'selesai' => $this->tolakTautanTerkunci($tindakLanjut),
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
            if ($this->tautanTerkunci($terkini->status)) {
                return 'selesai';
            }

            Observasi::query()->whereKey($observasi->id)->where('tindak_lanjut_id', $terkini->id)
                ->toBase()->update(['tindak_lanjut_id' => null]);

            RiwayatPerubahan::create([
                'dilakukan_oleh' => $request->user()->id,
                'tindak_lanjut_id' => $terkini->id,
                'aksi' => 'lepas',
                'keterangan' => 'Tautan observasi '.$observasi->tanggal->format(self::FORMAT_TANGGAL).' dilepas.',
                'waktu' => now(),
            ]);

            return 'berhasil';
        });

        if ($hasil === 'selesai') {
            return $this->tolakTautanTerkunci($tindakLanjut);
        }

        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('status', 'Tautan observasi '.$observasi->tanggal->format(self::FORMAT_TANGGAL).' berhasil dilepas.');
    }

    public function create(Request $request, TindakLanjut $tindakLanjut): View|RedirectResponse
    {
        $this->pastikanAkses($request, $tindakLanjut);

        if (! $this->bisaDievaluasi($tindakLanjut->status)) {
            return $this->tolakEvaluasi($tindakLanjut);
        }

        return $this->tampilkanFormulir($tindakLanjut, null);
    }

    /**
     * Setiap evaluasi disimpan sebagai baris baru, lalu status tindak lanjut diperbarui
     * menjadi "Sudah Dievaluasi".
     */
    public function store(SimpanEvaluasiTindakLanjutRequest $request, TindakLanjut $tindakLanjut): RedirectResponse
    {
        $data = $request->validated();

        $evaluasi = DB::transaction(function () use ($data, $request, $tindakLanjut) {
            $terkini = TindakLanjut::query()->lockForUpdate()->findOrFail($tindakLanjut->id);
            if (! $this->bisaDievaluasi($terkini->status)) {
                return null;
            }

            $evaluasi = EvaluasiTindakLanjut::create([
                'tindak_lanjut_id' => $terkini->id,
                'guru_id' => $request->user()->id,
                'tanggal_evaluasi' => $data['tanggal_evaluasi'],
                'status_efektivitas' => $data['status_efektivitas'],
                'catatan_evaluasi' => $data['catatan_evaluasi'],
                'rekomendasi_lanjutan' => $data['rekomendasi_lanjutan'] ?? null,
            ]);

            $terkini->update(['status' => self::STATUS_SUDAH_DIEVALUASI]);

            // NFR-08: setiap evaluasi tercatat beserta pengguna dan waktunya.
            RiwayatPerubahan::create([
                'dilakukan_oleh' => $request->user()->id,
                'tindak_lanjut_id' => $terkini->id,
                'aksi' => 'evaluasi',
                'keterangan' => 'Evaluasi '.$evaluasi->tanggal_evaluasi->format(self::FORMAT_TANGGAL).' dicatat dengan status efektivitas '.$evaluasi->labelStatusEfektivitas().'. Status tindak lanjut menjadi '.self::STATUS_SUDAH_DIEVALUASI.'.',
                'waktu' => now(),
            ]);

            return $evaluasi;
        });

        if ($evaluasi === null) {
            return $this->tolakEvaluasi($tindakLanjut);
        }

        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('status', 'Evaluasi tindak lanjut berhasil disimpan.');
    }

    public function edit(Request $request, EvaluasiTindakLanjut $evaluasi): View
    {
        $tindakLanjut = $evaluasi->tindakLanjut;
        $this->pastikanAkses($request, $tindakLanjut);

        return $this->tampilkanFormulir($tindakLanjut, $evaluasi);
    }

    /**
     * Perubahan dicatat di riwayat_perubahan (aksi "evaluasi"). Status tindak lanjut
     * tetap "Sudah Dievaluasi" setelah evaluasi diperbarui.
     */
    public function update(SimpanEvaluasiTindakLanjutRequest $request, EvaluasiTindakLanjut $evaluasi): RedirectResponse
    {
        $data = $request->validated();
        $tindakLanjut = $evaluasi->tindakLanjut;

        DB::transaction(function () use ($data, $request, $evaluasi, $tindakLanjut) {
            $terkini = TindakLanjut::query()->lockForUpdate()->findOrFail($tindakLanjut->id);

            $perubahan = self::isiPerubahanEvaluasi($evaluasi, $data);

            if ($terkini->status !== self::STATUS_SUDAH_DIEVALUASI) {
                $terkini->status = self::STATUS_SUDAH_DIEVALUASI;
                $perubahan[] = 'Status tindak lanjut menjadi '.self::STATUS_SUDAH_DIEVALUASI;
            }

            if ($perubahan === []) {
                return;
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
        });

        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('status', 'Evaluasi tindak lanjut berhasil diperbarui.');
    }

    /**
     * Isi evaluasi dengan data baru dan kembalikan daftar perubahan untuk riwayat.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private static function isiPerubahanEvaluasi(EvaluasiTindakLanjut $evaluasi, array $data): array
    {
        $sebelum = [
            'tanggal' => $evaluasi->tanggal_evaluasi?->format(self::FORMAT_TANGGAL) ?? '-',
            'status' => $evaluasi->labelStatusEfektivitas(),
            'catatan' => $evaluasi->catatan_evaluasi,
            'rekomendasi' => $evaluasi->rekomendasi_lanjutan,
        ];

        $evaluasi->fill([
            'tanggal_evaluasi' => $data['tanggal_evaluasi'],
            'status_efektivitas' => $data['status_efektivitas'],
            'catatan_evaluasi' => $data['catatan_evaluasi'],
            'rekomendasi_lanjutan' => $data['rekomendasi_lanjutan'] ?? null,
        ]);

        $tanggalBaru = $evaluasi->tanggal_evaluasi?->format(self::FORMAT_TANGGAL) ?? '-';
        $statusBaru = $evaluasi->labelStatusEfektivitas();

        return array_values(array_filter([
            $sebelum['tanggal'] !== $tanggalBaru ? "Tanggal {$sebelum['tanggal']} menjadi {$tanggalBaru}" : null,
            $sebelum['status'] !== $statusBaru ? "Status efektivitas {$sebelum['status']} menjadi {$statusBaru}" : null,
            $sebelum['catatan'] !== $evaluasi->catatan_evaluasi ? 'Catatan evaluasi diubah' : null,
            $sebelum['rekomendasi'] !== $evaluasi->rekomendasi_lanjutan ? 'Rekomendasi lanjutan diubah' : null,
        ]));
    }

    private function tampilkanFormulir(TindakLanjut $tindakLanjut, ?EvaluasiTindakLanjut $evaluasi): View
    {
        $tindakLanjut->load(['observasi' => fn ($query) => $query->orderBy('tanggal')->orderBy('id')]);
        $observasi = $tindakLanjut->observasi;

        return view('guru.evaluasi-tindak-lanjut.form', [
            'tindakLanjut' => $tindakLanjut,
            'evaluasi' => $evaluasi,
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

    private function bisaDievaluasi(string $status): bool
    {
        return in_array($status, ['berjalan', self::STATUS_SELESAI], true);
    }

    private function tautanTerkunci(string $status): bool
    {
        return in_array($status, [self::STATUS_SELESAI, self::STATUS_SUDAH_DIEVALUASI], true);
    }

    private function tolakEvaluasi(TindakLanjut $tindakLanjut): RedirectResponse
    {
        $pesan = $tindakLanjut->status === self::STATUS_SUDAH_DIEVALUASI
            ? 'Tindak lanjut ini sudah dievaluasi. Ubah data evaluasi yang sudah ada.'
            : 'Tindak lanjut ini belum dapat dievaluasi.';

        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('gagal', $pesan);
    }

    private function tolakTautanTerkunci(TindakLanjut $tindakLanjut): RedirectResponse
    {
        return redirect()
            ->route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut)
            ->with('gagal', 'Tindak lanjut ini sudah selesai atau sudah dievaluasi, jadi tautan observasi tidak dapat diubah.');
    }
}
