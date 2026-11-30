<?php

namespace Tests\Browser\PBI03_KelolaKelas;

use App\Http\Controllers\Admin\KelasController;
use App\Models\Kelas;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUnik;
use Tests\DuskTestCase;

/**
 * PBI-3 Kelola Kelas, Tahun Ajaran, dan Penugasan Guru Pengampu.
 * Skenario TS.Kls.03.01 – TS.Kls.03.06.
 *
 * Database sipandai_dusk tidak dikosongkan, jadi test ini tanpa DatabaseMigrations/RefreshDatabase
 * dan tanpa seeder. Prasyarat dibuat lewat factory dengan kode unik (DataUnik) agar test bisa
 * dijalankan berulang kali.
 *
 * Chrome tampil dengan GUI (tonton lewat noVNC http://localhost:7900). Jeda visual diatur
 * DUSK_JEDA_MS di .env.dusk.local (bawaan 800 ms) dan dimatikan saat DUSK_HEADLESS=true.
 */
class KelolaKelasBrowserTest extends DuskTestCase
{
    use DataUnik;

    private const SANDI_ADMIN = 'Admin#2026';

    private const SANDI_GURU = 'Guru#2026';

    private User $admin;

    private User $guruMia;

    private User $guruAyu;

    private User $guruCuti;

    /** Tahun ajaran berjalan, sama dengan pilihan bawaan halaman Kelola Kelas. */
    private string $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $kode = $this->kodeUnik();
        $this->tahun = KelasController::tahunAjaranBerjalan();

        $this->admin = User::factory()->admin()->create([
            'nama' => "Admin SIPANDAI {$kode}",
            'nama_pengguna' => "admin{$kode}",
            'email' => "admin{$kode}@tkceria.sch.id",
            'kata_sandi' => self::SANDI_ADMIN,
        ]);

        $this->guruMia = $this->buatGuru("Mia Stacia {$kode}", "miastacia{$kode}");
        $this->guruAyu = $this->buatGuru("Ayu Rizki {$kode}", "ayurizki{$kode}");
        $this->guruCuti = $this->buatGuru("Guru Cuti {$kode}", "gurucuti{$kode}", aktif: false);
    }

    /**
     * Jeda singkat agar alur di layar mudah diikuti. Tidak ada jeda saat mode tanpa tampilan.
     */
    protected function visualPause(Browser $browser, ?int $ms = null): Browser
    {
        if ($this->jalankanTanpaTampilan()) {
            return $browser;
        }

        $ms ??= (int) env('DUSK_JEDA_MS', 800);

        return $ms > 0 ? $browser->pause($ms) : $browser;
    }

    // ---------------------------------------------------------------- Skenario

    public function test_ts_kls_03_01_admin_melihat_halaman_kelola_kelas(): void
    {
        $kode = $this->kodeUnik();
        $melati = $this->buatKelas($this->guruMia, "Melati {$kode}", 'TK A');
        $cendrawasih = $this->buatKelas($this->guruAyu, "Cendrawasih {$kode}", 'TK B');

        $this->browse(function (Browser $browser) use ($melati, $cendrawasih) {
            $this->masukDanBukaKelolaKelas($browser)
                ->assertSee('Kelola Kelas dan Penugasan Guru')
                // Menu sidebar Kelola Kelas & Penugasan ditandai aktif.
                ->assertPresent('a[aria-current="page"][href$="/classes"]')
                ->select('@filter-tahun', $this->tahun)
                ->waitFor('@baris-kelas-'.$melati->id)
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->assertSeeIn('@baris-kelas-'.$melati->id, $melati->nama_kelas)
                ->assertSeeIn('@baris-kelas-'.$melati->id, 'TK A')
                ->assertSeeIn('@baris-kelas-'.$melati->id, $this->guruMia->nama)
                ->assertSeeIn('@baris-kelas-'.$cendrawasih->id, $cendrawasih->nama_kelas)
                ->assertSeeIn('@baris-kelas-'.$cendrawasih->id, 'TK B')
                ->assertSeeIn('@baris-kelas-'.$cendrawasih->id, $this->guruAyu->nama)
                ->tap(fn (Browser $b) => $this->visualPause($b));
        });
    }

    public function test_ts_kls_03_02_guru_tidak_dapat_membuka_halaman_kelola_kelas(): void
    {
        $this->buatKelas($this->guruMia, 'Melati '.$this->kodeUnik(), 'TK A');

        $this->browse(function (Browser $browser) {
            $this->masuk($browser, $this->guruMia->nama_pengguna, self::SANDI_GURU)
                ->waitForLocation('/guru/dashboard')
                ->tap(fn (Browser $b) => $this->visualPause($b))
                // Menu kelola kelas tidak tampil untuk guru.
                ->assertDontSeeLink('Kelola Kelas & Penugasan')
                ->visit('/classes')
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->assertSee('403')
                ->assertDontSee('Kelola Kelas dan Penugasan Guru');
        });
    }

    public function test_ts_kls_03_03_admin_menambah_kelas_dan_tahun_ajaran_valid(): void
    {
        $namaKelas = 'Kelas Ceria '.$this->kodeUnik();

        $this->browse(function (Browser $browser) use ($namaKelas) {
            $this->masukDanBukaKelolaKelas($browser)
                ->click('@tombol-tambah-kelas')
                ->waitFor('#drawer-kelas[open]')
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->within('@drawer-kelas', function (Browser $drawer) use ($namaKelas) {
                    $drawer->assertSee('Tambah Kelas')
                        // Guru nonaktif tidak bisa dipilih.
                        ->assertDontSeeIn('@pilih-guru', $this->guruCuti->nama)
                        ->type('nama_kelas', $namaKelas)
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->select('kelompok', 'TK A')
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->clear('tahun_ajaran')
                        ->type('tahun_ajaran', $this->tahun)
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->select('guru_id', (string) $this->guruMia->id)
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->click('@simpan-kelas');
                })
                ->waitForTextIn('@pesan-status', "Kelas {$namaKelas} berhasil disimpan.")
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->assertQueryStringHas('tahun_ajaran', $this->tahun)
                ->assertSeeIn('@tabel-kelas', $namaKelas)
                ->assertSeeIn('@tabel-kelas', $this->guruMia->nama)
                ->tap(fn (Browser $b) => $this->visualPause($b));
        });

        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => $namaKelas,
            'kelompok' => 'TK A',
            'tahun_ajaran' => $this->tahun,
            'guru_id' => $this->guruMia->id,
        ]);
    }

    public function test_ts_kls_03_04_admin_menugaskan_guru_pengampu_pada_kelas(): void
    {
        $kelas = $this->buatKelas($this->guruMia, 'Melati '.$this->kodeUnik(), 'TK A');

        $this->browse(function (Browser $browser) use ($kelas) {
            $this->masukDanBukaKelolaKelas($browser)
                ->select('@filter-tahun', $this->tahun)
                ->waitFor('@baris-kelas-'.$kelas->id)
                ->assertSeeIn('@baris-kelas-'.$kelas->id, $this->guruMia->nama)
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->click('@ganti-guru-'.$kelas->id)
                ->waitFor('#modal-guru[open]')
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->within('@modal-guru', function (Browser $modal) use ($kelas) {
                    $modal->assertSee('Ganti Guru Pengampu')
                        ->assertSee($kelas->nama_kelas)
                        ->assertDontSeeIn('@pilih-guru-pengampu', $this->guruCuti->nama)
                        ->select('guru_id', (string) $this->guruAyu->id)
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->click('@simpan-guru');
                })
                ->waitForTextIn('@pesan-status', "Guru pengampu {$kelas->nama_kelas} berhasil diperbarui.")
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->assertSeeIn('@baris-kelas-'.$kelas->id, $this->guruAyu->nama)
                ->assertDontSeeIn('@baris-kelas-'.$kelas->id, $this->guruMia->nama)
                ->tap(fn (Browser $b) => $this->visualPause($b));
        });

        $this->assertDatabaseHas('kelas', ['id' => $kelas->id, 'guru_id' => $this->guruAyu->id]);
    }

    public function test_ts_kls_03_05_validasi_gagal_jika_form_kelas_kosong(): void
    {
        // Database Dusk tidak dikosongkan, jadi bandingkan jumlah sebelum dan sesudah.
        $jumlahAwal = Kelas::query()->count();

        $this->browse(function (Browser $browser) {
            $this->masukDanBukaKelolaKelas($browser)
                ->click('@tombol-tambah-kelas')
                ->waitFor('#drawer-kelas[open]')
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->within('@drawer-kelas', function (Browser $drawer) {
                    $drawer->clear('tahun_ajaran')
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->click('@simpan-kelas');
                })
                // Halaman dimuat ulang dan drawer terbuka lagi berisi galat validasi.
                ->waitFor('@galat-nama_kelas')
                ->waitFor('#drawer-kelas[open]')
                ->tap(fn (Browser $b) => $this->visualPause($b, 1000))
                ->within('@drawer-kelas', function (Browser $drawer) {
                    $drawer->assertSeeIn('@galat-nama_kelas', 'Nama kelas wajib diisi.')
                        ->assertSeeIn('@galat-kelompok', 'Kelompok wajib dipilih.')
                        ->assertSeeIn('@galat-tahun_ajaran', 'Tahun ajaran wajib diisi.')
                        ->assertSeeIn('@galat-guru_id', 'Pilih satu guru pengampu.');
                })
                ->assertMissing('@pesan-status');
        });

        $this->assertDatabaseCount('kelas', $jumlahAwal);
    }

    public function test_ts_kls_03_06_admin_mengubah_data_kelas_dan_tahun_ajaran(): void
    {
        $kelas = $this->buatKelas($this->guruMia, 'Melati '.$this->kodeUnik(), 'TK A');
        $namaBaru = 'Melati Ceria '.$this->kodeUnik();

        $this->browse(function (Browser $browser) use ($kelas, $namaBaru) {
            $this->masukDanBukaKelolaKelas($browser)
                ->select('@filter-tahun', $this->tahun)
                ->waitFor('@baris-kelas-'.$kelas->id)
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->click('@ubah-kelas-'.$kelas->id)
                ->waitFor('#drawer-kelas[open]')
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->within('@drawer-kelas', function (Browser $drawer) use ($kelas, $namaBaru) {
                    $drawer->assertSee('Ubah Kelas')
                        ->assertInputValue('nama_kelas', $kelas->nama_kelas)
                        // Guru pengampu diganti lewat modal terpisah, bukan dari form ubah.
                        ->assertMissing('@pilih-guru')
                        ->clear('nama_kelas')
                        ->type('nama_kelas', $namaBaru)
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->select('kelompok', 'TK B')
                        ->tap(fn (Browser $b) => $this->visualPause($b))
                        ->click('@simpan-kelas');
                })
                ->waitForTextIn('@pesan-status', "Kelas {$namaBaru} berhasil diperbarui.")
                ->tap(fn (Browser $b) => $this->visualPause($b))
                ->assertSeeIn('@baris-kelas-'.$kelas->id, $namaBaru)
                ->assertSeeIn('@baris-kelas-'.$kelas->id, 'TK B')
                ->assertSeeIn('@baris-kelas-'.$kelas->id, $this->guruMia->nama)
                ->tap(fn (Browser $b) => $this->visualPause($b));
        });

        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'nama_kelas' => $namaBaru,
            'kelompok' => 'TK B',
            'tahun_ajaran' => $this->tahun,
            'guru_id' => $this->guruMia->id,
        ]);
    }

    // ---------------------------------------------------------------- Bantuan

    private function buatGuru(string $nama, string $namaPengguna, bool $aktif = true): User
    {
        return User::factory()->create([
            'nama' => $nama,
            'nama_pengguna' => $namaPengguna,
            'email' => "{$namaPengguna}@tkceria.sch.id",
            'kata_sandi' => self::SANDI_GURU,
            'aktif' => $aktif,
        ]);
    }

    private function buatKelas(User $guru, string $nama, string $kelompok): Kelas
    {
        return Kelas::factory()->create([
            'guru_id' => $guru->id,
            'nama_kelas' => $nama,
            'kelompok' => $kelompok,
            'tahun_ajaran' => $this->tahun,
        ]);
    }

    /**
     * Login lewat formulir. Sesi browser dipakai ulang antar-test, jadi keluar dulu.
     */
    private function masuk(Browser $browser, string $namaPengguna, string $kataSandi): Browser
    {
        return $browser->logout()
            ->visit('/login')
            ->waitFor('input[name="login"]')
            ->tap(fn (Browser $b) => $this->visualPause($b))
            ->type('login', $namaPengguna)
            ->tap(fn (Browser $b) => $this->visualPause($b))
            ->type('kata_sandi', $kataSandi)
            ->tap(fn (Browser $b) => $this->visualPause($b))
            ->press('Masuk');
    }

    /**
     * Login sebagai admin, lalu buka menu Kelola Kelas & Penugasan di sidebar.
     */
    private function masukDanBukaKelolaKelas(Browser $browser): Browser
    {
        return $this->masuk($browser, $this->admin->nama_pengguna, self::SANDI_ADMIN)
            ->waitForLocation('/admin/dashboard')
            ->tap(fn (Browser $b) => $this->visualPause($b))
            ->clickLink('Kelola Kelas & Penugasan')
            ->waitForLocation('/classes')
            ->assertPathIs('/classes')
            ->tap(fn (Browser $b) => $this->visualPause($b));
    }
}
