<?php

namespace App\Exports;

use App\Support\Laporan\IsiLembarLaporan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * PBI-21 Satu lembar Excel laporan ringkasan.
 *
 * Tata letak tetap tiga kolom (A-C) di semua lembar:
 * - judul laporan digabung A-C, tebal, rata tengah;
 * - judul blok digabung A-C, tebal, rata tengah, berlatar abu tua;
 * - kepala kolom tebal, rata tengah, berlatar abu muda;
 * - baris isi bergaris; sel terakhir baris yang lebih pendek digabung sampai kolom C.
 * WithStrictNullComparison: angka 0 tetap ditulis 0, bukan sel kosong.
 */
class LembarLaporanSheet extends DefaultValueBinder implements FromArray, WithColumnWidths, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    /** Kolom terakhir tabel. Semua lembar memakai tiga kolom. */
    private const KOLOM_AKHIR = 'C';

    /** Lebar kolom dalam satuan karakter Excel. */
    private const LEBAR_KOLOM = ['A' => 36, 'B' => 24, 'C' => 40];

    /** Perkiraan jumlah karakter per baris untuk sel yang digabung A-C. */
    private const KARAKTER_PER_BARIS = 95;

    private const TINGGI_BARIS = 15;

    private const WARNA_GARIS = '94A3B8';

    /** Garis tipis di semua sisi sel. */
    private const GARIS = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_GARIS]]]];

    /** Judul laporan di baris pertama. */
    private const JUDUL_LAPORAN = [
        'font' => ['bold' => true, 'size' => 14],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ];

    /** Judul blok, misalnya "Pola respons per kategori". */
    private const JUDUL_BLOK = [
        'font' => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
    ];

    /** Kepala kolom tabel: tebal, rata tengah, berlatar abu muda (sama dengan PDF). */
    private const KEPALA = [
        'font' => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
    ];

    /** Baris isi: teks panjang turun ke baris berikutnya, rata atas. */
    private const ISI = ['alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true]];

    /** Judul blok yang langsung diikuti isi, bukan baris kepala kolom. */
    private const BLOK_TANPA_KEPALA = [IsiLembarLaporan::JUDUL, IsiLembarLaporan::KESIMPULAN_EVALUASI, 'Ringkasan angka'];

    /**
     * @param  list<list<mixed>>  $baris
     */
    public function __construct(private string $judul, private array $baris) {}

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return $this->baris;
    }

    public function title(): string
    {
        // Batas nama lembar Excel 31 karakter.
        return mb_substr($this->judul, 0, 31);
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return self::LEBAR_KOLOM;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        // Garis bawaan Excel disembunyikan supaya hanya garis tabel yang terlihat.
        $sheet->setShowGridlines(false);
        // Saat dicetak, lebar tabel muat dalam satu halaman A4.
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);

        $kepalaBerikutnya = false;

        foreach ($this->baris as $indeks => $baris) {
            $nomor = $indeks + 1;
            $satuBaris = 'A'.$nomor.':'.self::KOLOM_AKHIR.$nomor;

            if ($this->barisKosong($baris)) {
                $kepalaBerikutnya = false;

                continue;
            }

            if ($baris === [IsiLembarLaporan::JUDUL]) {
                $sheet->mergeCells($satuBaris);
                $sheet->getStyle($satuBaris)->applyFromArray(self::JUDUL_LAPORAN);
                $sheet->getRowDimension($nomor)->setRowHeight(22);

                continue;
            }

            if (count($baris) === 1 && in_array($baris[0], IsiLembarLaporan::JUDUL_BLOK, true)) {
                $sheet->mergeCells($satuBaris);
                $sheet->getStyle($satuBaris)->applyFromArray(self::JUDUL_BLOK);
                $sheet->getStyle($satuBaris)->applyFromArray(self::GARIS);
                $kepalaBerikutnya = ! in_array($baris[0], self::BLOK_TANPA_KEPALA, true);

                continue;
            }

            $this->gabungSelTerakhir($sheet, $baris, $nomor);
            $sheet->getStyle($satuBaris)->applyFromArray(self::ISI);
            $sheet->getStyle($satuBaris)->applyFromArray(self::GARIS);

            if ($kepalaBerikutnya) {
                $sheet->getStyle($satuBaris)->applyFromArray(self::KEPALA);
                $kepalaBerikutnya = false;
            }
        }

        return [];
    }

    /**
     * Teks dari guru (catatan, rencana) yang diawali "=" disimpan sebagai teks, bukan rumus.
     * Persen seperti "33%" disimpan sebagai angka berformat persen agar tidak muncul
     * peringatan "angka disimpan sebagai teks".
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && str_starts_with($value, '=')) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        if (is_string($value) && preg_match('/^\d+(\.\d+)?%$/', $value) === 1) {
            $cell->setValueExplicit(((float) rtrim($value, '%')) / 100, DataType::TYPE_NUMERIC);
            $cell->getStyle()->getNumberFormat()->setFormatCode('0%');

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * Baris dengan kolom kurang dari tiga: sel terakhir digabung sampai kolom C
     * supaya lebar tabel sama di semua baris. Teks panjang di sel gabungan A-C
     * diberi tinggi baris manual karena Excel tidak menyesuaikannya otomatis.
     *
     * @param  list<mixed>  $baris
     */
    private function gabungSelTerakhir(Worksheet $sheet, array $baris, int $nomor): void
    {
        $jumlahKolom = count($baris);

        if ($jumlahKolom >= 3) {
            return;
        }

        $awal = $jumlahKolom === 1 ? 'A' : 'B';
        $sheet->mergeCells($awal.$nomor.':'.self::KOLOM_AKHIR.$nomor);

        if ($jumlahKolom === 1) {
            $jumlahBaris = (int) ceil(mb_strlen((string) $baris[0]) / self::KARAKTER_PER_BARIS);
            $sheet->getRowDimension($nomor)->setRowHeight(max(1, $jumlahBaris) * self::TINGGI_BARIS);
        }
    }

    /**
     * @param  list<mixed>  $baris
     */
    private function barisKosong(array $baris): bool
    {
        return array_filter($baris, fn ($sel) => $sel !== '' && $sel !== null) === [];
    }
}