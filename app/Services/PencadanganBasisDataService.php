<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * PBI-10 Pencadangan basis data berkala.
 *
 * Membuat file .sql berisi struktur dan data semua tabel, menyimpannya di disk yang ditentukan
 * (config/pencadangan.php), lalu memeriksa hasilnya. Setiap hasil (berhasil/gagal) dicatat di log
 * channel "pencadangan" (storage/logs/pencadangan-YYYY-MM-DD.log).
 *
 * Dump ditulis dengan PHP (tanpa mysqldump) supaya berjalan sama di container Sail dan di CI.
 * Setiap pernyataan SQL diakhiri ";" di akhir baris, dan nilai teks di-escape oleh PDO sehingga
 * baris baru di dalam data tidak memecah pernyataan. Format ini yang dibaca kembali oleh pulihkan().
 */
class PencadanganBasisDataService
{
    /** Baris terakhir file cadangan. Tanpa baris ini file dianggap tidak lengkap. */
    public const PENANDA_SELESAI = '-- SIPANDAI: pencadangan selesai';

    public const PESAN_BERHASIL = 'Pencadangan basis data berhasil.';

    public const PESAN_DB_TIDAK_TERSEDIA = 'Pencadangan gagal: basis data tidak dapat diakses.';

    public const PESAN_PENYIMPANAN_TIDAK_TERSEDIA = 'Pencadangan gagal: lokasi penyimpanan tidak tersedia.';

    public const PESAN_FILE_TIDAK_LENGKAP = 'Pencadangan gagal: file cadangan tidak lengkap.';

    public const PESAN_PULIHKAN_BERHASIL = 'Pemulihan basis data berhasil.';

    public const PESAN_FILE_TIDAK_DITEMUKAN = 'Pemulihan gagal: file cadangan tidak ditemukan.';

    public const PESAN_FILE_RUSAK = 'Pemulihan gagal: file cadangan tidak lengkap atau rusak.';

    public const PESAN_PULIHKAN_GAGAL = 'Pemulihan gagal: terjadi kesalahan saat menjalankan file cadangan.';

    private const POLA_NAMA_FILE = '/^sipandai-backup-\d{8}-\d{6}\.sql$/';

    private const BARIS_PER_INSERT = 100;

    /**
     * @return array{berhasil: bool, pesan: string, path: ?string, ukuran: int}
     */
    public function cadangkan(): array
    {
        $namaDisk = (string) config('pencadangan.disk');
        $path = $this->pathDiFolder('sipandai-backup-'.now()->format('Ymd-His').'.sql');
        $sementara = tempnam(sys_get_temp_dir(), 'sipandai-backup-');

        if ($sementara === false) {
            return $this->gagal(self::PESAN_PENYIMPANAN_TIDAK_TERSEDIA, 'File sementara tidak dapat dibuat.');
        }

        try {
            // Langkah 1-3: ambil salinan basis data dan tulis ke file sementara.
            try {
                $this->tulisDump($this->koneksi(), $sementara);
            } catch (Throwable $e) {
                return $this->gagal(self::PESAN_DB_TIDAK_TERSEDIA, $e->getMessage());
            }

            if (! $this->berakhirDenganPenanda($sementara)) {
                return $this->gagal(self::PESAN_FILE_TIDAK_LENGKAP, 'Penanda selesai tidak ditemukan.');
            }

            $ukuran = (int) filesize($sementara);

            // Langkah 4: simpan di lokasi yang ditentukan.
            try {
                $disk = Storage::disk($namaDisk);
                $sumber = fopen($sementara, 'rb');
                $tersimpan = $disk->writeStream($path, $sumber);
                if (is_resource($sumber)) {
                    fclose($sumber);
                }
            } catch (Throwable $e) {
                return $this->gagal(self::PESAN_PENYIMPANAN_TIDAK_TERSEDIA, "Disk [{$namaDisk}]: ".$e->getMessage());
            }

            if (! $tersimpan) {
                return $this->gagal(self::PESAN_PENYIMPANAN_TIDAK_TERSEDIA, "File tidak dapat ditulis ke disk [{$namaDisk}] path [{$path}].");
            }

            // Langkah 5: periksa file yang tersimpan.
            if (! $disk->exists($path) || $disk->size($path) !== $ukuran) {
                $disk->delete($path);

                return $this->gagal(self::PESAN_PENYIMPANAN_TIDAK_TERSEDIA, "Ukuran file tersimpan tidak sesuai di path [{$path}].");
            }

            $this->hapusCadanganLama($disk);

            Log::channel('pencadangan')->info(self::PESAN_BERHASIL, [
                'disk' => $namaDisk,
                'path' => $path,
                'ukuran' => $ukuran,
            ]);

            // Langkah 6: file siap dipakai untuk pemulihan.
            return [
                'berhasil' => true,
                'pesan' => self::PESAN_BERHASIL.' File: '.$path,
                'path' => $path,
                'ukuran' => $ukuran,
            ];
        } finally {
            if (is_file($sementara)) {
                @unlink($sementara);
            }
        }
    }

    /**
     * Pulihkan basis data dari file cadangan. Semua tabel yang ada di file akan ditimpa.
     *
     * @param  string  $file  nama file di folder cadangan, atau path lengkap di disk
     * @param  string|null  $koneksi  koneksi tujuan; kosong = koneksi yang dicadangkan
     * @return array{berhasil: bool, pesan: string, jumlah_pernyataan: int}
     */
    public function pulihkan(string $file, ?string $koneksi = null): array
    {
        $disk = Storage::disk((string) config('pencadangan.disk'));
        $path = str_contains($file, '/') ? $file : $this->pathDiFolder($file);

        if (! $disk->exists($path)) {
            return $this->gagalPulihkan(self::PESAN_FILE_TIDAK_DITEMUKAN, "Path [{$path}].");
        }

        $sumber = $disk->readStream($path);

        if (! is_resource($sumber) || ! $this->streamBerakhirDenganPenanda($sumber)) {
            return $this->gagalPulihkan(self::PESAN_FILE_RUSAK, "Path [{$path}].");
        }

        $db = $this->koneksi($koneksi);
        $jumlah = 0;

        try {
            $pernyataan = '';

            while (($baris = fgets($sumber)) !== false) {
                $bersih = rtrim($baris, "\r\n");

                if ($pernyataan === '' && (trim($bersih) === '' || str_starts_with($bersih, '--'))) {
                    continue;
                }

                $pernyataan .= $baris;

                if (str_ends_with(rtrim($bersih), ';')) {
                    $db->unprepared($pernyataan);
                    $pernyataan = '';
                    $jumlah++;
                }
            }
        } catch (Throwable $e) {
            return $this->gagalPulihkan(self::PESAN_PULIHKAN_GAGAL, $e->getMessage());
        } finally {
            fclose($sumber);
            try {
                $db->unprepared('SET FOREIGN_KEY_CHECKS=1;');
            } catch (Throwable) {
                // Koneksi sudah putus; tidak ada yang perlu dikembalikan.
            }
        }

        Log::channel('pencadangan')->info(self::PESAN_PULIHKAN_BERHASIL, [
            'path' => $path,
            'koneksi' => $db->getName(),
            'jumlah_pernyataan' => $jumlah,
        ]);

        return [
            'berhasil' => true,
            'pesan' => self::PESAN_PULIHKAN_BERHASIL.' File: '.$path,
            'jumlah_pernyataan' => $jumlah,
        ];
    }

    private function koneksi(?string $nama = null): Connection
    {
        return DB::connection($nama ?? config('pencadangan.koneksi'));
    }

    private function pathDiFolder(string $namaFile): string
    {
        $folder = trim((string) config('pencadangan.folder'), '/');

        return $folder === '' ? $namaFile : $folder.'/'.$namaFile;
    }

    private function tulisDump(Connection $db, string $file): void
    {
        $tujuan = fopen($file, 'wb');

        if ($tujuan === false) {
            throw new RuntimeException('File sementara tidak dapat dibuka.');
        }

        try {
            $this->tulis($tujuan, "-- Cadangan basis data SIPANDAI\n");
            $this->tulis($tujuan, '-- Basis data: '.$db->getDatabaseName()."\n");
            $this->tulis($tujuan, '-- Dibuat: '.now()->toDateTimeString()."\n\n");
            $this->tulis($tujuan, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($this->daftarTabel($db) as $tabel) {
                $this->tulisTabel($db, $tabel, $tujuan);
            }

            $this->tulis($tujuan, "SET FOREIGN_KEY_CHECKS=1;\n\n".self::PENANDA_SELESAI."\n");
        } finally {
            fclose($tujuan);
        }
    }

    /**
     * @return list<string>
     */
    private function daftarTabel(Connection $db): array
    {
        return array_map(
            fn ($baris) => (string) array_values((array) $baris)[0],
            $db->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"),
        );
    }

    /**
     * @param  resource  $tujuan
     */
    private function tulisTabel(Connection $db, string $tabel, $tujuan): void
    {
        $nama = $this->kutipNama($tabel);
        $struktur = (array) $db->selectOne("SHOW CREATE TABLE {$nama}");

        $this->tulis($tujuan, "-- Tabel {$tabel}\n");
        $this->tulis($tujuan, "DROP TABLE IF EXISTS {$nama};\n");
        $this->tulis($tujuan, $struktur['Create Table'].";\n\n");

        $kolom = null;
        $nilai = [];

        foreach ($db->table($tabel)->cursor() as $baris) {
            $baris = (array) $baris;
            $kolom ??= implode(', ', array_map(fn ($k) => $this->kutipNama($k), array_keys($baris)));
            $nilai[] = '('.implode(', ', array_map(fn ($v) => $this->kutipNilai($db, $v), $baris)).')';

            if (count($nilai) === self::BARIS_PER_INSERT) {
                $this->tulis($tujuan, "INSERT INTO {$nama} ({$kolom}) VALUES ".implode(', ', $nilai).";\n");
                $nilai = [];
            }
        }

        if ($nilai !== []) {
            $this->tulis($tujuan, "INSERT INTO {$nama} ({$kolom}) VALUES ".implode(', ', $nilai).";\n");
        }

        $this->tulis($tujuan, "\n");
    }

    private function kutipNama(string $nama): string
    {
        return '`'.str_replace('`', '``', $nama).'`';
    }

    private function kutipNilai(Connection $db, mixed $nilai): string
    {
        if ($nilai === null) {
            return 'NULL';
        }

        if (is_bool($nilai)) {
            return $nilai ? '1' : '0';
        }

        // PDO::quote (mysql_real_escape_string) juga meng-escape baris baru menjadi \n.
        return $db->getPdo()->quote((string) $nilai);
    }

    /**
     * @param  resource  $tujuan
     */
    private function tulis($tujuan, string $teks): void
    {
        if (fwrite($tujuan, $teks) === false) {
            throw new RuntimeException('Gagal menulis file sementara.');
        }
    }

    private function berakhirDenganPenanda(string $file): bool
    {
        $sumber = fopen($file, 'rb');

        if ($sumber === false) {
            return false;
        }

        try {
            return $this->streamBerakhirDenganPenanda($sumber);
        } finally {
            fclose($sumber);
        }
    }

    /**
     * Periksa bagian akhir file, lalu kembalikan posisi baca ke awal.
     *
     * @param  resource  $sumber
     */
    private function streamBerakhirDenganPenanda($sumber): bool
    {
        if (! (stream_get_meta_data($sumber)['seekable'] ?? false)) {
            return false;
        }

        fseek($sumber, 0, SEEK_END);
        $ukuran = ftell($sumber);
        $panjang = min($ukuran, 256);
        fseek($sumber, -$panjang, SEEK_END);
        $akhir = $panjang > 0 ? (string) fread($sumber, $panjang) : '';
        rewind($sumber);

        return rtrim($akhir) !== '' && str_ends_with(rtrim($akhir), self::PENANDA_SELESAI);
    }

    private function hapusCadanganLama(Filesystem $disk): void
    {
        $simpan = (int) config('pencadangan.simpan_terakhir');

        if ($simpan <= 0) {
            return;
        }

        $folder = trim((string) config('pencadangan.folder'), '/');

        $lama = collect($disk->files($folder))
            ->filter(fn (string $path) => preg_match(self::POLA_NAMA_FILE, basename($path)) === 1)
            ->sortDesc()
            ->values()
            ->slice($simpan);

        foreach ($lama as $path) {
            $disk->delete($path);
        }
    }

    /**
     * @return array{berhasil: false, pesan: string, path: null, ukuran: int}
     */
    private function gagal(string $pesan, string $detail): array
    {
        Log::channel('pencadangan')->error($pesan, ['detail' => $detail]);

        return ['berhasil' => false, 'pesan' => $pesan, 'path' => null, 'ukuran' => 0];
    }

    /**
     * @return array{berhasil: false, pesan: string, jumlah_pernyataan: int}
     */
    private function gagalPulihkan(string $pesan, string $detail): array
    {
        Log::channel('pencadangan')->error($pesan, ['detail' => $detail]);

        return ['berhasil' => false, 'pesan' => $pesan, 'jumlah_pernyataan' => 0];
    }
}
