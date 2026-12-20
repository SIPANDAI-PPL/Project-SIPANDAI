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

    // PBI-18: nilai status efektivitas evaluasi.
    public const STATUS_EFEKTIVITAS = [
        'berhasil' => 'Berhasil',
        'perlu_penyesuaian' => 'Perlu Penyesuaian',
        'tidak_efektif' => 'Tidak Efektif',
    ];

    // Alias nilai lama (kolom kesimpulan) agar fitur lain tetap kompatibel.
    public const KESIMPULAN = [
        'dilanjutkan' => 'Dilanjutkan',
        'diubah' => 'Diubah',
        'dihentikan' => 'Dihentikan',
    ];

    private const PETA_BARU_KE_LAMA = [
        'berhasil' => 'dilanjutkan',
        'perlu_penyesuaian' => 'diubah',
        'tidak_efektif' => 'dihentikan',
    ];

    private const PETA_LAMA_KE_BARU = [
        'dilanjutkan' => 'berhasil',
        'diubah' => 'perlu_penyesuaian',
        'dihentikan' => 'tidak_efektif',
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
        'guru_id',
        'tanggal_evaluasi',
        'status_efektivitas',
        'catatan_evaluasi',
        'rekomendasi_lanjutan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_evaluasi' => 'date',
        ];
    }

    /**
     * Menyelaraskan kolom baru (spesifikasi terbaru) dengan kolom lama (ERD awal)
     * sehingga penulisan lewat salah satu nama kolom tetap tersimpan di keduanya.
     */
    protected static function booted(): void
    {
        static::saving(function (self $evaluasi) {
            if ($evaluasi->isDirty('tanggal')) {
                $evaluasi->tanggal_evaluasi = $evaluasi->tanggal;
            } elseif ($evaluasi->isDirty('tanggal_evaluasi')) {
                $evaluasi->tanggal = $evaluasi->tanggal_evaluasi;
            }

            if ($evaluasi->isDirty('kesimpulan')) {
                $evaluasi->status_efektivitas = self::PETA_LAMA_KE_BARU[$evaluasi->kesimpulan] ?? $evaluasi->kesimpulan;
            } elseif ($evaluasi->isDirty('status_efektivitas')) {
                $evaluasi->kesimpulan = self::PETA_BARU_KE_LAMA[$evaluasi->status_efektivitas] ?? $evaluasi->status_efektivitas;
            }

            if ($evaluasi->isDirty('catatan')) {
                $evaluasi->catatan_evaluasi = $evaluasi->catatan;
            } elseif ($evaluasi->isDirty('catatan_evaluasi')) {
                $evaluasi->catatan = $evaluasi->catatan_evaluasi;
            }

            if ($evaluasi->isDirty('dicatat_oleh')) {
                $evaluasi->guru_id = $evaluasi->dicatat_oleh;
            } elseif ($evaluasi->isDirty('guru_id')) {
                $evaluasi->dicatat_oleh = $evaluasi->guru_id;
            }
        });
    }

    public function labelStatusEfektivitas(): string
    {
        $nilai = $this->status_efektivitas ?: (self::PETA_LAMA_KE_BARU[$this->kesimpulan] ?? $this->kesimpulan);

        return self::STATUS_EFEKTIVITAS[$nilai] ?? ucfirst((string) $nilai);
    }

    public function labelKesimpulan(): string
    {
        $nilai = $this->kesimpulan ?: (self::PETA_BARU_KE_LAMA[$this->status_efektivitas] ?? $this->status_efektivitas);

        return self::KESIMPULAN[$nilai] ?? ucfirst((string) $nilai);
    }

    public function tindakLanjut(): BelongsTo
    {
        return $this->belongsTo(TindakLanjut::class, 'tindak_lanjut_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    /**
     * Alias relasi lama agar kode lain yang masih memakai nama "pencatat" tetap berjalan.
     */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
