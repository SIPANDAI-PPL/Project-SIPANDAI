<?php

namespace App\Http\Controllers\Guru;

use App\Exports\LaporanRingkasanExport;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Services\LaporanRingkasanService;
use App\Support\Laporan\NamaBerkasLaporan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EksporLaporanController extends Controller
{
    // Fitur: PBI-21 Ekspor Laporan PDF dan Excel
    private const PESAN_AKSES_DITOLAK = 'Akses ditolak.';
    /**
     * Unduh laporan yang sudah tampil (PBI-20) sebagai PDF atau Excel.
     * Tidak membuat atau mengubah baris di tabel laporan.
     */
    public function unduh(Request $request, Laporan $laporan, string $format, LaporanRingkasanService $service): Response|RedirectResponse
    {
        $guru = $request->user();

        // Aturan akses sama dengan LaporanRingkasanController::show.
        if ($laporan->guru_id !== $guru->id) {
            abort(403, self::PESAN_AKSES_DITOLAK);
        }

        $laporan->load(['anak.kelas', 'kelas', 'guru']);

        // NFR-04: pastikan kelas/anak masih milik guru.
        if ($laporan->jenis === 'kelas') {
            $kelas = $laporan->kelas;
            if (! $kelas || $kelas->guru_id !== $guru->id) {
                abort(403, self::PESAN_AKSES_DITOLAK);
            }
        } else {
            $anak = $laporan->anak;
            if (! $anak || ! $anak->kelas || $anak->kelas->guru_id !== $guru->id) {
                abort(403, self::PESAN_AKSES_DITOLAK);
            }
        }

        $hasil = $service->ringkasan($laporan);

        if ($hasil['kosong']) {
            return redirect()
                ->route('guru.laporan.show', $laporan)
                ->with('error', 'Tidak ada data pada periode ini. Berkas tidak dibuat.');
        }

        try {
            if ($format === 'pdf') {
                return Pdf::loadView($laporan->jenis === 'anak' ? 'guru.laporan.pdf.anak' : 'guru.laporan.pdf.kelas', compact('hasil', 'laporan'))
                    ->setPaper('a4')
                    ->download(NamaBerkasLaporan::buat($laporan, 'pdf'));
            }

            return Excel::download(new LaporanRingkasanExport($hasil, $laporan), NamaBerkasLaporan::buat($laporan, 'xlsx'));
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('guru.laporan.show', $laporan)
                ->with('error', 'Berkas gagal dibuat. Silakan coba lagi.');
        }
    }
}
