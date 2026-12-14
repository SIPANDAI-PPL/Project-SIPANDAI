<?php

namespace App\Support\Laporan;

use App\Models\Laporan;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * PBI-21 Nama berkas ekspor laporan.
 *
 * Pola: laporan_{jenis}_{Nama}_{Periode}.{ekstensi}
 * - Nama: nama lengkap anak, atau kelompok + nama kelas, hanya huruf dan angka dipisah "-".
 * - Periode: Y-m jika dalam bulan yang sama, Y-m-d_Y-m-d jika beda bulan.
 * Contoh: laporan_anak_Belinda-Hasanah_2026-10.pdf, laporan_kelas_TK-A-Melati_2026-10-01_2026-11-15.xlsx
 */
class NamaBerkasLaporan
{
    private const EKSTENSI = ['pdf', 'xlsx'];

    public static function buat(Laporan $laporan, string $ekstensi): string
    {
        if (! in_array($ekstensi, self::EKSTENSI, true)) {
            throw new InvalidArgumentException("Ekstensi berkas laporan tidak didukung: {$ekstensi}.");
        }

        return sprintf(
            'laporan_%s_%s_%s.%s',
            $laporan->jenis,
            self::nama($laporan),
            self::periode($laporan),
            $ekstensi,
        );
    }

    private static function nama(Laporan $laporan): string
    {
        $teks = $laporan->jenis === 'anak'
            ? (string) $laporan->anak?->nama
            : trim($laporan->kelas?->kelompok.' '.$laporan->kelas?->nama_kelas);

        $nama = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($teks)), '-');

        return $nama !== '' ? $nama : 'Tanpa-Nama';
    }

    private static function periode(Laporan $laporan): string
    {
        $mulai = $laporan->periode_mulai;
        $selesai = $laporan->periode_selesai;

        return $mulai->format('Y-m') === $selesai->format('Y-m')
            ? $mulai->format('Y-m')
            : $mulai->format('Y-m-d').'_'.$selesai->format('Y-m-d');
    }
}
