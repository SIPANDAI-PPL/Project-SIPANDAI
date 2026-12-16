<?php

namespace App\Http\Requests\Guru;

use App\Models\Kelas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Fitur: PBI-6 Kelola Rancangan Pelaksanaan Pembelajaran (RPP)
class SimpanRppRequest extends FormRequest
{
    public const JENIS = ['RPPH', 'RPPM'];

    /** Ukuran maksimum file dalam kilobyte (10 MB). */
    public const MAKS_KB = 10240;

    /**
     * Kelas milik guru lain ditolak (403). Kelas yang tidak ada dibiarkan lolos
     * agar ditolak oleh aturan validasi.
     */
    public function authorize(): bool
    {
        $pengguna = $this->user();

        if ($pengguna?->peran !== 'guru') {
            return false;
        }

        $kelas = ctype_digit((string) $this->input('kelas_id'))
            ? Kelas::query()->find($this->input('kelas_id'))
            : null;

        return $kelas === null || $kelas->guru_id === $pengguna->id;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'judul' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(self::JENIS)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'berkas' => $this->aturanBerkas(),
        ];
    }

    /**
     * Wajib saat unggah baru; opsional saat ubah (lihat UbahRppRequest).
     *
     * @return list<mixed>
     */
    protected function aturanBerkas(): array
    {
        return ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAKS_KB];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.integer' => 'Kelas tidak valid.',
            'kelas_id.exists' => 'Kelas tidak ditemukan.',
            'judul.required' => 'Tema wajib diisi.',
            'judul.string' => 'Tema tidak valid.',
            'judul.max' => 'Tema maksimal 150 karakter.',
            'jenis.required' => 'Jenis wajib dipilih.',
            'jenis.in' => 'Jenis harus RPPH atau RPPM.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date_format' => 'Tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date_format' => 'Tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'berkas.required' => 'File RPP wajib dipilih.',
            'berkas.file' => 'File RPP tidak valid.',
            'berkas.uploaded' => 'File RPP gagal diunggah. Periksa ukuran file.',
            'berkas.mimes' => 'File RPP harus berformat PDF.',
            'berkas.mimetypes' => 'File RPP harus berformat PDF.',
            'berkas.max' => 'Ukuran file RPP maksimal 10 MB.',
        ];
    }
}
