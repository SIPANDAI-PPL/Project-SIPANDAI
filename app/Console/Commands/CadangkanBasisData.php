<?php

namespace App\Console\Commands;

use App\Services\PencadanganBasisDataService;
use Illuminate\Console\Command;

class CadangkanBasisData extends Command
{
    // Fitur: PBI-10 Pencadangan Basis Data Berkala

    protected $signature = 'sipandai:cadangkan-basis-data';

    protected $description = 'Membuat file cadangan (.sql) basis data SIPANDAI di lokasi yang ditentukan';

    public function handle(PencadanganBasisDataService $pencadangan): int
    {
        $hasil = $pencadangan->cadangkan();

        if (! $hasil['berhasil']) {
            $this->error($hasil['pesan']);

            return self::FAILURE;
        }

        $this->info($hasil['pesan']);

        return self::SUCCESS;
    }
}
