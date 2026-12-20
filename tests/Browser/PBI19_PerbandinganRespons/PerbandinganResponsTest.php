<?php

namespace Tests\Browser\PBI19_PerbandinganRespons;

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
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUnik;
use Tests\DuskTestCase;

/**
 * PBI-19 Perbandingan Respons Sebelum dan Sesudah Strategi Diterapkan.
 *
 * Tiga test case utama PBI-19 dijalankan lewat Chrome (Dusk) agar setiap langkah dapat
 * ditonton lewat noVNC (http://localhost:7900):
 * - TC-19-01 menampilkan perbandingan lengkap Raka/TL1
 * - TC-19-02 memfilter rentang sebelum 1–5 November 2026
 * - TC-19-03 data sesudah belum ada untuk Bima/TL2
 *
 * Tanpa DatabaseMigrations/DatabaseTruncation dan tanpa seeder: data awal dibuat lewat factory
 * dengan kode unik, jadi setiap run menambah data baru di database sipandai_dusk.
 */
class PerbandinganResponsTest extends DuskTestCase
{
    use DataUnik;

    private const SANDI_MIA = 'GuruMia#2026';

    private const TUNGGU = 10;

    /** Jeda (milidetik) antarlangkah agar proses mudah ditonton lewat noVNC. */
    private const JEDA = 1000;

    private User $mia;

    private Anak $raka;

    private Anak $bima;

    private TindakLanjut $tl1;

    private TindakLanjut $tl2;

    private AspekPerkembangan $aspek;

    private string $catatanSebelum;

    private string $catatanSesudah;

    protected function setUp(): void
    {
        parent::setUp();

        $kode = $this->kodeUnik();

        // Pre Condition: Raka punya TL1 (mulai 10/11/2026) dengan 3 observasi sebelum dan 3 sesudah,
        // serta evaluasi berhasil. Bima punya TL2 (mulai hari ini) dengan data sesudah belum ada.
        $this->mia = User::factory()->create([
            'nama' => "Mia Stacia {$kode}",
            'nama_pengguna' => "mia{$kode}",
            'email' => "mia.{$kode}@tkceria.sch.id",
            'kata_sandi' => self::SANDI_MIA,
        ]);
        $kelas = Kelas::factory()->create([
            'guru_id' => $this->mia->id,
            'kelompok' => 'TK A',
            'nama_kelas' => "Melati {$kode}",
        ]);

        // Data dummy, bukan data anak asli.
        $this->raka = Anak::factory()->create(['kelas_id' => $kelas->id, 'nama' => "Raka {$kode}", 'aktif' => true]);
        $this->bima = Anak::factory()->create(['kelas_id' => $kelas->id, 'nama' => "Bima {$kode}", 'aktif' => true]);
        $this->aspek = AspekPerkembangan::factory()->create(['nama' => "Bahasa {$kode}"]);

        $this->tl1 = $this->buatTindakLanjut($this->raka, "Kelompok kecil {$kode}", '2026-11-10');
        $this->tl2 = $this->buatTindakLanjut($this->bima, "Media visual {$kode}", now()->toDateString());

        $this->catatanSebelum = "Sering beralih ke mainan lain {$kode}.";
        $this->catatanSesudah = "Mau bercerita di depan kelompok {$kode}.";

        foreach ([
            [$this->raka, '2026-11-02', KategoriRespons::KurangTertarik, $this->catatanSebelum],
            [$this->raka, '2026-11-04', KategoriRespons::KurangTertarik, null],
            [$this->raka, '2026-11-07', KategoriRespons::TerlibatDenganPendampingan, null],
            [$this->raka, '2026-11-11', KategoriRespons::TerlibatAktif, $this->catatanSesudah],
            [$this->raka, '2026-11-13', KategoriRespons::TerlibatAktif, null],
            [$this->raka, '2026-11-17', KategoriRespons::TerlibatDenganPendampingan, null],
            [$this->bima, now()->subDays(2)->toDateString(), KategoriRespons::BelumTerlibat, "Belum mau bergabung {$kode}."],
        ] as [$anak, $tanggal, $respons, $catatan]) {
            Observasi::factory()->create([
                'anak_id' => $anak->id,
                'guru_id' => $this->mia->id,
                'aspek_id' => $this->aspek->id,
                'tanggal' => $tanggal,
                'kategori_respons' => $respons,
                'catatan_pendukung' => $catatan ?? 'Catatan observasi dummy.',
            ]);
        }

        EvaluasiTindakLanjut::factory()->create([
            'tindak_lanjut_id' => $this->tl1->id,
            'dicatat_oleh' => $this->mia->id,
            'tanggal' => '2026-11-18',
            'kesimpulan' => 'dilanjutkan',
            'catatan' => "Kelompok kecil berhasil, dilanjutkan {$kode}.",
        ]);
    }

    // TC-19-01 | Normal | Menampilkan perbandingan respons sebelum dan sesudah lengkap
    public function test_tc_19_01_menampilkan_perbandingan_lengkap(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaPerbandingan($browser, $this->raka);

            $browser->select('@pilih-tindak-lanjut', (string) $this->tl1->id)
                ->waitForTextIn('@strategi-diterapkan', $this->tl1->alternatif->strategi->nama)
                ->pause(self::JEDA)
                ->assertSeeIn('@total-sebelum', '3 observasi')
                ->assertSeeIn('@dominan-sebelum', 'Kurang Antusias')
                ->assertSeeIn('@panel-sebelum', 'Kurang Antusias:')
                ->assertSeeIn('@total-sesudah', '3 observasi')
                ->assertSeeIn('@dominan-sesudah', 'Antusias')
                ->assertSeeIn('@panel-sesudah', 'Antusias:')
                ->assertAttribute('@indikator-perubahan', 'data-arah', 'naik')
                ->assertSeeIn('@indikator-perubahan', 'naik')
                ->assertSeeIn('@panel-evaluasi', 'Berhasil')
                ->assertSeeIn('@panel-evaluasi', "Kelompok kecil berhasil, dilanjutkan {$this->kodeUnik()}.")
                ->assertSeeIn('@panel-sebelum', $this->catatanSebelum)
                ->assertSeeIn('@panel-sesudah', $this->catatanSesudah)
                ->assertSeeIn('@tabel-aspek', "Bahasa {$this->kodeUnik()}")
                ->pause(self::JEDA);
        });
    }

    // TC-19-02 | Normal | Memfilter rentang tanggal sebelum 1–5 November 2026
    public function test_tc_19_02_filter_rentang_sebelum(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaPerbandingan($browser, $this->raka);

            $browser->select('@pilih-tindak-lanjut', (string) $this->tl1->id)
                ->waitForTextIn('@strategi-diterapkan', $this->tl1->alternatif->strategi->nama)
                ->pause(self::JEDA);

            $this->isiTanggal($browser, 'sebelum_dari', '2026-11-01');
            $this->isiTanggal($browser, 'sebelum_sampai', '2026-11-05');
            $browser->pause(self::JEDA);

            $browser->click('@tombol-terapkan')
                ->waitForTextIn('@total-sebelum', '2 observasi', self::TUNGGU)
                ->assertSeeIn('@panel-sebelum', '02/11/2026')
                ->assertSeeIn('@panel-sebelum', '04/11/2026')
                ->assertDontSeeIn('@panel-sebelum', '07/11/2026')
                ->assertSeeIn('@total-sesudah', '3 observasi')
                ->pause(self::JEDA);
        });
    }

    // TC-19-03 | Exception | Data sesudah belum ada menampilkan pemberitahuan
    public function test_tc_19_03_perbandingan_data_sesudah_belum_ada(): void
    {
        $this->actingAs($this->mia)
            ->get(route('guru.perbandingan-respons.anak', [$this->bima, 'tindak_lanjut' => $this->tl2->id]))
            ->assertOk();

        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaPerbandingan($browser, $this->bima);

            $browser->assertSelected('@pilih-tindak-lanjut', (string) $this->tl2->id)
                ->waitForTextIn('@strategi-diterapkan', $this->tl2->alternatif->strategi->nama)
                ->pause(self::JEDA)
                ->assertSeeIn('@total-sebelum', '1 observasi')
                ->assertSeeIn('@kosong-sesudah', 'Belum ada data observasi setelah strategi diterapkan')
                ->assertSeeIn('@panel-evaluasi', 'Tindak lanjut ini belum dievaluasi.')
                ->assertAttribute('@indikator-perubahan', 'data-arah', 'kosong')
                ->pause(self::JEDA);
        });
    }

    private function buatTindakLanjut(Anak $anak, string $namaStrategi, string $mulai): TindakLanjut
    {
        $alternatif = AlternatifStrategi::factory()->create([
            'anak_id' => $anak->id,
            'strategi_id' => StrategiPembelajaran::factory()->create(['nama' => $namaStrategi, 'aktif' => true])->id,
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

    private function login(Browser $browser): Browser
    {
        return $browser->logout()
            ->visit('/')
            ->waitFor('@tombol-atas')
            ->click('@tombol-atas')
            ->waitForLocation('/login')
            ->type('login', $this->mia->nama_pengguna)
            ->type('kata_sandi', self::SANDI_MIA)
            ->pause(self::JEDA)
            ->press('Masuk')
            ->waitUntilMissing('input[name="kata_sandi"]')
            ->pause(self::JEDA);
    }

    /**
     * Buka lewat menu Perbandingan Respons di sidebar, lalu pilih anak.
     */
    private function bukaPerbandingan(Browser $browser, Anak $anak): Browser
    {
        return $browser->clickLink('Perbandingan Respons')
            ->waitForLocation('/guru/perbandingan-respons')
            ->waitFor('@anak-'.$anak->id)
            ->pause(self::JEDA)
            ->click('@anak-'.$anak->id)
            ->waitForLocation('/guru/anak/'.$anak->id.'/perbandingan-respons')
            ->waitFor('@form-perbandingan')
            ->pause(self::JEDA);
    }

    /**
     * Isi input tanggal lewat script (input date sulit diketik lintas locale).
     */
    private function isiTanggal(Browser $browser, string $id, string $tanggal): Browser
    {
        $browser->script(
            "const el = document.getElementById('{$id}');"
            ."el.value = '{$tanggal}';"
            ."el.dispatchEvent(new Event('input', { bubbles: true }));"
        );

        return $browser->assertInputValue('#'.$id, $tanggal);
    }
}
