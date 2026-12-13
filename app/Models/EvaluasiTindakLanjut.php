<?php

namespace App\Models;

use Database\Factories\EvaluasiTindakLanjutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluasiTindakLanjut extends Model
{
    /** @use HasFactory<EvaluasiTindakLanjutFactory> */
    use HasFactory;

    // PBI-18: nilai kesimpulan evaluasi.
    public const KESIMPULAN = [
        'dilanjutkan' => 'Dilanjutkan',
        'diubah' => 'Diubah',
        'dihentikan' => 'Dihentikan',
    ];

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $table = 'evaluasi_tindak_lanjut';

    protected $fillable = [
        'tindak_lanjut_id',
        'tanggal',
        'kesimpulan',
        'catatan',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function labelKesimpulan(): string
    {
        return self::KESIMPULAN[$this->kesimpulan] ?? ucfirst((string) $this->kesimpulan);
    }

    public function tindakLanjut(): BelongsTo
    {
        return $this->belongsTo(TindakLanjut::class, 'tindak_lanjut_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
