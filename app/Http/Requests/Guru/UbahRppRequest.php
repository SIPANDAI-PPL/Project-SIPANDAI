<?php

namespace App\Http\Requests\Guru;

// Fitur: PBI-6 Kelola Rancangan Pelaksanaan Pembelajaran (RPP)
class UbahRppRequest extends SimpanRppRequest
{
    /** Saat mengubah, file boleh tidak diganti. */
    protected function aturanBerkas(): array
    {
        return ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAKS_KB];
    }
}
