<?php

namespace Database\Factories;

use App\Models\EvaluasiTindakLanjut;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluasiTindakLanjut>
 */
class EvaluasiTindakLanjutFactory extends Factory
{
    protected $model = EvaluasiTindakLanjut::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tindak_lanjut_id' => TindakLanjut::factory(),
            'guru_id' => User::factory(),
            'tanggal_evaluasi' => fake()->dateTimeBetween('-1 month')->format('Y-m-d'),
            // Nilai status efektivitas: berhasil, perlu_penyesuaian, tidak_efektif.
            'status_efektivitas' => fake()->randomElement(array_keys(EvaluasiTindakLanjut::STATUS_EFEKTIVITAS)),
            'catatan_evaluasi' => fake('id_ID')->sentence(),
            'rekomendasi_lanjutan' => null,
        ];
    }
}
