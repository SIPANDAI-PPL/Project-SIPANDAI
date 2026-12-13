<?php

namespace Tests\Browser\PBI20_LaporanRingkasan;

use App\Enums\KategoriRespons;
use App\Models\AlternatifStrategi;
use App\Models\Anak;
use App\Models\AspekPerkembangan;
use App\Models\EvaluasiTindakLanjut;
use App\Models\Kelas;
use App\Models\Laporan;
use App\Models\Observasi;
use App\Models\StrategiPembelajaran;
use App\Models\TindakLanjut;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUnik;
use Tests\DuskTestCase;

/**
 * PBI-20 Laporan Ringkasan per Anak dan per Kelas (FR-10, NFR-04, NFR-06).
 *
 * Browser: seluruh test case TC-20-01 sampai TC-20-10, mengikuti alur Jira:
 * guru login, buka menu Laporan, pilih jenis/kelas/anak, isi periode, lalu tekan
 * "Tampilkan laporan". Hasil ditampilkan pada halaman laporan yang sama.
 *
 * Tanpa DatabaseMigrations/DatabaseTruncation dan tanpa seeder: prasyarat dibuat
 * lewat factory dengan kode unik, jadi setiap run menambah data baru di database
 * sipandai_dusk dan data run sebelumnya tetap tersimpan.
 */
class LaporanRingkasanTest extends DuskTestCase
{
    use DataUnik;

    private const SANDI_MIA = 'GuruMia#2026';

    private string $kode;

    private User $guru;

    private User $guruLain;

    private Kelas $kelas;

    private Kelas $kelasLain;

    private Anak $anakDedek;

    private Anak $anakNina;

    private Anak $anakKelasLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kode = $this->kodeUnik();

        // Pre Condition: Guru A mengampu TK A - Melati dengan 10 anak aktif.
        $this->guru = User::factory()->create([
            'nama' => "Mia Stacia {$this->kode}",
            'nama_pengguna' => "mia{$this->kode}",
            'email' => "mia.{$this->kode}@tkceria.sch.id",
            'kata_sandi' => self::SANDI_MIA,
        ]);

        $this->kelas = Kelas::factory()->create([
            'guru_id' => $this->guru->id,
            'kelompok' => 'TK A',
            'nama_kelas' => "Melati {$this->kode}",
            'tahun_ajaran' => '2026/2027',
        ]);

        // Data dummy, bukan data anak asli.
        $this->anakDedek = Anak::factory()->create([
            'kelas_id' => $this->kelas->id,
            'nama' => "Dedek Piplup {$this->kode}",
            'nama_panggilan' => 'Dedek',
            'aktif' => true,
        ]);

        // Nina aktif tetapi belum punya observasi pada periode laporan.
        $this->anakNina = Anak::factory()->create([
            'kelas_id' => $this->kelas->id,
            'nama' => "Nina Sembilan {$this->kode}",
            'nama_panggilan' => 'Nina',
            'aktif' => true,
        ]);

        // Lengkapi 10 anak aktif di TK A - Melati (termasuk Dedek dan Nina).
        foreach ([3, 4, 5, 6, 7, 8, 10, 11] as $i) {
            Anak::factory()->create([
                'kelas_id' => $this->kelas->id,
                'nama' => "Anak {$i} {$this->kode}",
                'nama_panggilan' => "Anak{$i}",
                'aktif' => true,
            ]);
        }

        // Guru B mengampu kelas lain, dipakai untuk TC-20-10.
        $this->guruLain = User::factory()->create([
            'nama' => "Guru B {$this->kode}",
            'nama_pengguna' => "gurub{$this->kode}",
            'email' => "gurub.{$this->kode}@tkceria.sch.id",
            'kata_sandi' => self::SANDI_MIA,
        ]);

        $this->kelasLain = Kelas::factory()->create([
            'guru_id' => $this->guruLain->id,
            'kelompok' => 'TK B',
            'nama_kelas' => "Mawar {$this->kode}",
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->anakKelasLain = Anak::factory()->create([
            'kelas_id' => $this->kelasLain->id,
            'nama' => "Anak Dua {$this->kode}",
            'nama_panggilan' => 'Dua',
            'aktif' => true,
        ]);
    }

    // ---------------------------------------------------------------- Normal

    // TC-20-01 | Normal | Laporan per anak menampilkan ringkasan lengkap
    public function test_tc_20_01_laporan_per_anak_menampilkan_ringkasan_lengkap(): void
    {
        [$aspekSeni, $aspekBahasa] = $this->siapkanObservasiAnak();

        $this->browse(function (Browser $browser) use ($aspekSeni, $aspekBahasa) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            // Langkah: pilih Per anak, pilih Dedek, isi periode 1-31 Oktober 2026.
            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakDedek->id);
            $this->isiPeriode($browser, '2026-10-01', '2026-10-31');
            $this->tampilkan($browser);

            // Expected Result - Tampilan: identitas, periode, jumlah observasi,
            // sebaran respons, ringkasan per aspek, strategi, tindak lanjut, kesimpulan.
            $browser->waitForText('Ringkasan Observasi')
                ->assertSee('Laporan Per Anak', true)
                ->assertSee('Dedek')
                ->assertSee("TK A – Melati {$this->kode}")
                ->assertSee('1–31 Okt 2026')
                ->assertSeeIn('section[aria-label="Hasil laporan"]', '12')
                ->assertSee($aspekSeni->nama)
                ->assertSee($aspekBahasa->nama)
                ->assertSee('Strategi yang diterapkan')
                ->assertSee("Media visual {$this->kode}")
                ->assertSee("Kelompok kecil {$this->kode}")
                ->assertSee('Tindak lanjut dan evaluasi')
                ->assertSee('Dilanjutkan')
                ->assertDontSee('diagnosis')
                ->assertDontSee('label permanen');
        });

        $this->assertDatabaseHas('laporan', [
            'guru_id' => $this->guru->id,
            'anak_id' => $this->anakDedek->id,
            'jenis' => 'anak',
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-10-31',
        ]);
    }

    // TC-20-02 | Normal | Laporan per kelas menampilkan ringkasan kelas
    public function test_tc_20_02_laporan_per_kelas_menampilkan_ringkasan_kelas(): void
    {
        $this->siapkanObservasiKelas();

        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            // Langkah: pilih Per kelas, biarkan kelas TK A - Melati, isi periode Oktober 2026.
            $this->pilihJenis($browser, 'kelas');
            $this->isiPeriode($browser, '2026-10-01', '2026-10-31');
            $this->tampilkan($browser);

            // Expected Result - Tampilan: jumlah anak diobservasi, total observasi,
            // sebaran respons, status tindak lanjut, dan ringkasan per anak.
            $browser->waitForText('Ringkasan Observasi')
                ->assertSee('Laporan Per Kelas', true)
                ->assertSee("TK A – Melati {$this->kode}")
                ->assertSeeIn('section[aria-label="Hasil laporan"]', 'dari 10')
                ->assertSeeIn('section[aria-label="Hasil laporan"]', '20')
                ->assertSee('Belum diobservasi')
                ->assertSee('Nina')
                ->assertSee('Direncanakan')
                ->assertSee('Berjalan')
                ->assertSee('Selesai');
        });

        $this->assertDatabaseHas('laporan', [
            'guru_id' => $this->guru->id,
            'kelas_id' => $this->kelas->id,
            'jenis' => 'kelas',
            'anak_id' => null,
        ]);
    }

    // TC-20-03 | Normal | Laporan tersimpan di riwayat
    public function test_tc_20_03_laporan_tersimpan_di_riwayat(): void
    {
        $this->siapkanObservasiAnak();

        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakDedek->id);
            $this->isiPeriode($browser, '2026-10-01', '2026-10-31');
            $this->tampilkan($browser);

            $browser->waitForText('Ringkasan Observasi')
                // Langkah: kembali ke menu Laporan untuk melihat riwayat.
                ->clickLink('Laporan')
                ->waitForLocation('/guru/laporan')
                ->waitForText('Riwayat laporan')
                // Expected Result - Tampilan: laporan terakhir muncul di riwayat.
                ->assertSee('Riwayat laporan')
                ->assertSee('Per anak')
                ->assertSee('Dedek')
                ->assertSee('1–31 Okt 2026');
        });

        $laporan = Laporan::query()
            ->where('guru_id', $this->guru->id)
            ->where('jenis', 'anak')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($this->anakDedek->id, $laporan->anak_id);
        $this->assertSame('2026-10-01', $laporan->periode_mulai->toDateString());
        $this->assertSame('2026-10-31', $laporan->periode_selesai->toDateString());
        $this->assertNotNull($laporan->dibuat_pada);
    }

    // TC-20-04 | Normal | Buka laporan lama dari riwayat
    public function test_tc_20_04_buka_laporan_lama_dari_riwayat(): void
    {
        $this->siapkanObservasiKelas();

        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            $this->pilihJenis($browser, 'kelas');
            $this->isiPeriode($browser, '2026-10-01', '2026-10-31');
            $this->tampilkan($browser);

            $browser->waitForText('Ringkasan Observasi');

            $laporan = Laporan::query()
                ->where('guru_id', $this->guru->id)
                ->where('jenis', 'kelas')
                ->latest('id')
                ->firstOrFail();

            // Langkah: buka kembali laporan dari daftar riwayat.
            $browser->clickLink('Laporan')
                ->waitForLocation('/guru/laporan')
                ->click('a[href="'.route('guru.laporan.show', $laporan).'"]')
                ->waitForLocation('/guru/laporan/'.$laporan->id)
                ->waitForText('Ringkasan Observasi')
                // Expected Result - Tampilan: laporan lama tampil kembali.
                ->assertSee("TK A – Melati {$this->kode}")
                ->assertSee('1–31 Okt 2026');
        });

        $this->assertSame(1, Laporan::query()->where('guru_id', $this->guru->id)->count());
    }

    // TC-20-05 | Normal | Pilihan anak sesuai kelas
    public function test_tc_20_05_pilihan_anak_sesuai_kelas(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);

            // Langkah: buka Laporan dengan jenis per anak pada kelas TK A - Melati.
            $browser->visitRoute('guru.laporan.index', [
                'jenis' => 'anak',
                'kelas_id' => $this->kelas->id,
            ])->waitForText('Laporan Ringkasan');

            // Expected Result - Tampilan: pilihan anak hanya berisi anak di kelas itu.
            $browser->assertPresent('#anak_id option[value="'.$this->anakDedek->id.'"]')
                ->assertPresent('#anak_id option[value="'.$this->anakNina->id.'"]')
                ->assertMissing('#anak_id option[value="'.$this->anakKelasLain->id.'"]')
                ->assertDontSeeIn('#anak_id', "Anak Dua {$this->kode}");
        });
    }

    // ---------------------------------------------------------------- Pengecualian

    // TC-20-06 | Pengecualian | Periode kosong ditolak
    public function test_tc_20_06_periode_kosong_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            // Langkah: pilih anak, biarkan kedua tanggal kosong, lalu tampilkan laporan.
            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakDedek->id);
            $browser->press('Tampilkan laporan');

            // Expected Result - Tampilan: pesan validasi pada kedua tanggal.
            $browser->waitForText('Laporan belum dapat disusun')
                ->assertSee('Laporan belum dapat disusun')
                ->assertSee('Periksa 2 isian yang ditandai di bawah ini.')
                ->assertSee('Periode wajib diisi.');
        });

        $this->assertSame(0, Laporan::query()->where('guru_id', $this->guru->id)->count());
    }

    // TC-20-07 | Pengecualian | Tanggal selesai sebelum tanggal mulai ditolak
    public function test_tc_20_07_tanggal_selesai_sebelum_mulai_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakDedek->id);
            $this->isiPeriode($browser, '2026-10-31', '2026-10-01');
            $browser->press('Tampilkan laporan');

            // Expected Result - Tampilan: pesan tanggal selesai tidak boleh mendahului.
            $browser->waitForText('Tanggal selesai tidak boleh sebelum tanggal mulai.')
                ->assertSee('Laporan belum dapat disusun')
                ->assertSee('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        });

        $this->assertSame(0, Laporan::query()->where('guru_id', $this->guru->id)->count());
    }

    // TC-20-08 | Pengecualian | Per anak tanpa memilih anak ditolak
    public function test_tc_20_08_per_anak_tanpa_memilih_anak_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            // Langkah: jenis tetap Per anak, pilihan anak dibiarkan kosong.
            $this->pilihJenis($browser, 'anak');
            $this->isiPeriode($browser, '2026-10-01', '2026-10-31');
            $browser->press('Tampilkan laporan');

            // Expected Result - Tampilan: pesan agar memilih anak terlebih dahulu.
            $browser->waitForText('Pilih anak terlebih dahulu.')
                ->assertSee('Laporan belum dapat disusun')
                ->assertSee('Pilih anak terlebih dahulu.');
        });

        $this->assertSame(0, Laporan::query()->where('guru_id', $this->guru->id)->count());
    }

    // TC-20-09 | Pengecualian | Periode tanpa data menampilkan pesan kosong
    public function test_tc_20_09_periode_tanpa_data_menampilkan_pesan_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            // Langkah: pilih Nina yang belum punya observasi pada periode ini.
            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakNina->id);
            $this->isiPeriode($browser, '2026-10-01', '2026-10-31');
            $this->tampilkan($browser);

            // Expected Result - Tampilan: pesan kosong, bukan error.
            $browser->waitForText('Tidak ada observasi pada periode ini')
                ->assertSee('Tidak ada observasi pada periode ini')
                ->assertSee('Nina')
                ->assertSee('Ubah periode');
        });

        $laporan = Laporan::query()
            ->where('guru_id', $this->guru->id)
            ->where('anak_id', $this->anakNina->id)
            ->firstOrFail();

        $this->assertSame('anak', $laporan->jenis);
    }

    // TC-20-10 | Pengecualian | Anak di kelas lain ditolak
    public function test_tc_20_10_anak_di_kelas_lain_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser);
            $this->bukaLaporan($browser);

            // Langkah: guru A memaksa formulir mengirim kelas dan anak milik guru B.
            $browser->script(
                "var kelas = document.getElementById('kelas_id');"
                ."kelas.add(new Option('Kelas lain', '{$this->kelasLain->id}'));"
                ."kelas.value = '{$this->kelasLain->id}';"
                ."var anak = document.getElementById('anak_id');"
                ."anak.add(new Option('Anak lain', '{$this->anakKelasLain->id}'));"
                ."anak.value = '{$this->anakKelasLain->id}';"
            );
            $this->isiPeriode($browser, '2026-10-01', '2026-10-31');
            $browser->press('Tampilkan laporan');

            // Expected Result - Tampilan: akses ditolak (NFR-04).
            $browser->assertSee('403');
        });

        $this->assertSame(0, Laporan::query()->where('guru_id', $this->guru->id)->count());
    }

    // ---------------------------------------------------------------- Bantuan

    /**
     * Login seperti guru sungguhan: buka beranda, klik tombol "Masuk", lalu isi formulir login.
     * Sesi browser dipakai ulang antar-test, jadi keluar dulu sebelum login.
     */
    private function login(Browser $browser): Browser
    {
        return $browser->logout()
            ->visit('/')
            ->waitFor('@tombol-atas')
            ->click('@tombol-atas')
            ->waitForLocation('/login')
            ->type('login', $this->guru->nama_pengguna)
            ->type('kata_sandi', self::SANDI_MIA)
            ->press('Masuk')
            ->waitUntilMissing('input[name="kata_sandi"]');
    }

    /**
     * Buka menu Laporan di sidebar.
     */
    private function bukaLaporan(Browser $browser): Browser
    {
        return $browser->clickLink('Laporan')
            ->waitForLocation('/guru/laporan')
            ->waitForText('Laporan Ringkasan');
    }

    /**
     * Pilih jenis laporan lewat radio. Klik dijalankan lewat script agar tidak
     * terhalang elemen lain saat halaman baru selesai dirender.
     */
    private function pilihJenis(Browser $browser, string $jenis): Browser
    {
        $browser->script(
            "document.querySelector('input[name=\"jenis\"][value=\"{$jenis}\"]').click();"
        );

        return $jenis === 'kelas'
            ? $browser->waitUntilMissing('#field-anak:not(.hidden)')
            : $browser->waitFor('#field-anak:not(.hidden)');
    }

    /**
     * Isi kedua tanggal lewat script: format ketikan input date bergantung pada bahasa Chrome.
     */
    private function isiPeriode(Browser $browser, string $mulai, string $selesai): Browser
    {
        $browser->script(
            "document.getElementById('periode_mulai').value = '{$mulai}';"
            ."document.getElementById('periode_mulai').dispatchEvent(new Event('input', { bubbles: true }));"
            ."document.getElementById('periode_selesai').value = '{$selesai}';"
            ."document.getElementById('periode_selesai').dispatchEvent(new Event('input', { bubbles: true }));"
        );

        return $browser->assertInputValue('#periode_mulai', $mulai)
            ->assertInputValue('#periode_selesai', $selesai);
    }

    /**
     * Tekan tombol "Tampilkan laporan".
     */
    private function tampilkan(Browser $browser): Browser
    {
        return $browser->press('Tampilkan laporan');
    }

    /**
     * Siapkan dua aspek, dua strategi, 12 observasi Dedek, dan satu tindak lanjut.
     *
     * @return array{0: AspekPerkembangan, 1: AspekPerkembangan}
     */
    private function siapkanObservasiAnak(): array
    {
        $aspekSeni = AspekPerkembangan::factory()->create(['nama' => "Seni {$this->kode}"]);
        $aspekBahasa = AspekPerkembangan::factory()->create(['nama' => "Bahasa {$this->kode}"]);
        $strategiVisual = StrategiPembelajaran::factory()->create(['nama' => "Media visual {$this->kode}"]);
        $strategiKelompok = StrategiPembelajaran::factory()->create(['nama' => "Kelompok kecil {$this->kode}"]);

        $this->buatObservasi($this->anakDedek, $aspekSeni, $strategiVisual, '2026-10-05', KategoriRespons::TerlibatAktif, 4);
        $this->buatObservasi($this->anakDedek, $aspekSeni, $strategiVisual, '2026-10-06', KategoriRespons::TerlibatDenganPendampingan, 3);
        $this->buatObservasi($this->anakDedek, $aspekBahasa, $strategiKelompok, '2026-10-07', KategoriRespons::KurangTertarik, 4);
        $this->buatObservasi($this->anakDedek, $aspekBahasa, $strategiKelompok, '2026-10-08', KategoriRespons::BelumTerlibat, 1);

        $alternatif = AlternatifStrategi::factory()->create([
            'anak_id' => $this->anakDedek->id,
            'strategi_id' => $strategiVisual->id,
            'status' => 'dipilih',
        ]);
        $tindakLanjut = TindakLanjut::factory()->create([
            'alternatif_id' => $alternatif->id,
            'status' => 'berjalan',
            'tanggal_mulai' => '2026-10-10',
            'rencana' => 'Gunakan kartu gambar saat bercerita',
        ]);
        EvaluasiTindakLanjut::factory()->create([
            'tindak_lanjut_id' => $tindakLanjut->id,
            'tanggal' => '2026-10-20',
            'kesimpulan' => 'dilanjutkan',
            'catatan' => 'Respons membaik.',
        ]);

        return [$aspekSeni, $aspekBahasa];
    }

    /**
     * Lengkapi 8 anak lain dengan satu observasi, sehingga total kelas 20 observasi
     * dan Nina tetap belum diobservasi.
     */
    private function siapkanObservasiKelas(): void
    {
        $this->siapkanObservasiAnak();

        $aspek = AspekPerkembangan::factory()->create(['nama' => "Motorik {$this->kode}"]);
        $strategi = StrategiPembelajaran::factory()->create(['nama' => "Demonstrasi {$this->kode}"]);

        $anakLain = Anak::query()
            ->where('kelas_id', $this->kelas->id)
            ->whereNotIn('id', [$this->anakDedek->id, $this->anakNina->id])
            ->get();

        foreach ($anakLain as $index => $anak) {
            $this->buatObservasi($anak, $aspek, $strategi, '2026-10-1'.$index, KategoriRespons::TerlibatAktif, 1);
        }

        // Dua tindak lanjut tambahan agar ringkasan status kelas muncul.
        $alternatif2 = AlternatifStrategi::factory()->create(['anak_id' => $anakLain[0]->id, 'status' => 'dipilih']);
        TindakLanjut::factory()->create(['alternatif_id' => $alternatif2->id, 'status' => 'direncanakan', 'tanggal_mulai' => '2026-10-11']);
        $alternatif3 = AlternatifStrategi::factory()->create(['anak_id' => $anakLain[1]->id, 'status' => 'dipilih']);
        TindakLanjut::factory()->create(['alternatif_id' => $alternatif3->id, 'status' => 'selesai', 'tanggal_mulai' => '2026-10-12']);
    }

    private function buatObservasi(Anak $anak, AspekPerkembangan $aspek, StrategiPembelajaran $strategi, string $tanggal, KategoriRespons $kategori, int $jumlah): void
    {
        Observasi::factory()->count($jumlah)->create([
            'anak_id' => $anak->id,
            'guru_id' => $this->guru->id,
            'aspek_id' => $aspek->id,
            'strategi_id' => $strategi->id,
            'tanggal' => $tanggal,
            'kategori_respons' => $kategori,
        ]);
    }
}
