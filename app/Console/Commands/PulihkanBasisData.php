<?php

namespace App\Console\Commands;

use App\Services\PencadanganBasisDataService;
use Illuminate\Console\Command;

class PulihkanBasisData extends Command
{
    // Fitur: PBI-10 Pencadangan Basis Data Berkala

    protected $signature = 'sipandai:pulihkan-basis-data
                            {file : Nama file cadangan di folder cadangan, contoh sipandai-backup-20261209-010000.sql}
                            {--koneksi= : Koneksi basis data tujuan (kosong = koneksi default)}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Memulihkan basis data SIPANDAI dari file cadangan (.sql)';

    public function handle(PencadanganBasisDataService $pencadangan): int
    {
        $lanjut = $this->option('force') || $this->confirm(
            'Semua tabel di basis data tujuan akan ditimpa dengan isi file cadangan. Lanjutkan?'
        );

        if (! $lanjut) {
            $this->warn('Pemulihan dibatalkan.');

            return self::FAILURE;
        }

        $hasil = $pencadangan->pulihkan((string) $this->argument('file'), $this->option('koneksi') ?: null);

        if (! $hasil['berhasil']) {
            $this->error($hasil['pesan']);

            return self::FAILURE;
        }

        $this->info($hasil['pesan']);

        return self::SUCCESS;
    }
}
