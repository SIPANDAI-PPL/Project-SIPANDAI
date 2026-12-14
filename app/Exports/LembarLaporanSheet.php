<?php

namespace App\Exports;

use App\Support\Laporan\IsiLembarLaporan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * PBI-21 Satu lembar Excel laporan ringkasan. Judul blok dicetak tebal.
 * WithStrictNullComparison: angka 0 tetap ditulis 0, bukan sel kosong.
 */
class LembarLaporanSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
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
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $gaya = [];
        foreach ($this->baris as $indeks => $baris) {
            if (count($baris) === 1 && in_array($baris[0], IsiLembarLaporan::JUDUL_BLOK, true)) {
                $gaya[$indeks + 1] = ['font' => ['bold' => true]];
            }
        }

        return $gaya;
    }

    /**
     * Teks dari guru (catatan, rencana) yang diawali "=" disimpan sebagai teks, bukan rumus.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && str_starts_with($value, '=')) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
