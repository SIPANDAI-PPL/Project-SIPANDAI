<?php

namespace App\Support\Laporan;

use App\Models\Laporan;
use App\Services\LaporanRingkasanService;

/**
 * PBI-21 Isi lembar Excel laporan ringkasan.
 *
 * Mengubah $hasil dari LaporanRingkasanService::ringkasan menjadi [nama lembar => daftar baris].
 * Hanya memakai $hasil dan $laporan, tanpa query database. Nilai kosong ditulis "-".
 * Istilah mengikuti tampilan laporan PBI-20.
 */
class IsiLembarLaporan
{
    public const JUDUL = 'Laporan Ringkasan Observasi';

    public const KOSONG = 'Belum ada data.';

    public const KESIMPULAN_EVALUASI = 'Kesimpulan evaluasi';

    private const RESPONS_TERBANYAK = 'Respons terbanyak';

    /** Pemisah antarblok. Baris [] tanpa sel dilewati Laravel Excel, jadi diisi satu sel kosong. */
    private const BARIS_KOSONG = [''];

    /** Judul blok, dicetak tebal oleh LembarLaporanSheet. */
    public const JUDUL_BLOK = [
        self::JUDUL,
        'Pola respons per kategori',
        'Ringkasan per aspek',
        'Strategi yang diterapkan',
        'Tindak lanjut',
        'Evaluasi tindak lanjut',
        self::KESIMPULAN_EVALUASI,
        'Ringkasan angka',
        'Sebaran respons seluruh kelas',
        'Ringkasan per anak',
        'Status tindak lanjut di kelas',
        'Status tindak lanjut per anak',
        'Anak belum diobservasi',
    ];

    /**
     * @param  array<string, mixed>  $hasil  hasil LaporanRingkasanService::ringkasanAnak
     * @return array<string, list<list<mixed>>>
     */
    public static function untukAnak(array $hasil, Laporan $laporan): array
    {
        $identitas = self::identitas('Nama anak', $hasil['anak']->nama, $laporan);

        $observasi = array_merge(
            $identitas,
            self::blok('Pola respons per kategori', ['Kategori respons', 'Jumlah', 'Persen'], self::barisSebaran($hasil['sebaran'])),
            [self::BARIS_KOSONG],
            self::blok('Ringkasan per aspek', ['Aspek', 'Observasi', self::RESPONS_TERBANYAK], array_map(
                fn (array $aspek) => [self::teks($aspek['nama']), $aspek['total'], self::teks($aspek['terbanyak'])],
                $hasil['perAspek'],
            )),
            [self::BARIS_KOSONG],
            self::blok('Strategi yang diterapkan', ['Strategi', 'Dipakai', self::RESPONS_TERBANYAK], array_map(
                fn (array $strategi) => [self::teks($strategi['nama']), $strategi['jumlah'], self::teks($strategi['respons_terbanyak'])],
                $hasil['strategi'],
            )),
        );

        $tindakLanjut = array_merge(
            $identitas,
            self::blok('Tindak lanjut', ['Rencana', 'Status', 'Tanggal mulai'], array_map(
                fn (array $tl) => [self::teks($tl['rencana']), self::teks($tl['status'] ? ucfirst($tl['status']) : null), self::teks($tl['tanggal_mulai'])],
                $hasil['tindakLanjut'],
            )),
        );

        $evaluasi = array_merge(
            $identitas,
            self::blok('Evaluasi tindak lanjut', ['Rencana', self::KESIMPULAN_EVALUASI, 'Catatan evaluasi'], array_map(
                fn (array $tl) => [self::teks($tl['rencana']), self::teks($tl['kesimpulan'] ? ucfirst($tl['kesimpulan']) : null), self::teks($tl['catatan_evaluasi'])],
                $hasil['tindakLanjut'],
            )),
            [self::BARIS_KOSONG],
            [[self::KESIMPULAN_EVALUASI], [self::teks($hasil['kesimpulan'])]],
        );

        return ['Observasi' => $observasi, 'Tindak Lanjut' => $tindakLanjut, 'Evaluasi' => $evaluasi];
    }

    /**
     * @param  array<string, mixed>  $hasil  hasil LaporanRingkasanService::ringkasanKelas
     * @return array<string, list<list<mixed>>>
     */
    public static function untukKelas(array $hasil, Laporan $laporan): array
    {
        $namaKelas = trim(implode(' – ', array_filter([$hasil['kelas']->kelompok, $hasil['kelas']->nama_kelas])));
        $identitas = self::identitas('Kelas', $namaKelas, $laporan);

        $observasi = array_merge(
            $identitas,
            [
                ['Ringkasan angka'],
                ['Jumlah anak aktif', $hasil['jumlahAnak']],
                ['Anak diobservasi', $hasil['anakDiobservasi']],
                ['Total observasi', $hasil['total']],
            ],
            [self::BARIS_KOSONG],
            self::blok('Sebaran respons seluruh kelas', ['Kategori respons', 'Jumlah', 'Persen'], self::barisSebaran($hasil['sebaran'])),
            [self::BARIS_KOSONG],
            self::blok('Ringkasan per anak', ['Anak', 'Observasi', self::RESPONS_TERBANYAK], array_map(
                fn (array $baris) => [
                    self::teks($baris['nama']),
                    $baris['total'],
                    $baris['belum_diobservasi'] ? 'Belum diobservasi' : self::teks($baris['respons_terbanyak']),
                ],
                $hasil['ringkasanPerAnak'],
            )),
        );

        $tindakLanjut = array_merge(
            $identitas,
            self::blok('Status tindak lanjut di kelas', ['Status', 'Jumlah'], [
                ['Direncanakan', $hasil['statusTindakLanjut']['direncanakan']],
                ['Berjalan', $hasil['statusTindakLanjut']['berjalan']],
                ['Selesai', $hasil['statusTindakLanjut']['selesai']],
            ]),
            [self::BARIS_KOSONG],
            self::blok('Status tindak lanjut per anak', ['Anak', 'Status tindak lanjut'], array_map(
                fn (array $baris) => [
                    self::teks($baris['nama']),
                    self::teks($baris['status_tindak_lanjut'] ? ucfirst($baris['status_tindak_lanjut']) : null),
                ],
                $hasil['ringkasanPerAnak'],
            )),
        );

        $evaluasi = array_merge(
            $identitas,
            [[self::KESIMPULAN_EVALUASI], [self::teks($hasil['kesimpulan'])]],
            [self::BARIS_KOSONG],
            self::blok('Anak belum diobservasi', ['Anak'], array_map(
                fn ($nama) => [self::teks($nama)],
                $hasil['belumDiobservasi'],
            )),
        );

        return ['Observasi' => $observasi, 'Tindak Lanjut' => $tindakLanjut, 'Evaluasi' => $evaluasi];
    }

    /**
     * Baris identitas di awal setiap lembar, lalu satu baris kosong.
     *
     * @return list<list<mixed>>
     */
    private static function identitas(string $label, ?string $nama, Laporan $laporan): array
    {
        return [
            [self::JUDUL],
            [$label, self::teks($nama)],
            ['Periode', LaporanRingkasanService::labelPeriode($laporan)],
            self::BARIS_KOSONG,
        ];
    }

    /**
     * Judul blok, baris kepala, lalu isi. Isi kosong diganti satu baris "Belum ada data.".
     *
     * @param  list<string>  $kepala
     * @param  list<list<mixed>>  $isi
     * @return list<list<mixed>>
     */
    private static function blok(string $judul, array $kepala, array $isi): array
    {
        return array_merge([[$judul], $kepala], $isi === [] ? [[self::KOSONG]] : array_values($isi));
    }

    /**
     * @param  array<string, array{label: string, jumlah: int, persen: int}>  $sebaran
     * @return list<list<mixed>>
     */
    private static function barisSebaran(array $sebaran): array
    {
        return array_values(array_map(
            fn (array $item) => [$item['label'], $item['jumlah'], $item['persen'].'%'],
            $sebaran,
        ));
    }

    private static function teks(?string $nilai): string
    {
        return filled($nilai) ? $nilai : '-';
    }
}