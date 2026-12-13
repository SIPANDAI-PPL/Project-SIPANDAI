<?php

namespace App\Http\Requests\Guru;

use App\Models\EvaluasiTindakLanjut;
use App\Models\TindakLanjut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Fitur: PBI-18 Evaluasi Tindak Lanjut (catat dan ubah evaluasi)
class SimpanEvaluasiTindakLanjutRequest extends FormRequest
{
    /**
     * Hanya guru pengampu kelas anak (NFR-04, AnakPolicy). Guru lain dan Admin ditolak (403).
     */
    public function authorize(): bool
    {
        $anak = $this->tindakLanjut()?->alternatif?->anak;

        return $anak !== null && $this->user()->can('kelola', $anak);
    }

    /**
     * Tindak lanjut dari rute catat ({tindakLanjut}) atau rute ubah ({evaluasi}).
     */
    public function tindakLanjut(): ?TindakLanjut
    {
        $tindakLanjut = $this->route('tindakLanjut');
        if ($tindakLanjut instanceof TindakLanjut) {
            return $tindakLanjut;
        }

        $evaluasi = $this->route('evaluasi');

        return $evaluasi instanceof EvaluasiTindakLanjut ? $evaluasi->tindakLanjut : null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $tanggalMulai = $this->tindakLanjut()?->tanggal_mulai?->toDateString();

        return [
            'tanggal' => array_values(array_filter([
                'required',
                'date_format:Y-m-d',
                $tanggalMulai ? 'after_or_equal:'.$tanggalMulai : null,
                'before_or_equal:today',
            ])),
            'kesimpulan' => ['required', Rule::in(array_keys(EvaluasiTindakLanjut::KESIMPULAN))],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'tandai_selesai' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $tanggalMulai = $this->tindakLanjut()?->tanggal_mulai?->format('d/m/Y');

        return [
            'tanggal.required' => 'Tanggal evaluasi wajib diisi.',
            'tanggal.date_format' => 'Tanggal evaluasi tidak valid.',
            'tanggal.after_or_equal' => "Tanggal evaluasi tidak boleh sebelum tanggal mulai tindak lanjut ({$tanggalMulai}).",
            'tanggal.before_or_equal' => 'Tanggal evaluasi tidak boleh setelah hari ini.',
            'kesimpulan.required' => 'Pilih salah satu kesimpulan evaluasi.',
            'kesimpulan.in' => 'Kesimpulan evaluasi tidak valid.',
            'catatan.string' => 'Catatan evaluasi tidak valid.',
            'catatan.max' => 'Catatan evaluasi maksimal 1000 karakter.',
            'tandai_selesai.boolean' => 'Pilihan tandai selesai tidak valid.',
        ];
    }
}
