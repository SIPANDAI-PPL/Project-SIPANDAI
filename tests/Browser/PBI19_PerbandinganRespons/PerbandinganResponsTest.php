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
 * Guru login lewat antarmuka, membuka menu Perbandingan Respons, memilih anak, lalu melihat
 * panel sebelum dan sesudah strategi.
 *
 * Tanpa DatabaseMigrations/DatabaseTruncation dan tanpa seeder: data awal dibuat lewat factory
 * dengan kode unik, jadi setiap run menambah data baru di database sipandai_dusk.
 */
class PerbandinganResponsTest extends DuskTestCase
{
    use DataUnik;

    private const SANDI_MIA = 'GuruMia#2026';

    private User $mia;

    private Anak $raka;

    private TindakLanjut $tl1;

    private TindakLanjut $tl2;

    protected function setUp(): void
    {
        parent::setUp();

        $kode = $this->kodeUnik();

        // Pre Condition: Raka punya TL1 (mulai 10 hari lalu) dengan 3 observasi sebelum dan 3 sesudah,
        // serta TL2 (mulai hari ini) tanpa evaluasi.
        $this->mia = User::factory()->create([
            'nama' => "Mia Stacia {$kode}",
            'nama_pengguna' => "mia{$kode}",
            'email' => "mia.{$kode}@tkceria.sch.id",
            'kata_sandi' => self::SANDI_MIA,
        ]);
        $kelas = Kelas::factory()->create(['guru_id' => $this->mia->id, 'kelompok' => 'TK A', 'nama_kelas' => "Melati {$kode}"]);

        // Data dummy, bukan data anak asli.
        $this->raka = Anak::factory()->create(['kelas_id' => $kelas->id, 'nama' => "Raka {$kode}", 'aktif' => true]);
        $aspek = AspekPerkembangan::factory()->create(['nama' => "Bahasa {$kode}"]);

        $this->tl1 = $this->buatTindakLanjut("Kelompok kecil {$kode}", now()->subDays(10)->toDateString());
        $this->tl2 = $this->buatTindakLanjut("Media visual {$kode}", now()->toDateString());

        foreach ([
            [14, KategoriRespons::KurangTertarik, "Sering beralih ke mainan lain {$kode}."],
            [13, KategoriRespons::KurangTertarik, null],
            [12, KategoriRespons::TerlibatDenganPendampingan, null],
            [8, KategoriRespons::TerlibatAktif, "Mau bercerita di depan kelompok {$kode}."],
            [5, KategoriRespons::TerlibatAktif, null],
            [2, KategoriRespons::TerlibatDenganPendampingan, null],
        ] as [$hariLalu, $respons, $catatan]) {
            Observasi::factory()->create([
                'anak_id' => $this->raka->id,
                'guru_id' => $this->mia->id,
                'aspek_id' => $aspek->id,
                'tanggal' => now()->subDays($hariLalu)->toDateString(),
                'kategori_respons' => $respons,
                'catatan_pendukung' => $catatan ?? 'Catatan observasi dummy.',
            ]);
        }

        EvaluasiTindakLanjut::factory()->create([
            'tindak_lanjut_id' => $this->tl1->id,
            'tanggal' => now()->subDay()->toDateString(),
            'kesimpulan' => 'dilanjutkan',
            'catatan' => "Kelompok kecil berhasil, dilanjutkan {$kode}.",
        ]);
    }

    // TC-19-01 | Normal | Menampilkan perbandingan respons sebelum dan sesudah lengkap
    public function test_tc_19_01_menampilkan_perbandingan_lengkap(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaPerbandingan($browser);

            $browser->select('@pilih-tindak-lanjut', (string) $this->tl1->id)
                ->waitForTextIn('@strategi-diterapkan', $this->tl1->alternatif->strategi->nama)
                ->assertSeeIn('@total-sebelum', '3 observasi')
                ->assertSeeIn('@dominan-sebelum', 'Kurang tertarik')
                ->assertSeeIn('@total-sesudah', '3 observasi')
                ->assertSeeIn('@dominan-sesudah', 'Terlibat aktif')
                ->assertAttribute('@indikator-perubahan', 'data-arah', 'naik')
                ->assertSeeIn('@indikator-perubahan', 'naik')
                ->assertSeeIn('@panel-evaluasi', 'Dilanjutkan')
                ->assertSeeIn('@panel-sebelum', "Sering beralih ke mainan lain {$this->kodeUnik()}.")
                ->assertSeeIn('@panel-sesudah', "Mau bercerita di depan kelompok {$this->kodeUnik()}.")
                ->assertSeeIn('@tabel-aspek', "Bahasa {$this->kodeUnik()}");
        });
    }

    // TC-19-04 | Exception | Data sesudah belum ada menampilkan pemberitahuan
    public function test_tc_19_04_data_sesudah_belum_ada(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaPerbandingan($browser);

            // TL2 mulai hari ini dan menjadi pilihan bawaan karena tanggal mulainya terbaru.
            $browser->assertSelected('@pilih-tindak-lanjut', (string) $this->tl2->id)
                ->assertSeeIn('@total-sebelum', '6 observasi')
                ->assertSeeIn('@kosong-sesudah', 'Belum ada data observasi setelah strategi diterapkan.')
                ->assertSeeIn('@panel-evaluasi', 'Tindak lanjut ini belum dievaluasi.')
                ->assertAttribute('@indikator-perubahan', 'data-arah', 'kosong');
        });
    }

    // TC-19-05 | Exception | Rentang tanggal tidak valid menampilkan pesan validasi
    public function test_tc_19_05_rentang_tanggal_tidak_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaPerbandingan($browser);

            $browser->select('@pilih-tindak-lanjut', (string) $this->tl1->id)
                ->waitForTextIn('@strategi-diterapkan', $this->tl1->alternatif->strategi->nama);
            $this->isiTanggal($browser, 'sebelum_dari', now()->subDays(12)->toDateString());
            $this->isiTanggal($browser, 'sebelum_sampai', now()->subDays(14)->toDateString());

            $browser->click('@tombol-terapkan')
                ->waitFor('@galat-filter')
                ->assertSeeIn('@galat-filter', 'Rentang tanggal sebelum strategi tidak valid: tanggal awal tidak boleh setelah tanggal akhir.')
                // Rentang diabaikan, data tetap tampil.
                ->assertSeeIn('@total-sebelum', '3 observasi');
        });
    }

    private function buatTindakLanjut(string $namaStrategi, string $mulai): TindakLanjut
    {
        $alternatif = AlternatifStrategi::factory()->create([
            'anak_id' => $this->raka->id,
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
            ->press('Masuk')
            ->waitUntilMissing('input[name="kata_sandi"]');
    }

    /**
     * Buka lewat menu Perbandingan Respons di sidebar, lalu pilih anak.
     */
    private function bukaPerbandingan(Browser $browser): Browser
    {
        return $browser->clickLink('Perbandingan Respons')
            ->waitForLocation('/guru/perbandingan-respons')
            ->waitFor('@anak-'.$this->raka->id)
            ->click('@anak-'.$this->raka->id)
            ->waitForLocation('/guru/anak/'.$this->raka->id.'/perbandingan-respons')
            ->waitFor('@form-perbandingan');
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
