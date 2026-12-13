<?php

namespace Tests\Feature\Guru;

use App\Enums\KategoriRespons;
use App\Models\AlternatifStrategi;
use App\Models\Anak;
use App\Models\AspekPerkembangan;
use App\Models\EvaluasiTindakLanjut;
use App\Models\Kelas;
use App\Models\Observasi;
use App\Models\StrategiPembelajaran;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Fitur: PBI-19 Perbandingan Respons Sebelum dan Sesudah Strategi Diterapkan
class PerbandinganResponsTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Kelas $kelas;

    private Anak $raka;

    private TindakLanjut $tl1;

    private AspekPerkembangan $bahasa;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-20 09:00:00');

        // Data dummy sesuai skenario PBI-19: Raka dengan TL1 (Kelompok kecil, mulai 10/11/2026).
        $this->guru = User::factory()->create(['nama' => 'Guru A']);
        $this->kelas = Kelas::factory()->create(['guru_id' => $this->guru->id, 'kelompok' => 'TK A', 'nama_kelas' => 'Melati']);
        $this->raka = Anak::factory()->create(['kelas_id' => $this->kelas->id, 'nama' => 'Raka', 'aktif' => true]);
        $this->bahasa = AspekPerkembangan::factory()->create(['nama' => 'Bahasa']);

        $this->tl1 = $this->buatTindakLanjut($this->raka, 'Kelompok kecil', '2026-11-10');

        // 3 observasi sebelum 10/11 (mayoritas kurang tertarik).
        $this->buatObservasi($this->raka, '2026-11-02', KategoriRespons::KurangTertarik, 'Sering beralih ke mainan lain.');
        $this->buatObservasi($this->raka, '2026-11-04', KategoriRespons::KurangTertarik);
        $this->buatObservasi($this->raka, '2026-11-07', KategoriRespons::TerlibatDenganPendampingan);

        // 3 observasi sesudah 10/11 (mayoritas terlibat aktif).
        $this->buatObservasi($this->raka, '2026-11-11', KategoriRespons::TerlibatAktif, 'Mau bercerita di depan kelompok.');
        $this->buatObservasi($this->raka, '2026-11-13', KategoriRespons::TerlibatAktif);
        $this->buatObservasi($this->raka, '2026-11-17', KategoriRespons::TerlibatDenganPendampingan);

        EvaluasiTindakLanjut::factory()->create([
            'tindak_lanjut_id' => $this->tl1->id,
            'tanggal' => '2026-11-18',
            'kesimpulan' => 'dilanjutkan',
            'catatan' => 'Kelompok kecil berhasil, dilanjutkan.',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatTindakLanjut(Anak $anak, string $namaStrategi, string $mulai): TindakLanjut
    {
        $alternatif = AlternatifStrategi::factory()->create([
            'anak_id' => $anak->id,
            'strategi_id' => StrategiPembelajaran::factory()->create(['nama' => $namaStrategi])->id,
            'aturan_id' => null,
            'status' => 'dipilih',
        ]);

        return TindakLanjut::factory()->create([
            'alternatif_id' => $alternatif->id,
            'tanggal_mulai' => $mulai,
            'status' => 'berjalan',
            'kategori_respons_awal' => KategoriRespons::KurangTertarik,
        ]);
    }

    private function buatObservasi(Anak $anak, string $tanggal, KategoriRespons $respons, ?string $catatan = null): Observasi
    {
        return Observasi::factory()->create([
            'anak_id' => $anak->id,
            'aspek_id' => $this->bahasa->id,
            'tanggal' => $tanggal,
            'kategori_respons' => $respons,
            'catatan_pendukung' => $catatan ?? 'Catatan observasi dummy.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function buka(Anak $anak, array $query = [])
    {
        return $this->actingAs($this->guru)->get(route('guru.perbandingan-respons.anak', [$anak, ...$query]));
    }

    // TC-19-01 | Menampilkan perbandingan respons sebelum dan sesudah lengkap
    public function test_tc_19_01_menampilkan_perbandingan_lengkap(): void
    {
        $respons = $this->buka($this->raka, ['tindak_lanjut' => $this->tl1->id])
            ->assertOk()
            ->assertSee('Perbandingan Respons')
            ->assertSee('Kelompok kecil')
            ->assertSee('Dilanjutkan')
            ->assertSee('Kelompok kecil berhasil, dilanjutkan.')
            ->assertSee('Sering beralih ke mainan lain.')
            ->assertSee('Mau bercerita di depan kelompok.');

        $perbandingan = $respons->viewData('perbandingan');

        $this->assertSame(3, $perbandingan['sebelum']['total']);
        $this->assertSame(KategoriRespons::KurangTertarik, $perbandingan['sebelum']['dominan']);
        $this->assertSame(3, $perbandingan['sesudah']['total']);
        $this->assertSame(KategoriRespons::TerlibatAktif, $perbandingan['sesudah']['dominan']);
        $this->assertSame('naik', $perbandingan['perubahan']['arah']);
        $this->assertSame('Bahasa', $perbandingan['perAspek'][0]['nama']);
        $this->assertSame(1, $perbandingan['evaluasi']->count());
    }

    // TC-19-02 | Mengganti pilihan tindak lanjut pada anak yang sama
    public function test_tc_19_02_mengganti_pilihan_tindak_lanjut(): void
    {
        $tl3 = $this->buatTindakLanjut($this->raka, 'Media visual', '2026-11-05');

        $respons = $this->buka($this->raka, ['tindak_lanjut' => $tl3->id])->assertOk()->assertSee('Media visual');
        $perbandingan = $respons->viewData('perbandingan');

        $this->assertTrue($respons->viewData('tindakLanjut')->is($tl3));
        // Pemisah 05/11: 2 observasi sebelum, 4 sesudah, dan belum ada evaluasi untuk TL ini.
        $this->assertSame(2, $perbandingan['sebelum']['total']);
        $this->assertSame(4, $perbandingan['sesudah']['total']);
        $this->assertSame(0, $perbandingan['evaluasi']->count());
        $respons->assertSee('Tindak lanjut ini belum dievaluasi.');

        // Tanpa pilihan: tindak lanjut dengan tanggal mulai terbaru (TL1).
        $this->assertTrue($this->buka($this->raka)->viewData('tindakLanjut')->is($this->tl1));
    }

    // TC-19-03 | Memfilter rentang tanggal perbandingan
    public function test_tc_19_03_memfilter_rentang_tanggal(): void
    {
        $perbandingan = $this->buka($this->raka, [
            'tindak_lanjut' => $this->tl1->id,
            'sebelum_dari' => '2026-11-01',
            'sebelum_sampai' => '2026-11-05',
        ])->assertOk()->viewData('perbandingan');

        $this->assertSame(2, $perbandingan['sebelum']['total']);
        $this->assertSame(
            ['2026-11-04', '2026-11-02'],
            $perbandingan['sebelum']['observasi']->map(fn (Observasi $o) => $o->tanggal->toDateString())->all(),
        );
        // Panel sesudah tidak ikut terfilter.
        $this->assertSame(3, $perbandingan['sesudah']['total']);
    }

    // TC-19-04 | Menampilkan perbandingan ketika data sesudah belum ada
    public function test_tc_19_04_data_sesudah_belum_ada(): void
    {
        $bima = Anak::factory()->create(['kelas_id' => $this->kelas->id, 'nama' => 'Bima']);
        $tl2 = $this->buatTindakLanjut($bima, 'Kelompok kecil', '2026-11-20');
        $this->buatObservasi($bima, '2026-11-12', KategoriRespons::BelumTerlibat);

        $respons = $this->buka($bima, ['tindak_lanjut' => $tl2->id])
            ->assertOk()
            ->assertSee('Belum ada data observasi setelah strategi diterapkan.')
            ->assertSee('Tindak lanjut ini belum dievaluasi.');

        $perbandingan = $respons->viewData('perbandingan');
        $this->assertSame(1, $perbandingan['sebelum']['total']);
        $this->assertSame(0, $perbandingan['sesudah']['total']);
        $this->assertNull($perbandingan['perubahan']['arah']);
    }

    // TC-19-05 | Validasi rentang tanggal filter tidak valid
    public function test_tc_19_05_rentang_tanggal_tidak_valid(): void
    {
        $respons = $this->buka($this->raka, [
            'tindak_lanjut' => $this->tl1->id,
            'sebelum_dari' => '2026-11-06',
            'sebelum_sampai' => '2026-11-01',
        ])
            ->assertOk()
            ->assertSee('Rentang tanggal sebelum strategi tidak valid: tanggal awal tidak boleh setelah tanggal akhir.');

        // Rentang yang tidak valid diabaikan, data tetap tampil tanpa error.
        $this->assertSame(3, $respons->viewData('perbandingan')['sebelum']['total']);

        $this->buka($this->raka, ['sesudah_dari' => 'bukan-tanggal'])
            ->assertOk()
            ->assertSee('Tanggal awal sesudah strategi tidak valid.');
    }

    // TC-19-06 | Akses tidak sah oleh guru kelas lain
    public function test_tc_19_06_guru_kelas_lain_ditolak(): void
    {
        $guruLain = User::factory()->create();

        $this->actingAs($guruLain)
            ->get(route('guru.perbandingan-respons.anak', $this->raka))
            ->assertForbidden()
            ->assertDontSee('Raka');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('guru.perbandingan-respons.anak', $this->raka))
            ->assertForbidden();
    }

    // TC-19-07 | Tindak lanjut milik anak lain tidak dapat dipilih
    public function test_tc_19_07_tindak_lanjut_anak_lain_ditolak(): void
    {
        $anakLain = Anak::factory()->create(['kelas_id' => $this->kelas->id]);
        $tlLain = $this->buatTindakLanjut($anakLain, 'Media visual', '2026-11-10');

        $this->buka($this->raka, ['tindak_lanjut' => $tlLain->id])->assertNotFound();
    }

    // TC-19-08 | Anak tanpa tindak lanjut menampilkan pemberitahuan
    public function test_tc_19_08_anak_tanpa_tindak_lanjut(): void
    {
        $anak = Anak::factory()->create(['kelas_id' => $this->kelas->id, 'nama' => 'Citra']);

        $this->buka($anak)
            ->assertOk()
            ->assertSee('Citra belum memiliki tindak lanjut')
            ->assertViewHas('perbandingan', null);
    }

    // TC-19-09 | Menu daftar menampilkan anak di kelas guru beserta jumlah tindak lanjut
    public function test_tc_19_09_daftar_anak_di_menu(): void
    {
        $guruLain = User::factory()->create();
        Anak::factory()->create([
            'kelas_id' => Kelas::factory()->create(['guru_id' => $guruLain->id])->id,
            'nama' => 'Anak Kelas Lain',
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.perbandingan-respons.index'))
            ->assertOk()
            ->assertSee('Raka')
            ->assertSee('1 tindak lanjut')
            ->assertSee(route('guru.perbandingan-respons.anak', $this->raka))
            ->assertDontSee('Anak Kelas Lain');
    }
}
