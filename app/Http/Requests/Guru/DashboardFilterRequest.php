<?php

namespace App\Http\Requests\Guru;

use App\Enums\KategoriRespons;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter dashboard guru (PBI-14).
 * Hak akses terhadap kelas diperiksa di DashboardController (NFR-04).
 */
class DashboardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kelas' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'periode' => ['nullable', Rule::in(['pekan-ini', '7', '30', 'semua'])],
            'aspek' => ['nullable', 'integer', 'exists:aspek_perkembangan,id'],
            'aktivitas' => ['nullable', 'integer', 'exists:aktivitas,id'],
            'strategi' => ['nullable', 'integer', 'exists:strategi_pembelajaran,id'],
            'respons' => ['nullable', Rule::enum(KategoriRespons::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kelas.integer' => 'Pilihan kelas tidak dikenal.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
            'periode.in' => 'Pilihan periode tidak dikenal.',
            'aspek.exists' => 'Aspek perkembangan tidak ditemukan.',
            'aktivitas.exists' => 'Aktivitas tidak ditemukan.',
            'strategi.exists' => 'Strategi tidak ditemukan.',
            'respons.enum' => 'Kategori respons tidak dikenal.',
        ];
    }
}
