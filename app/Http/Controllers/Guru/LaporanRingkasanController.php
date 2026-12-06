<?php

namespace App\Http\Controllers\Guru;

use App\Enums\KategoriRespons;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\BuatLaporanRequest;
use App\Models\Anak;
use App\Models\Kelas;
use App\Models\Laporan;
use App\Models\Observasi;
use App\Models\TindakLanjut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LaporanRingkasanController extends Controller
{
    // Fitur: PBI-20 Laporan Ringkasan per Anak dan per Kelas

    public function index(Request $request): View
    {
        $guru = $request->user();

        $daftarKelas = Kelas::query()
            ->where('guru_id', $guru->id)
            ->with(['anak' => fn ($q) => $q->where('aktif', true)->orderBy('nama')])
            ->orderBy('kelompok')
            ->orderBy('nama_kelas')
            ->get();

        $jenis = $request->query('jenis', old('jenis', 'anak'));
        if (! in_array($jenis, ['anak', 'kelas'], true)) {
            $jenis = 'anak';
        }

        $kelasDipilih = $request->query('kelas_id', old('kelas_id', $daftarKelas->first()?->id));
        $kelasAktif = $daftarKelas->firstWhere('id', (int) $kelasDipilih) ?? $daftarKelas->first();

        $daftarAnak = $kelasAktif
            ? $kelasAktif->anak
            : collect();

        $riwayat = Laporan::query()
            ->where('guru_id', $guru->id)
            ->with(['anak:id,nama,nama_panggilan', 'kelas:id,nama_kelas,kelompok'])
            ->latest('dibuat_pada')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('guru.laporan.index', [
            'daftarKelas' => $daftarKelas,
            'daftarAnak' => $daftarAnak,
            'kelasAktif' => $kelasAktif,
            'jenis' => $jenis,
            'anakDipilih' => $request->query('anak_id', old('anak_id')),
            'periodeMulai' => $request->query('periode_mulai', old('periode_mulai')),
            'periodeSelesai' => $request->query('periode_selesai', old('periode_selesai')),
            'riwayat' => $riwayat,
            'laporan' => null,
        ]);
    }

    public function store(BuatLaporanRequest $request): RedirectResponse|Response
    {
        $guru = $request->user();
        $data = $request->validated();

        $kelas = Kelas::query()->where('id', $data['kelas_id'])->where('guru_id', $guru->id)->first();
        if (! $kelas) {
            abort(403, 'Akses ditolak.');
        }

        $anak = null;
        if ($data['jenis'] === 'anak') {
            $anak = Anak::query()->where('id', $data['anak_id'] ?? 0)->where('kelas_id', $kelas->id)->first();
            if (! $anak) {
                abort(403, 'Akses ditolak.');
            }
        }

        $laporan = Laporan::create([
            'guru_id' => $guru->id,
            'jenis' => $data['jenis'],
            'anak_id' => $data['jenis'] === 'anak' ? $anak->id : null,
            'kelas_id' => $kelas->id,
            'periode_mulai' => $data['periode_mulai'],
            'periode_selesai' => $data['periode_selesai'],
        ]);

        return redirect()->route('guru.laporan.show', $laporan);
    }

    public function show(Request $request, Laporan $laporan): View|Response
    {
        $guru = $request->user();

        if ($laporan->guru_id !== $guru->id) {
            abort(403, 'Akses ditolak.');
        }

        $laporan->load(['anak.kelas', 'kelas', 'guru']);

        // NFR-04: pastikan kelas/anak masih milik guru.
        if ($laporan->jenis === 'kelas') {
            $kelas = $laporan->kelas;
            if (! $kelas || $kelas->guru_id !== $guru->id) {
                abort(403, 'Akses ditolak.');
            }
        } else {
            $anak = $laporan->anak;
            if (! $anak || ! $anak->kelas || $anak->kelas->guru_id !== $guru->id) {
                abort(403, 'Akses ditolak.');
            }
        }

        $daftarKelas = Kelas::query()
            ->where('guru_id', $guru->id)
            ->with(['anak' => fn ($q) => $q->where('aktif', true)->orderBy('nama')])
            ->orderBy('kelompok')
            ->orderBy('nama_kelas')
            ->get();

        $kelasAktif = $laporan->jenis === 'kelas'
            ? $daftarKelas->firstWhere('id', $laporan->kelas_id)
            : $daftarKelas->firstWhere('id', $laporan->anak?->kelas_id);

        $daftarAnak = $kelasAktif ? $kelasAktif->anak : collect();

        $riwayat = Laporan::query()
            ->where('guru_id', $guru->id)
            ->with(['anak:id,nama,nama_panggilan', 'kelas:id,nama_kelas,kelompok'])
            ->latest('dibuat_pada')
            ->latest('id')
            ->limit(10)
            ->get();

        $hasil = $laporan->jenis === 'anak'
            ? $this->ringkasanAnak($laporan)
            : $this->ringkasanKelas($laporan);

        return view('guru.laporan.index', [
            'daftarKelas' => $daftarKelas,
            'daftarAnak' => $daftarAnak,
            'kelasAktif' => $kelasAktif,
            'jenis' => $laporan->jenis,
            'anakDipilih' => $laporan->anak_id,
            'periodeMulai' => $laporan->periode_mulai->toDateString(),
            'periodeSelesai' => $laporan->periode_selesai->toDateString(),
            'riwayat' => $riwayat,
            'laporan' => $laporan,
            'hasil' => $hasil,
        ]);
    }

    private function ringkasanAnak(Laporan $laporan): array
    {
        $anak = $laporan->anak;
        $mulai = $laporan->periode_mulai->toDateString();
        $selesai = $laporan->periode_selesai->toDateString();

        $observasi = Observasi::query()
            ->where('anak_id', $anak->id)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->with(['aspek:id,nama', 'strategi:id,nama'])
            ->orderBy('tanggal')
            ->get();

        $total = $observasi->count();
        $sebaran = $this->hitungSebaran($observasi);

        $perAspek = $observasi->groupBy(fn ($o) => $o->aspek?->nama ?? 'Tanpa aspek')
            ->map(function ($items, $nama) {
                return [
                    'nama' => $nama,
                    'total' => $items->count(),
                    'terbanyak' => $this->kategoriTerbanyak($this->hitungSebaran($items)),
                ];
            })->sortBy('nama')->values()->all();

        $strategi = $observasi->groupBy(fn ($o) => $o->strategi?->nama ?? 'Tanpa strategi')
            ->map(function ($items, $nama) {
                $top = $this->kategoriTeratas($this->hitungSebaran($items));
                return [
                    'nama' => $nama,
                    'jumlah' => $items->count(),
                    'respons_terbanyak' => $top
                        ? "{$top['label']} ({$top['jumlah']} dari {$items->count()})"
                        : null,
                ];
            })->sortByDesc('jumlah')->values()->all();

        $tindakLanjut = TindakLanjut::query()
            ->whereHas('alternatif', fn ($q) => $q->where('anak_id', $anak->id))
            ->whereDate('tanggal_mulai', '<=', $selesai)
            ->with(['alternatif.strategi:id,nama', 'evaluasi' => fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('id')])
            ->orderByDesc('tanggal_mulai')
            ->get()
            ->map(function ($tl) use ($mulai, $selesai) {
                $evaluasi = $tl->evaluasi->first(fn ($e) => $e->tanggal && $e->tanggal->toDateString() >= $mulai && $e->tanggal->toDateString() <= $selesai)
                    ?? $tl->evaluasi->first();
                return [
                    'rencana' => $tl->rencana ?: ($tl->alternatif?->strategi?->nama ?? '-'),
                    'status' => $tl->status,
                    'tanggal_mulai' => $tl->tanggal_mulai?->copy()->locale('id')->translatedFormat('j M Y'),
                    'kesimpulan' => $evaluasi?->kesimpulan,
                    'catatan_evaluasi' => $evaluasi?->catatan,
                ];
            })->values()->all();

        $kesimpulan = $this->buatKesimpulanAnak($anak, $sebaran, $strategi, $tindakLanjut, $total);

        return [
            'jenis' => 'anak',
            'anak' => $anak,
            'kelas' => $anak->kelas,
            'total' => $total,
            'sebaran' => $sebaran,
            'perAspek' => $perAspek,
            'strategi' => $strategi,
            'tindakLanjut' => $tindakLanjut,
            'kesimpulan' => $kesimpulan,
            'kosong' => $total === 0,
        ];
    }

    private function ringkasanKelas(Laporan $laporan): array
    {
        $kelas = $laporan->kelas;
        $mulai = $laporan->periode_mulai->toDateString();
        $selesai = $laporan->periode_selesai->toDateString();

        $anakAktif = Anak::query()
            ->where('kelas_id', $kelas->id)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $observasi = Observasi::query()
            ->whereIn('anak_id', $anakAktif->pluck('id'))
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->with(['anak:id,nama,nama_panggilan', 'strategi:id,nama'])
            ->get();

        $total = $observasi->count();
        $sebaran = $this->hitungSebaran($observasi);

        $observasiPerAnak = $observasi->groupBy('anak_id');
        $anakDiobservasi = $observasiPerAnak->keys()->count();

        $tindakLanjut = TindakLanjut::query()
            ->whereHas('alternatif.anak', fn ($q) => $q->where('kelas_id', $kelas->id)->where('aktif', true))
            ->with(['alternatif.anak:id,nama,nama_panggilan'])
            ->get();

        $statusTindakLanjut = [
            'direncanakan' => $tindakLanjut->where('status', 'direncanakan')->count(),
            'berjalan' => $tindakLanjut->where('status', 'berjalan')->count(),
            'selesai' => $tindakLanjut->where('status', 'selesai')->count(),
        ];

        $tindakLanjutPerAnak = $tindakLanjut->groupBy(fn ($tl) => $tl->alternatif?->anak_id);

        $ringkasanPerAnak = $anakAktif->map(function ($anak) use ($observasiPerAnak, $tindakLanjutPerAnak) {
            $items = $observasiPerAnak->get($anak->id, collect());
            $jumlah = $items->count();
            $sebaran = $this->hitungSebaran($items);
            $tl = $tindakLanjutPerAnak->get($anak->id, collect());
            $statusTl = $tl->isEmpty() ? null : ($tl->firstWhere('status', 'berjalan')?->status
                ?? $tl->firstWhere('status', 'direncanakan')?->status
                ?? $tl->firstWhere('status', 'selesai')?->status);

            $top = $jumlah > 0 ? $this->kategoriTeratas($sebaran) : null;

            return [
                'nama' => $anak->nama_panggilan ?: $anak->nama,
                'total' => $jumlah,
                'respons_terbanyak' => $top['label'] ?? null,
                'respons_terbanyak_kode' => $top['kode'] ?? null,
                'belum_diobservasi' => $jumlah === 0,
                'status_tindak_lanjut' => $statusTl,
            ];
        })->values()->all();

        $belumDiobservasi = collect($ringkasanPerAnak)->where('belum_diobservasi', true)->pluck('nama')->values()->all();
        $kesimpulan = $this->buatKesimpulanKelas($belumDiobservasi, $statusTindakLanjut);

        return [
            'jenis' => 'kelas',
            'kelas' => $kelas,
            'jumlahAnak' => $anakAktif->count(),
            'anakDiobservasi' => $anakDiobservasi,
            'total' => $total,
            'sebaran' => $sebaran,
            'statusTindakLanjut' => $statusTindakLanjut,
            'ringkasanPerAnak' => $ringkasanPerAnak,
            'belumDiobservasi' => $belumDiobservasi,
            'kesimpulan' => $kesimpulan,
            'kosong' => $total === 0,
        ];
    }

    private function hitungSebaran($observasi): array
    {
        $total = $observasi->count();
        $hasil = [];
        foreach (KategoriRespons::cases() as $kategori) {
            $jumlah = $observasi->filter(fn ($o) => $o->kategori_respons === $kategori)->count();
            $hasil[$kategori->value] = [
                'label' => $kategori->label(),
                'jumlah' => $jumlah,
                'persen' => $total > 0 ? (int) round(($jumlah / $total) * 100) : 0,
            ];
        }
        return $hasil;
    }

    private function kategoriTerbanyak(array $sebaran): ?string
    {
        return $this->kategoriTeratas($sebaran)['label'] ?? null;
    }

    /**
     * Kategori respons dengan jumlah terbanyak, lengkap dengan kode enum
     * agar tampilan bisa memilih warna chip yang tepat.
     *
     * @return array{kode: string, label: string, jumlah: int}|null
     */
    private function kategoriTeratas(array $sebaran): ?array
    {
        $max = 0;
        $teratas = null;
        foreach ($sebaran as $kode => $item) {
            if ($item['jumlah'] > $max) {
                $max = $item['jumlah'];
                $teratas = ['kode' => $kode, 'label' => $item['label'], 'jumlah' => $item['jumlah']];
            }
        }
        return $teratas;
    }

    private function buatKesimpulanAnak(Anak $anak, array $sebaran, array $strategi, array $tindakLanjut, int $total): string
    {
        if ($total === 0) {
            return "Belum ada data observasi untuk {$anak->nama_panggilan} pada periode ini. Catat observasi terlebih dahulu agar ringkasan dapat disusun.";
        }

        $terbanyak = $this->kategoriTerbanyak($sebaran);
        $namaStrategi = collect($strategi)->pluck('nama')->filter()->take(2)->implode(' dan ');
        $evaluasi = collect($tindakLanjut)->first(fn ($t) => ! empty($t['kesimpulan']));

        $kalimat = "Pada periode ini, respons {$anak->nama_panggilan} paling sering tercatat pada kategori {$terbanyak}.";
        if ($namaStrategi !== '') {
            $kalimat .= " Strategi yang paling sering dipakai adalah {$namaStrategi}.";
        }
        if ($evaluasi) {
            $kalimat .= ' Tindak lanjut memiliki kesimpulan evaluasi: '.ucfirst($evaluasi['kesimpulan']).'.';
        }
        $kalimat .= ' Ringkasan ini berdasarkan data observasi periode terpilih, bukan penilaian tetap terhadap anak.';

        return $kalimat;
    }

    private function buatKesimpulanKelas(array $belumDiobservasi, array $statusTindakLanjut): string
    {
        $jumlahBelum = count($belumDiobservasi);
        $kalimat = 'Ringkasan ini menggambarkan data observasi kelas pada periode terpilih.';

        if ($jumlahBelum > 0) {
            $nama = implode(', ', array_slice($belumDiobservasi, 0, 3));
            $sisa = $jumlahBelum > 3 ? ' dan '.($jumlahBelum - 3).' anak lainnya' : '';
            $kalimat .= " Ada {$jumlahBelum} anak yang belum diobservasi pada periode ini ({$nama}{$sisa}) dan perlu menjadi prioritas.";
        } else {
            $kalimat .= ' Semua anak aktif sudah memiliki observasi pada periode ini.';
        }

        $aktif = $statusTindakLanjut['direncanakan'] + $statusTindakLanjut['berjalan'];
        if ($aktif > 0) {
            $kalimat .= " Terdapat {$aktif} tindak lanjut yang masih perlu dipantau.";
        }

        return $kalimat;
    }

    public static function labelPeriode(Laporan $laporan): string
    {
        $mulai = $laporan->periode_mulai;
        $selesai = $laporan->periode_selesai;
        if ($mulai->format('m Y') === $selesai->format('m Y')) {
            return $mulai->format('j').'–'.$selesai->translatedFormat('j M Y');
        }
        return $mulai->translatedFormat('j M Y').' – '.$selesai->translatedFormat('j M Y');
    }
}
