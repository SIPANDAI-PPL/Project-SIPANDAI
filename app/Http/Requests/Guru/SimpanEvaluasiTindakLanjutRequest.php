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
     * Pastikan input yang hanya berisi spasi dianggap kosong.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'status_efektivitas' => is_string($this->status_efektivitas) ? trim($this->status_efektivitas) : $this->status_efektivitas,
            'catatan_evaluasi' => is_string($this->catatan_evaluasi) ? trim($this->catatan_evaluasi) : $this->catatan_evaluasi,
            'rekomendasi_lanjutan' => is_string($this->rekomendasi_lanjutan) ? trim($this->rekomendasi_lanjutan) : $this->rekomendasi_lanjutan,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $tanggalMulai = $this->tindakLanjut()?->tanggal_mulai?->toDateString();

        return [
            'tanggal_evaluasi' => array_values(array_filter([
                'required',
                'date_format:Y-m-d',
                $tanggalMulai ? 'after_or_equal:'.$tanggalMulai : null,
                'before_or_equal:today',
            ])),
            'status_efektivitas' => ['required', Rule::in(array_keys(EvaluasiTindakLanjut::STATUS_EFEKTIVITAS))],
            'catatan_evaluasi' => ['required', 'string', 'max:1000'],
            'rekomendasi_lanjutan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $tanggalMulai = $this->tindakLanjut()?->tanggal_mulai?->format('d/m/Y');

        return [
            'tanggal_evaluasi.required' => 'Tanggal evaluasi wajib diisi.',
            'tanggal_evaluasi.date_format' => 'Tanggal evaluasi tidak valid.',
            'tanggal_evaluasi.after_or_equal' => "Tanggal evaluasi tidak boleh sebelum tanggal mulai tindak lanjut ({$tanggalMulai}).",
            'tanggal_evaluasi.before_or_equal' => 'Tanggal evaluasi tidak boleh setelah hari ini.',
            'status_efektivitas.required' => 'Status efektivitas wajib dipilih.',
            'status_efektivitas.in' => 'Status efektivitas tidak valid.',
            'catatan_evaluasi.required' => 'Catatan evaluasi wajib diisi.',
            'catatan_evaluasi.string' => 'Catatan evaluasi tidak valid.',
            'catatan_evaluasi.max' => 'Catatan evaluasi maksimal 1000 karakter.',
            'rekomendasi_lanjutan.string' => 'Rekomendasi lanjutan tidak valid.',
            'rekomendasi_lanjutan.max' => 'Rekomendasi lanjutan maksimal 1000 karakter.',
        ];
    }
}
