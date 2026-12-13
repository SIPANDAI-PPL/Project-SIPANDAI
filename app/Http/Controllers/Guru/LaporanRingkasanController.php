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

    public function show(Request $request, Laporan $laporan, LaporanRingkasanService $service): View|Response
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

        $hasil = $service->ringkasan($laporan);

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
}
