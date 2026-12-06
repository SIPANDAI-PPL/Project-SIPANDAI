<?php

namespace Tests\Feature\Guru;

use App\Enums\KategoriRespons;
use App\Models\AlternatifStrategi;
use App\Models\Anak;
use App\Models\EvaluasiTindakLanjut;
use App\Models\Kelas;
use App\Models\Observasi;
use App\Models\RiwayatPerubahan;
use App\Models\StrategiPembelajaran;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Fitur: PBI-18 Evaluasi Tindak Lanjut
class EvaluasiTindakLanjutTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Kelas $kelas;

    private Anak $anak;

    private TindakLanjut $tindakLanjut;

    protected function setUp(): void
    {
        parent::setUp();

        // Rabu, 26/11/2026.
        Carbon::setTestNow('2026-11-26 09:00:00');

        // Data dummy: satu guru, satu anak, satu tindak lanjut berjalan sejak 22/11/2026.
        $this->guru = User::factory()->create(['nama' => 'Guru A']);
        $this->kelas = Kelas::factory()->create(['guru_id' => $this->guru->id, 'kelompok' => 'TK A', 'nama_kelas' => 'Melati']);
        $this->anak = Anak::factory()->create(['kelas_id' => $this->kelas->id, 'nama' => 'Dedek', 'aktif' => true]);
        $this->tindakLanjut = $this->buatTindakLanjut($this->anak, ['tanggal_mulai' => '2026-11-22', 'status' => 'berjalan']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatTindakLanjut(Anak $anak, array $atribut = []): TindakLanjut
    {
        $alternatif = AlternatifStrategi::factory()->create([
            'anak_id' => $anak->id,
            'strategi_id' => StrategiPembelajaran::factory()->create(['nama' => 'Media visual'])->id,
            'status' => 'dipilih',
        ]);

        return TindakLanjut::factory()->create(array_merge([
            'alternatif_id' => $alternatif->id,
            'tanggal_mulai' => '2026-11-22',
            'status' => 'berjalan',
            'kategori_respons_awal' => KategoriRespons::KurangTertarik,
        ], $atribut));
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatObservasi(array $atribut = []): Observasi
    {
        return Observasi::factory()->create(array_merge([
            'anak_id' => $this->anak->id,
            'tanggal' => '2026-11-24',
            'kategori_respons' => KategoriRespons::TerlibatAktif,
        ], $atribut));
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function dataEvaluasi(array $ubah = []): array
    {
        return array_merge([
            'tanggal' => '2026-11-25',
            'kesimpulan' => 'dilanjutkan',
            'catatan' => 'Mulai mau bercerita ulang bila ada kartu gambar.',
        ], $ubah);
    }

    // TC-18-01 | Daftar evaluasi hanya menampilkan tindak lanjut anak di kelas guru
    public function test_tc_18_01_daftar_hanya_menampilkan_tindak_lanjut_kelas_guru(): void
    {
        $guruLain = User::factory()->create();
        $anakLain = Anak::factory()->create([
            'kelas_id' => Kelas::factory()->create(['guru_id' => $guruLain->id])->id,
            'nama' => 'Anak Kelas Lain',
        ]);
        $this->buatTindakLanjut($anakLain);

        $this->actingAs($this->guru)
            ->get(route('guru.evaluasi-tindak-lanjut.index'))
            ->assertOk()
            ->assertSee('Evaluasi Tindak Lanjut')
            ->assertSee('Dedek')
            ->assertDontSee('Anak Kelas Lain');
    }

    // TC-18-02 | Kartu ringkasan menghitung berjalan, belum dievaluasi, observasi pekan ini, dan selesai dievaluasi
    public function test_tc_18_02_kartu_ringkasan_menghitung_dengan_benar(): void
    {
        $anakDua = Anak::factory()->create(['kelas_id' => $this->kelas->id]);
        $selesai = $this->buatTindakLanjut($anakDua, ['status' => 'selesai']);
        EvaluasiTindakLanjut::factory()->create(['tindak_lanjut_id' => $selesai->id, 'kesimpulan' => 'dihentikan', 'tanggal' => '2026-11-25']);

        // Pekan ini: Senin 23/11 s.d. Minggu 29/11/2026.
        $this->buatObservasi(['tindak_lanjut_id' => $this->tindakLanjut->id, 'tanggal' => '2026-11-24']);
        $this->buatObservasi(['tindak_lanjut_id' => $this->tindakLanjut->id, 'tanggal' => '2026-11-22']);

        $ringkasan = $this->actingAs($this->guru)
            ->get(route('guru.evaluasi-tindak-lanjut.index'))
            ->assertOk()
            ->viewData('ringkasan');

        $this->assertSame([
            'berjalan' => 1,
            'belum_dievaluasi' => 1,
            'observasi_pekan_ini' => 1,
            'selesai' => 1,
        ], $ringkasan);
    }

    // TC-18-03 | Filter nama anak, status, kesimpulan terakhir, dan periode
    public function test_tc_18_03_filter_daftar_evaluasi(): void
    {
        $anakDua = Anak::factory()->create(['kelas_id' => $this->kelas->id, 'nama' => 'Raditya']);
        $kedua = $this->buatTindakLanjut($anakDua, ['tanggal_mulai' => '2026-10-05', 'status' => 'direncanakan']);
        EvaluasiTindakLanjut::factory()->create(['tindak_lanjut_id' => $this->tindakLanjut->id, 'kesimpulan' => 'diubah', 'tanggal' => '2026-11-23']);
        EvaluasiTindakLanjut::factory()->create(['tindak_lanjut_id' => $this->tindakLanjut->id, 'kesimpulan' => 'dilanjutkan', 'tanggal' => '2026-11-25']);

        $hasil = fn (array $query) => $this->actingAs($this->guru)
            ->get(route('guru.evaluasi-tindak-lanjut.index', $query))
            ->assertOk()
            ->viewData('daftarTindakLanjut')
            ->pluck('id')
            ->all();

        $this->assertSame([$kedua->id], $hasil(['cari' => 'radit']));
        $this->assertSame([$kedua->id], $hasil(['status' => 'direncanakan']));
        $this->assertSame([$this->tindakLanjut->id], $hasil(['kesimpulan' => 'dilanjutkan']));
        $this->assertSame([], $hasil(['kesimpulan' => 'diubah']));
        $this->assertSame([$kedua->id], $hasil(['kesimpulan' => 'belum']));
        $this->assertSame([$kedua->id], $hasil(['periode' => '2026-10']));
    }

    // TC-18-04 | Guru lain tidak dapat membuka atau mengubah tindak lanjut anak di luar kelasnya
    public function test_tc_18_04_guru_lain_ditolak(): void
    {
        $guruLain = User::factory()->create();

        $this->actingAs($guruLain)->get(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))->assertForbidden();
        $this->actingAs($guruLain)->get(route('guru.evaluasi-tindak-lanjut.create', $this->tindakLanjut))->assertForbidden();
        $this->actingAs($guruLain)->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi())->assertForbidden();
        $this->actingAs($guruLain)->post(route('guru.evaluasi-tindak-lanjut.tautkan', $this->tindakLanjut), ['observasi_ids' => [1]])->assertForbidden();

        $this->assertSame(0, EvaluasiTindakLanjut::count());
    }

    // TC-18-05 | Modal tautkan hanya menampilkan observasi anak itu, bertanggal >= tanggal mulai, dan belum tertaut
    public function test_tc_18_05_kandidat_observasi_sesuai_aturan(): void
    {
        $cocok = $this->buatObservasi(['tanggal' => '2026-11-22']);
        $sebelumMulai = $this->buatObservasi(['tanggal' => '2026-11-21']);
        $tindakLanjutLain = $this->buatTindakLanjut(Anak::factory()->create(['kelas_id' => $this->kelas->id]));
        $sudahTertaut = $this->buatObservasi(['tindak_lanjut_id' => $tindakLanjutLain->id]);
        $anakLain = $this->buatObservasi(['anak_id' => Anak::factory()->create(['kelas_id' => $this->kelas->id])->id]);

        $kandidat = $this->actingAs($this->guru)
            ->get(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))
            ->assertOk()
            ->assertSee('Tautkan observasi berikutnya')
            ->viewData('kandidatObservasi')
            ->pluck('id')
            ->all();

        $this->assertSame([$cocok->id], $kandidat);
        $this->assertNotContains($sebelumMulai->id, $kandidat);
        $this->assertNotContains($sudahTertaut->id, $kandidat);
        $this->assertNotContains($anakLain->id, $kandidat);
    }

    // TC-18-06 | Menautkan beberapa observasi sekaligus
    public function test_tc_18_06_menautkan_beberapa_observasi(): void
    {
        $satu = $this->buatObservasi(['tanggal' => '2026-11-23']);
        $dua = $this->buatObservasi(['tanggal' => '2026-11-24']);

        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.tautkan', $this->tindakLanjut), ['observasi_ids' => [$satu->id, $dua->id]])
            ->assertRedirect(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))
            ->assertSessionHas('status', '2 observasi berhasil ditautkan.');

        $this->assertSame(2, $this->tindakLanjut->observasi()->count());
        $this->assertDatabaseHas('riwayat_perubahan', [
            'tindak_lanjut_id' => $this->tindakLanjut->id,
            'dilakukan_oleh' => $this->guru->id,
            'aksi' => 'tautkan',
        ]);
    }

    // TC-18-07 | Observasi yang tidak memenuhi syarat tidak dapat ditautkan
    public function test_tc_18_07_observasi_tidak_memenuhi_syarat_ditolak(): void
    {
        $sebelumMulai = $this->buatObservasi(['tanggal' => '2026-11-20']);
        $cocok = $this->buatObservasi();

        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.tautkan', $this->tindakLanjut), ['observasi_ids' => [$cocok->id, $sebelumMulai->id]])
            ->assertRedirect(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))
            ->assertSessionHasErrors('observasi_ids');

        // Tidak ada yang tertaut sebagian.
        $this->assertSame(0, $this->tindakLanjut->observasi()->count());

        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.tautkan', $this->tindakLanjut), ['observasi_ids' => []])
            ->assertSessionHasErrors(['observasi_ids' => 'Pilih minimal satu observasi untuk ditautkan.']);
    }

    // TC-18-08 | Melepas tautan observasi
    public function test_tc_18_08_melepas_tautan_observasi(): void
    {
        $observasi = $this->buatObservasi(['tindak_lanjut_id' => $this->tindakLanjut->id]);

        $this->actingAs($this->guru)
            ->delete(route('guru.evaluasi-tindak-lanjut.lepas-tautan', [$this->tindakLanjut, $observasi]))
            ->assertRedirect(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))
            ->assertSessionHas('status');

        $this->assertNull($observasi->fresh()->tindak_lanjut_id);
        $this->assertDatabaseHas('riwayat_perubahan', ['tindak_lanjut_id' => $this->tindakLanjut->id, 'aksi' => 'lepas']);
    }

    // TC-18-09 | Mencatat evaluasi valid dengan kesimpulan dilanjutkan
    public function test_tc_18_09_mencatat_evaluasi_dilanjutkan(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi())
            ->assertRedirect(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))
            ->assertSessionHas('status', 'Evaluasi tindak lanjut untuk Dedek berhasil disimpan.');

        $evaluasi = $this->tindakLanjut->evaluasi()->firstOrFail();
        $this->assertSame('2026-11-25', $evaluasi->tanggal->toDateString());
        $this->assertSame('dilanjutkan', $evaluasi->kesimpulan);
        $this->assertSame($this->guru->id, $evaluasi->dicatat_oleh);
        $this->assertSame('berjalan', $this->tindakLanjut->fresh()->status);
        $this->assertDatabaseHas('riwayat_perubahan', ['tindak_lanjut_id' => $this->tindakLanjut->id, 'aksi' => 'evaluasi']);
    }

    // TC-18-10 | Tanggal evaluasi sebelum tanggal mulai ditolak
    public function test_tc_18_10_tanggal_sebelum_tanggal_mulai_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi(['tanggal' => '2026-11-21']))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal evaluasi tidak boleh sebelum tanggal mulai tindak lanjut (22/11/2026).']);

        $this->assertSame(0, EvaluasiTindakLanjut::count());
    }

    // TC-18-11 | Catatan evaluasi lebih dari 1000 karakter ditolak
    public function test_tc_18_11_catatan_lebih_dari_1000_karakter_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi(['catatan' => str_repeat('a', 1001)]))
            ->assertSessionHasErrors(['catatan' => 'Catatan evaluasi maksimal 1000 karakter.']);

        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi(['catatan' => str_repeat('a', 1000)]))
            ->assertSessionHasNoErrors();
    }

    // TC-18-12 | Kesimpulan dihentikan membuat status tindak lanjut menjadi selesai
    public function test_tc_18_12_kesimpulan_dihentikan_status_selesai(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi(['kesimpulan' => 'dihentikan']))
            ->assertSessionHasNoErrors();

        $this->assertSame('selesai', $this->tindakLanjut->fresh()->status);
    }

    // TC-18-13 | Centang "Tandai sebagai Selesai" membuat status tindak lanjut menjadi selesai
    public function test_tc_18_13_tandai_selesai(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi(['tandai_selesai' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertSame('selesai', $this->tindakLanjut->fresh()->status);
    }

    // TC-18-14 | Mengubah evaluasi tanpa menghapus evaluasi lain, perubahan tercatat di riwayat
    public function test_tc_18_14_mengubah_evaluasi_riwayat_tetap_tersimpan(): void
    {
        $lama = EvaluasiTindakLanjut::factory()->create(['tindak_lanjut_id' => $this->tindakLanjut->id, 'tanggal' => '2026-11-23', 'kesimpulan' => 'diubah']);
        $baru = EvaluasiTindakLanjut::factory()->create(['tindak_lanjut_id' => $this->tindakLanjut->id, 'tanggal' => '2026-11-25', 'kesimpulan' => 'dilanjutkan']);

        $this->actingAs($this->guru)
            ->get(route('guru.evaluasi-tindak-lanjut.edit', $baru))
            ->assertOk()
            ->assertSee('Ubah Evaluasi Tindak Lanjut');

        $this->actingAs($this->guru)
            ->put(route('guru.evaluasi-tindak-lanjut.update', $baru), $this->dataEvaluasi(['tanggal' => '2026-11-26', 'catatan' => 'Catatan baru.']))
            ->assertRedirect(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))
            ->assertSessionHas('status', 'Evaluasi berhasil diubah.');

        $this->assertSame('2026-11-26', $baru->fresh()->tanggal->toDateString());
        $this->assertSame('Catatan baru.', $baru->fresh()->catatan);
        $this->assertSame('diubah', $lama->fresh()->kesimpulan);
        $this->assertSame(2, $this->tindakLanjut->evaluasi()->count());
        $this->assertTrue(RiwayatPerubahan::query()
            ->where('tindak_lanjut_id', $this->tindakLanjut->id)
            ->where('aksi', 'evaluasi')
            ->where('keterangan', 'like', 'Evaluasi diubah: Tanggal 25/11/2026 menjadi 26/11/2026%')
            ->exists());
    }

    // TC-18-15 | Mengubah evaluasi terbaru dari dihentikan ke dilanjutkan mengembalikan status ke berjalan
    public function test_tc_18_15_ubah_evaluasi_terbaru_mengembalikan_status(): void
    {
        $this->tindakLanjut->update(['status' => 'selesai']);
        $evaluasi = EvaluasiTindakLanjut::factory()->create(['tindak_lanjut_id' => $this->tindakLanjut->id, 'tanggal' => '2026-11-25', 'kesimpulan' => 'dihentikan']);

        $this->actingAs($this->guru)
            ->put(route('guru.evaluasi-tindak-lanjut.update', $evaluasi), $this->dataEvaluasi(['kesimpulan' => 'dilanjutkan']))
            ->assertSessionHasNoErrors();

        $this->assertSame('berjalan', $this->tindakLanjut->fresh()->status);
    }

    // TC-18-16 | Tindak lanjut selesai menolak evaluasi dan tautan observasi baru
    public function test_tc_18_16_tindak_lanjut_selesai_menolak_evaluasi_dan_tautan_baru(): void
    {
        $this->tindakLanjut->update(['status' => 'selesai']);
        $observasi = $this->buatObservasi();

        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi())
            ->assertSessionHas('gagal');
        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.tautkan', $this->tindakLanjut), ['observasi_ids' => [$observasi->id]])
            ->assertSessionHas('gagal');

        $this->assertSame(0, EvaluasiTindakLanjut::count());
        $this->assertNull($observasi->fresh()->tindak_lanjut_id);
    }

    // TC-18-17 | Kesimpulan di luar pilihan ditolak
    public function test_tc_18_17_kesimpulan_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.evaluasi-tindak-lanjut.store', $this->tindakLanjut), $this->dataEvaluasi(['kesimpulan' => 'ditunda']))
            ->assertSessionHasErrors(['kesimpulan' => 'Kesimpulan evaluasi tidak valid.']);
    }

    // TC-18-18 | Admin tidak dapat membuka halaman evaluasi tindak lanjut
    public function test_tc_18_18_admin_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('guru.evaluasi-tindak-lanjut.index'))
            ->assertForbidden();
    }

    // TC-18-19 | Detail dan formulir tampil lengkap
    public function test_tc_18_19_detail_dan_formulir_tampil(): void
    {
        $this->buatObservasi(['tindak_lanjut_id' => $this->tindakLanjut->id]);
        EvaluasiTindakLanjut::factory()->create([
            'tindak_lanjut_id' => $this->tindakLanjut->id,
            'tanggal' => '2026-11-25',
            'kesimpulan' => 'dilanjutkan',
            'dicatat_oleh' => $this->guru->id,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.evaluasi-tindak-lanjut.show', $this->tindakLanjut))
            ->assertOk()
            ->assertSee('Tindak Lanjut · Dedek')
            ->assertSee('Observasi lanjutan (1)')
            ->assertSee('Riwayat evaluasi (1)')
            ->assertSee('Lepas tautan')
            ->assertSee('Catat Evaluasi');

        $this->actingAs($this->guru)
            ->get(route('guru.evaluasi-tindak-lanjut.create', $this->tindakLanjut))
            ->assertOk()
            ->assertSee('Catat Evaluasi Tindak Lanjut')
            ->assertSee('Ringkasan observasi lanjutan (1)')
            ->assertSee('Tandai tindak lanjut sebagai Selesai');
    }
}
