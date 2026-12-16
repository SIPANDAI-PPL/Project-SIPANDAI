<?php

namespace App\Exports;

use App\Models\Laporan;
use App\Support\Laporan\IsiLembarLaporan;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * PBI-21 Ekspor laporan ringkasan ke Excel: satu lembar per bagian (Observasi, Tindak Lanjut, Evaluasi).
 * Isi lembar disusun IsiLembarLaporan dari $hasil LaporanRingkasanService::ringkasan.
 */
class LaporanRingkasanExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $hasil
     */
    public function __construct(private array $hasil, private Laporan $laporan) {}

    /**
     * @return list<LembarLaporanSheet>
     */
    public function sheets(): array
    {
        $isi = $this->hasil['jenis'] === 'anak'
            ? IsiLembarLaporan::untukAnak($this->hasil, $this->laporan)
            : IsiLembarLaporan::untukKelas($this->hasil, $this->laporan);

        $lembar = [];
        foreach ($isi as $judul => $baris) {
            $lembar[] = new LembarLaporanSheet($judul, $baris);
        }

        return $lembar;
    }
}
