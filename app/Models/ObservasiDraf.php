<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Draf formulir Tambah Observasi milik satu guru (hasil autosave).
 */
class ObservasiDraf extends Model
{
    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $table = 'observasi_draf';

    protected $fillable = [
        'guru_id',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    /** Ambil satu nilai isian draf, misalnya nilai('anak_id'). */
    public function nilai(string $kolom, mixed $bawaan = null): mixed
    {
        return $this->data[$kolom] ?? $bawaan;
    }
}