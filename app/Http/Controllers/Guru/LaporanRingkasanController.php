<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\BuatLaporanRequest;
use App\Models\Anak;
use App\Models\Kelas;
use App\Models\Laporan;
use App\Services\LaporanRingkasanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LaporanRingkasanController extends Controller
{
    // Fitur: PBI-20 Laporan Ringkasan per Anak dan per Kelas

    private const PESAN_AKSES_DITOLAK = 'Akses ditolak.';

    private const BATAS_RIWAYAT = 10;

    public function index(Request $request): View
    {
        $guru = $request->user();

        $daftarKelas = $this->daftarKelasGuru($guru->id);

        $jenis = $request->query('jenis', old('jenis', 'anak'));
        if (! in_array($jenis, ['anak', 'kelas'], true)) {
            $jenis = 'anak';
        }

        $kelasDipilih = $request->query('kelas_id', old('kelas_id', $daftarKelas->first()?->id));
        $kelasAktif = $daftarKelas->firstWhere('id', (int) $kelasDipilih) ?? $daftarKelas->first();

        $daftarAnak = $kelasAktif
            ? $kelasAktif->anak
            : collect();

        return view('guru.laporan.index', [
            'daftarKelas' => $daftarKelas,
            'daftarAnak' => $daftarAnak,
            'kelasAktif' => $kelasAktif,
            'jenis' => $jenis,
            'anakDipilih' => $request->query('anak_id', old('anak_id')),
            'periodeMulai' => $request->query('periode_mulai', old('periode_mulai')),
            'periodeSelesai' => $request->query('periode_selesai', old('periode_selesai')),
            'riwayat' => $this->riwayatLaporan($guru->id),
            'laporan' => null,
        ]);
    }

    public function store(BuatLaporanRequest $request): RedirectResponse|Response
    {
        $guru = $request->user();
        $data = $request->validated();

        $kelas = Kelas::query()->where('id', $data['kelas_id'])->where('guru_id', $guru->id)->first();
        if (! $kelas) {
            abort(403, self::PESAN_AKSES_DITOLAK);
        }

        $anak = null;
        if ($data['jenis'] === 'anak') {
            $anak = Anak::query()->where('id', $data['anak_id'] ?? 0)->where('kelas_id', $kelas->id)->first();
            if (! $anak) {
                abort(403, self::PESAN_AKSES_DITOLAK);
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

    public function show(Request $request, Laporan $laporan, LaporanRingkasanService $service): View|Response
    {
        $guru = $request->user();

        $this->pastikanLaporanMilikGuru($laporan, $guru->id);

        $daftarKelas = $this->daftarKelasGuru($guru->id);

        $kelasAktif = $laporan->jenis === 'kelas'
            ? $daftarKelas->firstWhere('id', $laporan->kelas_id)
            : $daftarKelas->firstWhere('id', $laporan->anak?->kelas_id);

        $daftarAnak = $kelasAktif ? $kelasAktif->anak : collect();

        $hasil = $service->ringkasan($laporan);

        return view('guru.laporan.index', [
            'daftarKelas' => $daftarKelas,
            'daftarAnak' => $daftarAnak,
            'kelasAktif' => $kelasAktif,
            'jenis' => $laporan->jenis,
            'anakDipilih' => $laporan->anak_id,
            'periodeMulai' => $laporan->periode_mulai->toDateString(),
            'periodeSelesai' => $laporan->periode_selesai->toDateString(),
            'riwayat' => $this->riwayatLaporan($guru->id),
            'laporan' => $laporan,
            'hasil' => $hasil,
        ]);
    }

    /**
     * NFR-04: laporan, beserta kelas/anaknya, harus masih milik guru yang login.
     */
    private function pastikanLaporanMilikGuru(Laporan $laporan, int $guruId): void
    {
        if ($laporan->guru_id !== $guruId) {
            abort(403, self::PESAN_AKSES_DITOLAK);
        }

        $laporan->load(['anak.kelas', 'kelas', 'guru']);

        $pemilikKelas = $laporan->jenis === 'kelas'
            ? $laporan->kelas?->guru_id
            : $laporan->anak?->kelas?->guru_id;

        if ($pemilikKelas !== $guruId) {
            abort(403, self::PESAN_AKSES_DITOLAK);
        }
    }

    private function daftarKelasGuru(int $guruId): Collection
    {
        return Kelas::query()
            ->where('guru_id', $guruId)
            ->with(['anak' => fn ($q) => $q->where('aktif', true)->orderBy('nama')])
            ->orderBy('kelompok')
            ->orderBy('nama_kelas')
            ->get();
    }

    private function riwayatLaporan(int $guruId): Collection
    {
        return Laporan::query()
            ->where('guru_id', $guruId)
            ->with(['anak:id,nama,nama_panggilan', 'kelas:id,nama_kelas,kelompok'])
            ->latest('dibuat_pada')
            ->latest('id')
            ->limit(self::BATAS_RIWAYAT)
            ->get();
    }
}
