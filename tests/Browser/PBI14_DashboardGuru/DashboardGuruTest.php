<?php

namespace Tests\Browser\PBI14_DashboardGuru;

use App\Enums\KategoriRespons;
use App\Models\Aktivitas;
use App\Models\AlternatifStrategi;
use App\Models\Anak;
use App\Models\AspekPerkembangan;
use App\Models\Kelas;
use App\Models\Observasi;
use App\Models\StrategiPembelajaran;
use App\Models\TindakLanjut;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUnik;
use Tests\DuskTestCase;

/**
 * PBI-14 Dashboard Guru (FR-15, NFR-04).
 *
 * Browser: ringkasan kelas, observasi terbaru, filter, panel perhatian,
 * kondisi kosong, dan pembatasan akses kelas.
 *
 * Tanpa DatabaseMigrations/DatabaseTruncation dan tanpa seeder: prasyarat
 * dibuat lewat factory dengan kode unik, jadi setiap run menambah data baru
 * di database sipandai_dusk dan data run sebelumnya tetap tersimpan.
 */
class DashboardGuruTest extends DuskTestCase
{
    use DataUnik;

    private const KATA_SANDI = 'GuruMia#2026';

    private User $guru;

    private Kelas $kelas;

    private Kelas $kelasKosong;

    /** @var array<string, AspekPerkembangan> */
    private array $aspek = [];

    /** @var array<string, Aktivitas> */
    private array $aktivitas = [];

    /** @var array<string, StrategiPembelajaran> */
    private array $strategi = [];

    /** @var array<int, Anak> */
    private array $anak = [];

    protected function setUp(): void
    {
        parent::setUp();

        $kode = $this->kodeUnik();

        $this->guru = User::factory()->create([
            'nama' => "Mia Stacia {$kode}",
            'nama_pengguna' => "mia{$kode}",
            'email' => "mia.{$kode}@tkceria.sch.id",
            'kata_sandi' => self::KATA_SANDI,
        ]);

        $this->kelas = Kelas::factory()->create([
            'guru_id' => $this->guru->id,
            'kelompok' => 'TK A',
            'nama_kelas' => "Melati {$kode}",
        ]);

        $this->kelasKosong = Kelas::factory()->create([
            'guru_id' => $this->guru->id,
            'kelompok' => 'TK B',
            'nama_kelas' => "Mawar {$kode}",
        ]);

        foreach (['Kognitif', 'Bahasa', 'Seni'] as $nama) {
            $this->aspek[$nama] = AspekPerkembangan::factory()->create(['nama' => "{$nama} {$kode}"]);
        }
        foreach (['Menyusun balok', 'Bercerita', 'Menggambar bebas'] as $nama) {
            $this->aktivitas[$nama] = Aktivitas::factory()->create(['nama' => "{$nama} {$kode}"]);
        }
        foreach (['Media visual', 'Kelompok kecil'] as $nama) {
            $this->strategi[$nama] = StrategiPembelajaran::factory()->create(['nama' => "{$nama} {$kode}"]);
        }

        foreach ([1, 2, 3, 4, 5, 6] as $nomor) {
            $this->anak[$nomor] = Anak::factory()->create([
                'kelas_id' => $this->kelas->id,
                'nama' => "Anak {$nomor} {$kode}",
                'nama_panggilan' => "Anak{$nomor}",
                'aktif' => true,
            ]);
        }

        Anak::factory()->nonaktif()->create([
            'kelas_id' => $this->kelas->id,
            'nama' => "Anak Nonaktif {$kode}",
            'nama_panggilan' => 'Nonaktif',
        ]);

        $this->buatObservasi($this->anak[1], now()->toDateString(), 'Menyusun balok', 'Media visual', 'Kognitif', KategoriRespons::TerlibatAktif);
        $this->buatObservasi($this->anak[2], now()->subDay()->toDateString(), 'Bercerita', 'Kelompok kecil', 'Bahasa', KategoriRespons::KurangTertarik);
        $this->buatObservasi($this->anak[3], now()->subDays(2)->toDateString(), 'Menggambar bebas', 'Media visual', 'Seni', KategoriRespons::TerlibatDenganPendampingan);
        $this->buatObservasi($this->anak[4], now()->subDays(3)->toDateString(), 'Menyusun balok', 'Kelompok kecil', 'Kognitif', KategoriRespons::BelumTerlibat);

        AlternatifStrategi::factory()->create([
            'anak_id' => $this->anak[2]->id,
            'strategi_id' => $this->strategi['Media visual']->id,
            'status' => 'disarankan',
            'dasar_saran' => 'Saran media visual',
        ]);
        AlternatifStrategi::factory()->create([
            'anak_id' => $this->anak[5]->id,
            'strategi_id' => $this->strategi['Kelompok kecil']->id,
            'status' => 'diabaikan',
            'dasar_saran' => 'Saran diabaikan',
        ]);

        $alternatifBerjalan = AlternatifStrategi::factory()->create([
            'anak_id' => $this->anak[1]->id,
            'strategi_id' => $this->strategi['Media visual']->id,
            'status' => 'dipilih',
        ]);
        TindakLanjut::factory()->create([
            'alternatif_id' => $alternatifBerjalan->id,
            'status' => 'berjalan',
            'rencana' => "Rencana berjalan {$kode}",
            'tanggal_mulai' => now()->toDateString(),
        ]);

        $alternatifSelesai = AlternatifStrategi::factory()->create([
            'anak_id' => $this->anak[3]->id,
            'strategi_id' => $this->strategi['Kelompok kecil']->id,
            'status' => 'dipilih',
        ]);
        TindakLanjut::factory()->create([
            'alternatif_id' => $alternatifSelesai->id,
            'status' => 'selesai',
            'rencana' => "Rencana selesai {$kode}",
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
        ]);
    }

    public function test_tc_14_01_dashboard_tampil_setelah_login(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masuk($browser)
                ->waitForLocation('/guru/dashboard')
                ->assertSee('Selamat datang, '.$this->guru->nama)
                ->assertPresent('@jumlah-anak')
                ->assertPresent('@observasi-pekan-ini')
                ->assertPresent('@sudah-diobservasi')
                ->assertPresent('@tindak-lanjut-berjalan')
                ->assertSee($this->anak[1]->nama_panggilan)
                ->assertSee('Observasi terbaru');
        });
    }

    public function test_tc_14_03_filter_dan_reset_observasi(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masuk($browser)
                ->waitForLocation('/guru/dashboard');

            $browser->select('respons', KategoriRespons::KurangTertarik->value)
                ->waitForText('Hapus filter')
                ->assertSee($this->anak[2]->nama_panggilan)
                ->assertMissing('[data-anak="'.$this->anak[1]->nama_panggilan.'"]');

            $browser->clickLink('Hapus filter')
                ->waitUntilMissingText('Hapus filter')
                ->assertSee($this->anak[1]->nama_panggilan);
        });
    }

    public function test_tc_14_04_05_06_panel_perlu_perhatian(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masuk($browser)
                ->waitForLocation('/guru/dashboard')
                ->assertSee('Belum diobservasi')
                ->assertSee($this->anak[5]->nama_panggilan)
                ->assertDontSee('Nonaktif')
                ->assertSee('Saran strategi baru')
                ->assertPresent('[data-saran="disarankan"]')
                ->assertDontSee('Saran diabaikan')
                ->assertSee('Tindak lanjut berjalan')
                ->assertPresent('[data-tindak-lanjut="belum-selesai"]')
                ->assertDontSee("Rencana selesai {$this->kodeUnik()}");
        });
    }

    public function test_tc_14_07_ganti_kelas_mengubah_ringkasan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->masuk($browser)
                ->waitForLocation('/guru/dashboard')
                ->select('kelas', (string) $this->kelasKosong->id)
                ->waitForText('Belum ada observasi di kelas ini')
                ->assertSeeIn('@jumlah-anak', '0')
                ->assertDontSee($this->anak[1]->nama_panggilan);
        });
    }

    public function test_tc_14_08_guru_belum_punya_kelas_melihat_pesan(): void
    {
        $guruTanpaKelas = User::factory()->create([
            'nama' => 'Guru Tanpa Kelas '.$this->kodeUnik(),
            'nama_pengguna' => 'tanpakelas'.$this->kodeUnik(),
            'email' => 'tanpakelas.'.$this->kodeUnik().'@tkceria.sch.id',
            'kata_sandi' => self::KATA_SANDI,
        ]);

        $this->browse(function (Browser $browser) use ($guruTanpaKelas) {
            $this->loginSebagai($browser, $guruTanpaKelas)
                ->waitForLocation('/guru/dashboard')
                ->assertSee('Belum ada kelas Anda')
                ->assertSee('Hubungi admin sekolah')
                ->assertSee('Muat ulang');
        });
    }

    private function masuk(Browser $browser): Browser
    {
        return $this->loginSebagai($browser, $this->guru);
    }

    private function loginSebagai(Browser $browser, User $user): Browser
    {
        return $browser->logout()
            ->visit('/login')
            ->type('login', $user->nama_pengguna)
            ->type('kata_sandi', self::KATA_SANDI)
            ->press('Masuk');
    }

    private function buatObservasi(
        Anak $anak,
        string $tanggal,
        string $aktivitas,
        string $strategi,
        string $aspek,
        KategoriRespons $respons,
    ): void {
        Observasi::factory()->create([
            'anak_id' => $anak->id,
            'guru_id' => $this->guru->id,
            'aktivitas_id' => $this->aktivitas[$aktivitas]->id,
            'strategi_id' => $this->strategi[$strategi]->id,
            'aspek_id' => $this->aspek[$aspek]->id,
            'tanggal' => $tanggal,
            'kategori_respons' => $respons,
        ]);
    }
}
