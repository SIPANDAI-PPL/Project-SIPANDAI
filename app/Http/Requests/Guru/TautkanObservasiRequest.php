<?php

namespace App\Http\Requests\Guru;

use App\Models\TindakLanjut;
use Illuminate\Foundation\Http\FormRequest;

// Fitur: PBI-18 Evaluasi Tindak Lanjut (tautkan observasi lanjutan)
class TautkanObservasiRequest extends FormRequest
{
    /**
     * Hanya guru pengampu kelas anak (NFR-04, AnakPolicy). Guru lain dan Admin ditolak (403).
     */
    public function authorize(): bool
    {
        $tindakLanjut = $this->route('tindakLanjut');
        $anak = $tindakLanjut instanceof TindakLanjut ? $tindakLanjut->alternatif?->anak : null;

        return $anak !== null && $this->user()->can('kelola', $anak);
    }

    /**
     * Kecocokan observasi (anak sama, tanggal, belum tertaut) diperiksa di controller dalam transaksi.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'observasi_ids' => ['required', 'array', 'min:1'],
            'observasi_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'observasi_ids.required' => 'Pilih minimal satu observasi untuk ditautkan.',
            'observasi_ids.array' => 'Pilihan observasi tidak valid.',
            'observasi_ids.min' => 'Pilih minimal satu observasi untuk ditautkan.',
            'observasi_ids.*.integer' => 'Pilihan observasi tidak valid.',
            'observasi_ids.*.distinct' => 'Observasi yang sama dipilih lebih dari sekali.',
        ];
    }
}
