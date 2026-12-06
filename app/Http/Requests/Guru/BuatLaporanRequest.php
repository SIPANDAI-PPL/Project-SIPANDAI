<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuatLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['anak', 'kelas'])],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'anak_id' => [
                Rule::requiredIf(fn () => $this->input('jenis') === 'anak'),
                'nullable',
                'integer',
                'exists:anak,id',
            ],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis laporan wajib dipilih.',
            'jenis.in' => 'Jenis laporan tidak valid.',
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.exists' => 'Kelas tidak ditemukan.',
            'anak_id.required' => 'Pilih anak terlebih dahulu.',
            'anak_id.exists' => 'Anak tidak ditemukan.',
            'periode_mulai.required' => 'Periode wajib diisi.',
            'periode_mulai.date' => 'Tanggal mulai tidak valid.',
            'periode_selesai.required' => 'Periode wajib diisi.',
            'periode_selesai.date' => 'Tanggal selesai tidak valid.',
            'periode_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
