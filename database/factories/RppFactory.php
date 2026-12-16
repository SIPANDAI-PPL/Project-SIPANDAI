<?php

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\Rpp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rpp>
 */
class RppFactory extends Factory
{
    protected $model = Rpp::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tema = fake()->randomElement(['Diriku', 'Keluargaku', 'Binatang', 'Tanaman']);
        $tipe = 'pdf';
        $namaFile = 'rpp-tema-'.strtolower($tema).'.'.$tipe;

        return [
            'kelas_id' => Kelas::factory(),
            // Guru RPP mengikuti guru pengampu kelas.
            'guru_id' => fn (array $atribut) => Kelas::find($atribut['kelas_id'])->guru_id,
            'judul' => 'RPP Tema '.$tema,
            // Nilai jenis: RPPH (harian), RPPM (mingguan/bulanan).
            'jenis' => fake()->randomElement(['RPPH', 'RPPM']),
            'tanggal_mulai' => '2026-11-02',
            'tanggal_selesai' => '2026-11-06',
            'nama_file' => $namaFile,
            'path_file' => 'rpp/'.$namaFile,
            // Nilai tipe_file: pdf.
            'tipe_file' => $tipe,
            // Ukuran file dalam byte.
            'ukuran_file' => fake()->numberBetween(50_000, 2_000_000),
            'catatan' => fake('id_ID')->sentence(),
        ];
    }
}
