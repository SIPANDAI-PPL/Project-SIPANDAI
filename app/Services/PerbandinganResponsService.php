<?php

namespace App\Services;

use App\Enums\KategoriRespons;
use App\Models\Observasi;
use App\Models\TindakLanjut;
use Illuminate\Support\Collection;

/**
 * PBI-19 Perbandingan Respons Sebelum dan Sesudah Strategi Diterapkan.
 *
 * Membagi observasi anak menjadi dua kelompok berdasarkan tanggal mulai tindak lanjut (PBI-17):
 * sebelum = tanggal < tanggal mulai, sesudah = tanggal >= tanggal mulai. Hasilnya hanya hitungan
 * dan kalimat deskriptif, bukan penilaian tetap untuk anak (NFR-06).
 */
class PerbandinganResponsService
{
    /** Kategori yang dihitung sebagai "terlibat" untuk indikator perubahan. */
    public const KATEGORI_TERLIBAT = ['terlibat_aktif', 'terlibat_dengan_pendampingan'];

    public const LABEL_STATUS_EFEKTIVITAS = [
        'berhasil' => 'Berhasil',
        'dilanjutkan' => 'Berhasil',
        'perlu_penyesuaian' => 'Perlu Penyesuaian',
        'diubah' => 'Perlu Penyesuaian',
        'tidak_efektif' => 'Tidak Efektif',
        'dihentikan' => 'Tidak Efektif',
    ];

    public const LABEL_KESIMPULAN = [
        'dilanjutkan' => 'Dilanjutkan',
        'diubah' => 'Diubah',
        'dihentikan' => 'Dihentikan',
    ];

    /**
     * Label kategori respons pada tampilan perbandingan (PBI-19).
     * Enum global tetap memakai label aslinya agar fitur lain tidak berubah.
     */
    public const LABEL_KATEGORI = [
        'terlibat_aktif' => 'Antusias',
        'terlibat_dengan_pendampingan' => 'Antusias dengan pendampingan',
        'kurang_tertarik' => 'Kurang Antusias',
        'belum_terlibat' => 'Belum Antusias',
    ];

    public function labelKategori(KategoriRespons $kategori): string
    {
        return self::LABEL_KATEGORI[$kategori->value] ?? $kategori->label();
    }

    public function labelKategoriKode(string $kode): string
    {
        return self::LABEL_KATEGORI[$kode] ?? KategoriRespons::from($kode)->label();
    }

    /**
     * $rentang berisi batas tanggal inklusif (Y-m-d) pilihan guru; null berarti tanpa batas.
     *
     * @param  array{sebelum?: array{0: ?string, 1: ?string}, sesudah?: array{0: ?string, 1: ?string}}  $rentang
     * @return array<string, mixed>
     */
    public function bandingkan(TindakLanjut $tindakLanjut, array $rentang = []): array
    {
        $mulai = $tindakLanjut->tanggal_mulai->toDateString();

        $observasi = Observasi::query()
            ->where('anak_id', $tindakLanjut->alternatif->anak_id)
            ->with(['aspek:id,nama', 'aktivitas:id,nama', 'strategi:id,nama'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        [$sebelumDari, $sebelumSampai] = $rentang['sebelum'] ?? [null, null];
        [$sesudahDari, $sesudahSampai] = $rentang['sesudah'] ?? [null, null];

        $sebelum = $observasi->filter(fn (Observasi $o) => $this->dalamRentang($o, null, $mulai, $sebelumDari, $sebelumSampai))->values();
        $sesudah = $observasi->filter(fn (Observasi $o) => $this->dalamRentang($o, $mulai, null, $sesudahDari, $sesudahSampai))->values();

        $panelSebelum = $this->panel($sebelum);
        $panelSesudah = $this->panel($sesudah);

        return [
            'tanggalMulai' => $tindakLanjut->tanggal_mulai,
            'sebelum' => $panelSebelum,
            'sesudah' => $panelSesudah,
            'perubahan' => $this->perubahan($panelSebelum, $panelSesudah),
            'perAspek' => $this->perAspek($sebelum, $sesudah),
            'evaluasi' => $tindakLanjut->evaluasi()->orderByDesc('tanggal')->orderByDesc('id')->get(),
        ];
    }

    /**
     * Sebelum: [-, mulai). Sesudah: [mulai, -]. Lalu dipersempit rentang pilihan guru.
     */
    private function dalamRentang(Observasi $observasi, ?string $minimal, ?string $kurangDari, ?string $dari, ?string $sampai): bool
    {
        $tanggal = $observasi->tanggal->toDateString();

        return ($minimal === null || $tanggal >= $minimal)
            && ($kurangDari === null || $tanggal < $kurangDari)
            && ($dari === null || $tanggal >= $dari)
            && ($sampai === null || $tanggal <= $sampai);
    }

    /**
     * @param  Collection<int, Observasi>  $observasi
     * @return array<string, mixed>
     */
    private function panel(Collection $observasi): array
    {
        $frekuensi = $this->frekuensi($observasi);
        $total = $observasi->count();

        return [
            'total' => $total,
            'frekuensi' => $frekuensi,
            'persen' => array_map(fn (int $jumlah) => $this->persen($jumlah, $total), $frekuensi),
            'dominan' => $this->dominan($frekuensi),
            'persenTerlibat' => $total === 0 ? null : $this->persen($this->jumlahTerlibat($frekuensi), $total),
            'observasi' => $observasi,
        ];
    }

    /**
     * Selisih persentase respons terlibat (poin persen). Null bila salah satu sisi belum punya data.
     *
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     * @return array{arah: ?string, selisih: ?float, kalimat: string}
     */
    private function perubahan(array $sebelum, array $sesudah): array
    {
        if ($sebelum['total'] === 0 || $sesudah['total'] === 0) {
            return [
                'arah' => null,
                'selisih' => null,
                'kalimat' => 'Perubahan belum dapat dihitung karena salah satu periode belum memiliki observasi.',
            ];
        }

        $selisih = round($sesudah['persenTerlibat'] - $sebelum['persenTerlibat'], 1);
        $arah = $selisih > 0 ? 'naik' : ($selisih < 0 ? 'turun' : 'tetap');
        $angka = $this->formatPersen(abs($selisih));

        return [
            'arah' => $arah,
            'selisih' => $selisih,
            'kalimat' => match ($arah) {
                'naik' => "Catatan respons antusias naik {$angka} poin persen setelah strategi diterapkan.",
                'turun' => "Catatan respons antusias turun {$angka} poin persen setelah strategi diterapkan.",
                default => 'Proporsi catatan respons antusias sama sebelum dan sesudah strategi diterapkan.',
            },
        ];
    }

    /**
     * Frekuensi dan persentase per aspek perkembangan, urut nama aspek.
     *
     * @param  Collection<int, Observasi>  $sebelum
     * @param  Collection<int, Observasi>  $sesudah
     * @return list<array{nama: string, sebelum: array<string, mixed>, sesudah: array<string, mixed>}>
     */
    private function perAspek(Collection $sebelum, Collection $sesudah): array
    {
        $namaAspek = fn (Observasi $o) => $o->aspek?->nama ?? 'Tanpa aspek';
        $kelompokSebelum = $sebelum->groupBy($namaAspek);
        $kelompokSesudah = $sesudah->groupBy($namaAspek);

        return $kelompokSebelum->keys()
            ->merge($kelompokSesudah->keys())
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (string $nama) => [
                'nama' => $nama,
                'sebelum' => $this->ringkasKelompok($kelompokSebelum->get($nama, collect())),
                'sesudah' => $this->ringkasKelompok($kelompokSesudah->get($nama, collect())),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Observasi>  $observasi
     * @return array{total: int, frekuensi: array<string, int>, persen: array<string, float>, dominan: ?KategoriRespons}
     */
    private function ringkasKelompok(Collection $observasi): array
    {
        $panel = $this->panel($observasi);
        unset($panel['observasi']);

        return $panel;
    }

    /**
     * @param  Collection<int, Observasi>  $observasi
     * @return array<string, int>
     */
    private function frekuensi(Collection $observasi): array
    {
        $hitungan = $observasi->countBy(fn (Observasi $o) => $o->kategori_respons->value);

        return collect(KategoriRespons::cases())
            ->mapWithKeys(fn (KategoriRespons $k) => [$k->value => (int) $hitungan->get($k->value, 0)])
            ->all();
    }

    /**
     * Kategori paling sering; null bila belum ada data atau ada lebih dari satu kategori tertinggi.
     *
     * @param  array<string, int>  $frekuensi
     */
    private function dominan(array $frekuensi): ?KategoriRespons
    {
        $tertinggi = max($frekuensi);
        $kategori = array_keys($frekuensi, $tertinggi, true);

        return $tertinggi === 0 || count($kategori) > 1 ? null : KategoriRespons::from($kategori[0]);
    }

    /**
     * @param  array<string, int>  $frekuensi
     */
    private function jumlahTerlibat(array $frekuensi): int
    {
        return array_sum(array_intersect_key($frekuensi, array_flip(self::KATEGORI_TERLIBAT)));
    }

    private function persen(int $jumlah, int $total): float
    {
        return $total === 0 ? 0.0 : round($jumlah / $total * 100, 1);
    }

    public function formatPersen(float $nilai): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($nilai, 1, '.', ''), '0'), '.'));
    }
}
