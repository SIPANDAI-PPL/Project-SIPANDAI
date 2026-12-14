<?php

namespace Tests\Browser\PBI21_EksporLaporankePDFdanExcel;

use App\Enums\KategoriRespons;
use App\Models\Aktivitas;
use App\Models\Anak;
use App\Models\AspekPerkembangan;
use App\Models\Kelas;
use App\Models\StrategiPembelajaran;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-21 Ekspor Laporan ke PDF dan Excel (FR-18, NFR-04, NFR-06).
 *
 * Alur penuh lewat antarmuka, seperti guru sungguhan:
 * login -> mencatat observasi (PBI-07) -> menampilkan laporan ringkasan (PBI-20)
 * -> mengunduh PDF atau Excel (PBI-21).
 *
 * Memakai data yang sama dengan web (DatabaseSeeder): akun miastacia dan ayurizki,
 * kelas TK A - Melati dan TK B - Cendrawasih, anak di kelas Melati, serta data master
 * (aktivitas "Menyusun balok", aspek "Bahasa", strategi "Media Visual").
 * Test tidak membuat data lewat factory. Observasi diisi lewat formulir.
 *
 * Sebelum menjalankan, database sipandai_dusk harus sudah di-seed:
 * php artisan migrate:fresh --seed --env=dusk.local
 *
 * Nama anak dibuat Faker oleh AnakSeeder, jadi test membaca nama anak dari database,
 * tidak menuliskannya langsung.
 *
 * Berkas unduhan tersimpan di container Selenium, jadi isi berkas tidak dibuka di sini.
 * Unduhan diperiksa lewat respons yang diterima browser untuk tautan tombol unduh:
 * status, jenis berkas (Content-Type), dan nama berkas (Content-Disposition).
 */
class EksporLaporankePDFdanExcelTest extends DuskTestCase
{
    /** Kata sandi bawaan UserFactory untuk akun hasil seeder. */
    private const SANDI = 'password';

    private User $guru;

    private User $guruLain;

    private Kelas $kelas;

    /** Anak pertama kelas Melati: dicatat observasinya. */
    private Anak $anakUtama;

    /** Anak kelas Melati yang belum punya observasi pada bulan laporan. */
    private Anak $anakKosong;

    private Aktivitas $aktivitas;

    private AspekPerkembangan $aspek;

    private StrategiPembelajaran $strategi;

    /** Bulan lalu dipakai sebagai periode laporan (tanggal observasi tidak boleh di masa depan). */
    private Carbon $bulan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bulan = now()->subMonthNoOverflow()->startOfMonth();

        $guru = User::where('nama_pengguna', 'miastacia')->first();

        if ($guru === null) {
            $this->fail('Data seeder belum ada di sipandai_dusk. Jalankan: php artisan migrate:fresh --seed --env=dusk.local');
        }

        // Pre Condition (data web): Mia mengampu TK A - Melati, Ayu mengampu TK B - Cendrawasih.
        $this->guru = $guru;
        $this->guruLain = User::where('nama_pengguna', 'ayurizki')->firstOrFail();

        $this->kelas = Kelas::where('guru_id', $this->guru->id)
            ->where('nama_kelas', 'Melati')
            ->firstOrFail();

        $anakMelati = Anak::where('kelas_id', $this->kelas->id)
            ->where('aktif', true)
            ->orderBy('id')
            ->get();

        $this->anakUtama = $anakMelati->first() ?? $this->fail('Kelas Melati belum punya anak aktif.');

        // Anak lain di Melati yang belum punya observasi pada bulan laporan.
        $this->anakKosong = $anakMelati->skip(1)->first(function (Anak $anak) {
            return ! $anak->observasi()
                ->whereBetween('tanggal', [$this->bulan->toDateString(), $this->bulan->copy()->endOfMonth()->toDateString()])
                ->exists();
        }) ?? $this->fail('Tidak ada anak Melati tanpa observasi pada bulan laporan.');

        $this->aktivitas = Aktivitas::where('nama', 'Menyusun balok')->firstOrFail();
        $this->aspek = AspekPerkembangan::where('nama', 'Bahasa')->firstOrFail();
        $this->strategi = StrategiPembelajaran::where('nama', 'Media Visual')->firstOrFail();
    }

    // ---------------------------------------------------------------- Positif

    // TC-21-01 | Positif | Guru mengunduh laporan satu anak dalam format PDF
    public function test_tc_21_01_guru_mengunduh_laporan_anak_pdf(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Login sebagai Mia.
            $this->login($browser, $this->guru);

            // 2. Catat dua observasi anak pertama Melati lewat formulir.
            $this->catatObservasi($browser, $this->anakUtama, $this->tanggal(5), KategoriRespons::TerlibatAktif);
            $this->catatObservasi($browser, $this->anakUtama, $this->tanggal(12), KategoriRespons::KurangTertarik);

            // 3. Buka Laporan, pilih Per Anak, anak pertama Melati, periode bulan lalu, lalu tampilkan.
            $this->bukaLaporan($browser);
            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakUtama->id);
            $this->isiPeriode($browser);
            $this->tampilkan($browser);

            $browser->waitFor('@unduh-pdf')
                ->assertSee('Ringkasan Observasi')
                ->assertAttributeContains('@unduh-pdf', 'href', '/unduh/pdf');

            // 4. Expected Result: respons unduhan PDF dengan nama berkas yang benar.
            $unduhan = $this->cekUnduhan($browser, 'unduh-pdf');
            $this->assertSame(200, $unduhan['status']);
            $this->assertStringContainsString('application/pdf', $unduhan['jenis']);
            $this->assertStringContainsString('attachment', $unduhan['berkas']);
            $this->assertStringContainsString(
                "laporan_anak_{$this->slug($this->anakUtama->nama)}_{$this->bulan->format('Y-m')}.pdf",
                $unduhan['berkas']
            );

            // 5. Klik Unduh PDF: halaman tetap, tidak ada pesan gagal ekspor.
            $browser->click('@unduh-pdf')
                ->pause(1500)
                ->assertMissing('@pesan-gagal-ekspor');
        });
    }

    // TC-21-02 | Positif | Guru mengunduh laporan satu kelas dalam format Excel
    public function test_tc_21_02_guru_mengunduh_laporan_kelas_excel(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Login sebagai Mia.
            $this->login($browser, $this->guru);

            // 2. Catat observasi anak pertama Melati lewat formulir.
            $this->catatObservasi($browser, $this->anakUtama, $this->tanggal(5), KategoriRespons::TerlibatAktif);
            $this->catatObservasi($browser, $this->anakUtama, $this->tanggal(12), KategoriRespons::TerlibatDenganPendampingan);

            // 3. Buka Laporan, pilih Per Kelas, periode bulan lalu, lalu tampilkan.
            $this->bukaLaporan($browser);
            $this->pilihJenis($browser, 'kelas');
            $this->isiPeriode($browser);
            $this->tampilkan($browser);

            // Ringkasan hanya memuat kelas Melati.
            $browser->waitFor('@unduh-excel')
                ->assertSee('Ringkasan Observasi — TK A – Melati')
                ->assertSee($this->anakUtama->nama_panggilan ?: $this->anakUtama->nama)
                ->assertDontSee('Cendrawasih');

            // 4. Expected Result: respons unduhan Excel dengan nama berkas yang benar.
            $unduhan = $this->cekUnduhan($browser, 'unduh-excel');
            $this->assertSame(200, $unduhan['status']);
            $this->assertStringContainsString('spreadsheetml', $unduhan['jenis']);
            $this->assertStringContainsString('attachment', $unduhan['berkas']);
            $this->assertStringContainsString(
                "laporan_kelas_TK-A-Melati_{$this->bulan->format('Y-m')}.xlsx",
                $unduhan['berkas']
            );

            // 5. Klik Unduh Excel: tidak ada pesan gagal ekspor.
            $browser->click('@unduh-excel')
                ->pause(1500)
                ->assertMissing('@pesan-gagal-ekspor');
        });
    }

    // ---------------------------------------------------------------- Negatif

    // TC-21-03 | Negatif | Tombol unduh nonaktif saat periode tanpa data
    public function test_tc_21_03_tombol_unduh_nonaktif_saat_periode_tanpa_data(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Login sebagai Mia.
            $this->login($browser, $this->guru);

            // 2. Catat observasi anak pertama saja. Anak kosong tidak dicatat.
            $this->catatObservasi($browser, $this->anakUtama, $this->tanggal(5), KategoriRespons::TerlibatAktif);

            // 3. Tampilkan laporan anak kosong pada periode bulan lalu.
            $this->bukaLaporan($browser);
            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakKosong->id);
            $this->isiPeriode($browser);
            $this->tampilkan($browser);

            // 4. Expected Result: pesan data kosong, kedua tombol unduh nonaktif tanpa tautan.
            $browser->waitForText('Tidak ada observasi pada periode ini')
                ->assertAttribute('@unduh-pdf', 'aria-disabled', 'true')
                ->assertAttribute('@unduh-excel', 'aria-disabled', 'true');

            $this->assertNull($browser->attribute('@unduh-pdf', 'href'));
            $this->assertNull($browser->attribute('@unduh-excel', 'href'));
        });
    }

    // TC-21-04 | Negatif | Guru kelas lain tidak bisa mengunduh laporan milik guru lain
    public function test_tc_21_04_guru_kelas_lain_tidak_bisa_mengunduh_laporan_guru_lain(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Mia login, mencatat observasi, lalu menampilkan laporan anak pertama Melati.
            $this->login($browser, $this->guru);
            $this->catatObservasi($browser, $this->anakUtama, $this->tanggal(5), KategoriRespons::TerlibatAktif);

            $this->bukaLaporan($browser);
            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakUtama->id);
            $this->isiPeriode($browser);
            $this->tampilkan($browser);

            // 2. Catat alamat unduh PDF milik Mia.
            $alamatUnduh = $browser->waitFor('@unduh-pdf')->attribute('@unduh-pdf', 'href');

            // 3. Ayu (kelas lain) login, lalu membuka alamat itu secara langsung.
            $this->login($browser, $this->guruLain);
            $browser->visit($alamatUnduh)
                ->assertSee('403')
                ->assertDontSee('Ringkasan Observasi');

            // 4. Expected Result: respons untuk Ayu adalah 403, bukan berkas.
            $unduhan = $this->ambilRespons($browser, $alamatUnduh);
            $this->assertSame(403, $unduhan['status']);
            $this->assertStringNotContainsString('attachment', $unduhan['berkas']);
        });
    }

    // TC-21-05 | Negatif | Tamu tidak bisa mengunduh laporan
    public function test_tc_21_05_tamu_tidak_bisa_mengunduh_laporan(): void
    {
        $this->browse(function (Browser $browser) {
            // 1. Mia login, mencatat observasi, lalu menampilkan laporan anak pertama Melati.
            $this->login($browser, $this->guru);
            $this->catatObservasi($browser, $this->anakUtama, $this->tanggal(5), KategoriRespons::TerlibatAktif);

            $this->bukaLaporan($browser);
            $this->pilihJenis($browser, 'anak');
            $browser->select('#anak_id', (string) $this->anakUtama->id);
            $this->isiPeriode($browser);
            $this->tampilkan($browser);

            // 2. Catat alamat unduh PDF, lalu keluar.
            $alamatUnduh = $browser->waitFor('@unduh-pdf')->attribute('@unduh-pdf', 'href');
            $browser->logout();

            // 3. Expected Result: tamu yang membuka alamat unduh diarahkan ke halaman login.
            $browser->visit($alamatUnduh)
                ->waitForLocation('/login')
                ->assertPathIs('/login');
        });
    }

    // ---------------------------------------------------------------- Bantuan

    /**
     * Login seperti guru sungguhan: buka beranda, klik tombol "Masuk", lalu isi formulir login.
     * Sesi browser dipakai ulang antar-test, jadi keluar dulu sebelum login.
     */
    private function login(Browser $browser, User $guru): Browser
    {
        return $browser->logout()
            ->visit('/')
            ->waitFor('@tombol-atas')
            ->click('@tombol-atas')
            ->waitForLocation('/login')
            ->type('login', $guru->nama_pengguna)
            ->type('kata_sandi', self::SANDI)
            ->press('Masuk')
            ->waitUntilMissing('input[name="kata_sandi"]');
    }

    /**
     * Catat satu observasi lewat menu Observasi > Tambah Observasi (alur PBI-07).
     */
    private function catatObservasi(Browser $browser, Anak $anak, string $tanggal, KategoriRespons $respons): Browser
    {
        $browser->waitFor('#sidebar a[href$="/guru/observasi"]')
            ->click('#sidebar a[href$="/guru/observasi"]')
            ->waitForLocation('/guru/observasi')
            ->waitForText('Data Observasi Perkembangan')
            ->click('a.obs-hero-btn')
            ->waitForLocation('/guru/observasi/tambah')
            ->waitForText('Formulir Observasi Perkembangan');

        $browser->select('kelas_id', (string) $this->kelas->id)
            ->select('anak_id', (string) $anak->id);

        // Format ketikan input date bergantung pada bahasa Chrome, jadi isi lewat script.
        $browser->script(
            "const el = document.getElementById('tanggal');"
            ."el.value = '{$tanggal}';"
            ."el.dispatchEvent(new Event('input', {bubbles: true}));"
            ."el.dispatchEvent(new Event('change', {bubbles: true}));"
        );

        $browser->assertInputValue('tanggal', $tanggal)
            ->select('aktivitas_id', (string) $this->aktivitas->id)
            ->select('aspek_id', (string) $this->aspek->id)
            ->select('strategi_id', (string) $this->strategi->id)
            ->click('label.obs-resp:has(input[value="'.$respons->value.'"])')
            ->clear('catatan_pendukung')
            ->type('catatan_pendukung', 'Anak mengikuti kegiatan bercerita.')
            ->press('Simpan Observasi')
            ->waitForLocation('/guru/observasi')
            ->waitForTextIn('[data-notifikasi-popup]', 'Observasi berhasil disimpan');

        return $browser;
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
     * Pilih jenis laporan lewat radio (sama seperti test PBI-20).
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
     * Isi periode laporan dengan satu bulan penuh (bulan lalu) lewat script.
     */
    private function isiPeriode(Browser $browser): Browser
    {
        $mulai = $this->bulan->toDateString();
        $selesai = $this->bulan->copy()->endOfMonth()->toDateString();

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
     * Tanggal ke-n pada bulan laporan, format Y-m-d.
     */
    private function tanggal(int $hari): string
    {
        return $this->bulan->copy()->day($hari)->toDateString();
    }

    /**
     * Bagian nama pada nama berkas: sama dengan aturan NamaBerkasLaporan.
     */
    private function slug(string $teks): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($teks)), '-');
    }

    /**
     * Ambil respons tautan tombol unduh lewat browser yang sama (sesi login ikut terkirim).
     *
     * @return array{status: int, jenis: string, berkas: string}
     */
    private function cekUnduhan(Browser $browser, string $dusk): array
    {
        return $this->ambilRespons($browser, (string) $browser->attribute('@'.$dusk, 'href'));
    }

    /**
     * Minta browser mengambil sebuah alamat, lalu kembalikan status dan header-nya.
     * Berkas tidak disimpan ke disk, hanya respons yang dibaca.
     *
     * @return array{status: int, jenis: string, berkas: string}
     */
    private function ambilRespons(Browser $browser, string $alamat): array
    {
        $browser->driver->manage()->timeouts()->setScriptTimeout(20);

        $hasil = $browser->driver->executeAsyncScript(<<<'JS'
            const alamat = arguments[0];
            const selesai = arguments[arguments.length - 1];
            fetch(alamat, { credentials: 'same-origin', redirect: 'manual' })
                .then(r => selesai({
                    status: r.status,
                    jenis: r.headers.get('content-type') || '',
                    berkas: r.headers.get('content-disposition') || '',
                }))
                .catch(e => selesai({ status: 0, jenis: '', berkas: String(e) }));
        JS, [$alamat]);

        return [
            'status' => (int) ($hasil['status'] ?? 0),
            'jenis' => (string) ($hasil['jenis'] ?? ''),
            'berkas' => (string) ($hasil['berkas'] ?? ''),
        ];
    }
}