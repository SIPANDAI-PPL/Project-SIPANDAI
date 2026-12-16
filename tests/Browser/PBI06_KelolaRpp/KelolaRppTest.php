<?php

namespace Tests\Browser\PBI06_KelolaRpp;

use App\Models\Kelas;
use App\Models\Rpp;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUnik;
use Tests\DuskTestCase;

/**
 * PBI-06 Kelola Rancangan Pelaksanaan Pembelajaran (RPP) (FR-19, NFR-04).
 *
 * Skenario pengujian 1–5 pada issue PBI-06. Test case lain (403, lihat/unduh, pilihan kelas)
 * diuji di tests/Feature/Guru/KelolaRppTest.php.
 *
 * Tanpa DatabaseMigrations/RefreshDatabase dan tanpa seeder: Guru A dan Kelompok B1 dibuat
 * lewat factory dengan kode unik, jadi setiap run menambah data baru di database
 * sipandai_dusk dan data run sebelumnya tetap tersimpan.
 *
 * File RPP benar-benar disimpan di storage/app/private/rpp karena aplikasi yang diuji
 * berjalan sebagai server terpisah (Storage::fake tidak berlaku di Dusk).
 */
class KelolaRppTest extends DuskTestCase
{
    use DataUnik;

    private const SANDI_GURU = 'GuruSipandai#2026';

    /** Guru A: mengampu Kelompok B1. */
    private User $guruA;

    private Kelas $kelasB1;

    /** Tema R1, diberi kode unik agar mudah dicari di daftar. */
    private string $temaR1;

    protected function setUp(): void
    {
        parent::setUp();

        $kode = $this->kodeUnik();

        // Pre Condition: Guru A mengampu Kelompok B1.
        $this->guruA = User::factory()->create([
            'nama' => "Guru A {$kode}",
            'nama_pengguna' => "gurua{$kode}",
            'email' => "gurua{$kode}@tkceria.sch.id",
            'kata_sandi' => self::SANDI_GURU,
        ]);

        $this->kelasB1 = Kelas::factory()->create([
            'guru_id' => $this->guruA->id,
            'nama_kelas' => "Kelompok B1 {$kode}",
            'kelompok' => 'TK B',
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->temaR1 = "Tanaman di Sekitarku {$kode}";
    }

    // ---------------------------------------------------------------- Normal

    // Skenario 1 | Normal | Guru A mengunggah RPP valid (PDF) untuk B1
    public function test_tc_06_01_guru_mengunggah_rpp_valid(): void
    {
        $kode = $this->kodeUnik();
        $pdf = $this->buatPdf("RPPM_Oktober_KelB1_{$kode}.pdf");

        $this->browse(function (Browser $browser) use ($kode, $pdf) {
            // Langkah: buka menu RPP, tekan Unggah RPP.
            $this->bukaFormUnggah($browser)
                // Langkah: pilih file PDF, nama file tampil di bawah area unggah.
                ->attach('berkas', $pdf)
                ->waitForTextIn('@nama-berkas', "RPPM_Oktober_KelB1_{$kode}.pdf");

            // Langkah: pilih kelas, jenis, periode, isi tema, lalu Simpan RPP.
            $this->isiFormulir($browser, [
                'kelas_id' => (string) $this->kelasB1->id,
                'jenis' => 'RPPM',
                'tanggal_mulai' => '2026-10-01',
                'tanggal_selesai' => '2026-10-31',
                'judul' => $this->temaR1,
            ]);

            $browser->click('@tombol-simpan')
                // Expected Result - Tampilan: kembali ke daftar, pesan berhasil, RPP muncul di daftar.
                ->waitForLocation('/guru/rpp')
                // Notifikasi muncul dengan animasi, jadi tunggu sampai teksnya terlihat.
                ->waitForTextIn('@pesan-status', 'RPP berhasil disimpan.')
                ->assertSeeIn('@tabel-rpp', $this->temaR1)
                ->assertSeeIn('@tabel-rpp', 'RPPM')
                ->assertSeeIn('@tabel-rpp', "Kelompok B1 {$kode} · 2026/2027")
                ->assertSeeIn('@tabel-rpp', '01/10/2026 – 31/10/2026')
                ->assertSeeIn('@tabel-rpp', "RPPM_Oktober_KelB1_{$kode}.pdf");
        });

        // Expected Result - Database: tersimpan dan terhubung ke Guru A dan Kelompok B1.
        $rpp = Rpp::query()->where('judul', $this->temaR1)->firstOrFail();
        $this->assertSame($this->guruA->id, $rpp->guru_id);
        $this->assertSame($this->kelasB1->id, $rpp->kelas_id);
        $this->assertSame('RPPM', $rpp->jenis);
        $this->assertSame('2026-10-01', $rpp->tanggal_mulai->toDateString());
        $this->assertSame('2026-10-31', $rpp->tanggal_selesai->toDateString());
        $this->assertSame("RPPM_Oktober_KelB1_{$kode}.pdf", $rpp->nama_file);
        $this->assertSame('pdf', $rpp->tipe_file);
        $this->assertGreaterThan(0, $rpp->ukuran_file);

        // Expected Result - Penyimpanan: file ada di server.
        $this->assertTrue(Storage::disk('local')->exists($rpp->path_file));
    }

    // ---------------------------------------------------------------- Negatif

    // Skenario 2 | Negatif | Tema atau jenis tidak diisi
    public function test_tc_06_02_tema_atau_jenis_kosong_ditolak(): void
    {
        $pdf = $this->buatPdf('RPP_tanpa_tema.pdf');

        $this->browse(function (Browser $browser) use ($pdf) {
            $this->bukaFormUnggah($browser)->attach('berkas', $pdf);

            // Langkah: tema dan jenis dibiarkan kosong, kolom lain diisi.
            $this->isiFormulir($browser, [
                'kelas_id' => (string) $this->kelasB1->id,
                'jenis' => '',
                'tanggal_mulai' => '2026-10-01',
                'tanggal_selesai' => '2026-10-31',
                'judul' => '',
            ]);

            $browser->click('@tombol-simpan')
                // Expected Result - Tampilan: tetap di formulir dengan pesan kolom wajib.
                ->waitFor('@galat-judul')
                ->assertPathIs('/guru/rpp/unggah')
                ->assertSeeIn('@galat-judul', 'Tema wajib diisi.')
                ->assertSeeIn('@galat-jenis', 'Jenis wajib dipilih.');
        });

        // Expected Result - Database: tidak ada RPP tersimpan untuk Kelompok B1.
        $this->assertDatabaseMissing('rpp', ['kelas_id' => $this->kelasB1->id]);
    }

    // Skenario 3 | Negatif | Tanggal selesai lebih awal dari tanggal mulai
    public function test_tc_06_03_tanggal_selesai_lebih_awal_ditolak(): void
    {
        $pdf = $this->buatPdf('RPP_tanggal_terbalik.pdf');

        $this->browse(function (Browser $browser) use ($pdf) {
            $this->bukaFormUnggah($browser)->attach('berkas', $pdf);

            // Langkah: tanggal selesai (01/10/2026) lebih awal dari tanggal mulai (31/10/2026).
            $this->isiFormulir($browser, [
                'kelas_id' => (string) $this->kelasB1->id,
                'jenis' => 'RPPM',
                'tanggal_mulai' => '2026-10-31',
                'tanggal_selesai' => '2026-10-01',
                'judul' => $this->temaR1,
            ]);

            $browser->click('@tombol-simpan')
                // Expected Result - Tampilan: tetap di formulir dengan pesan kesalahan tanggal.
                ->waitFor('@galat-tanggal_selesai')
                ->assertPathIs('/guru/rpp/unggah')
                ->assertSeeIn('@galat-tanggal_selesai', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        });

        // Expected Result - Database: tidak ada RPP tersimpan.
        $this->assertDatabaseMissing('rpp', ['judul' => $this->temaR1]);
    }

    // ---------------------------------------------------------------- Ubah & Hapus

    // Skenario 4 | Normal | Guru A mengubah tema dan mengganti file R1
    public function test_tc_06_04_guru_mengubah_tema_dan_mengganti_file(): void
    {
        $kode = $this->kodeUnik();
        $r1 = $this->buatR1();
        $pathLama = $r1->path_file;
        $diubahLama = $r1->diubah_pada;

        $temaBaru = "Hewan di Sekitarku {$kode}";
        $pdfBaru = $this->buatPdf("RPPM_Revisi_KelB1_{$kode}.pdf");

        $this->browse(function (Browser $browser) use ($r1, $temaBaru, $pdfBaru, $kode) {
            // Langkah: dari daftar, tekan Ubah pada R1.
            $this->bukaDaftarRpp($browser)
                ->assertSeeIn('@baris-rpp-'.$r1->id, $this->temaR1)
                ->click('@baris-rpp-'.$r1->id.' a[href$="/ubah"]')
                ->waitForLocation('/guru/rpp/'.$r1->id.'/ubah')
                // Formulir terisi data R1 dan nama file saat ini.
                ->assertInputValue('judul', $this->temaR1)
                ->assertSeeIn('@nama-berkas', $r1->nama_file)
                // Langkah: ganti tema dan file, lalu Simpan RPP.
                ->type('judul', $temaBaru)
                ->attach('berkas', $pdfBaru)
                ->waitForTextIn('@nama-berkas', "RPPM_Revisi_KelB1_{$kode}.pdf")
                ->click('@tombol-simpan')
                // Expected Result - Tampilan: pesan berhasil, daftar menampilkan tema dan file baru.
                ->waitForLocation('/guru/rpp')
                // Notifikasi muncul dengan animasi, jadi tunggu sampai teksnya terlihat.
                ->waitForTextIn('@pesan-status', 'RPP berhasil diubah.')
                ->assertSeeIn('@baris-rpp-'.$r1->id, $temaBaru)
                ->assertSeeIn('@baris-rpp-'.$r1->id, "RPPM_Revisi_KelB1_{$kode}.pdf")
                ->assertDontSeeIn('@tabel-rpp', $this->temaR1);
        });

        // Expected Result - Database: data diperbarui dan waktu ubah berubah.
        $r1->refresh();
        $this->assertSame($temaBaru, $r1->judul);
        $this->assertSame("RPPM_Revisi_KelB1_{$kode}.pdf", $r1->nama_file);
        $this->assertTrue($r1->diubah_pada->greaterThan($diubahLama));

        // Expected Result - Penyimpanan: file lama terhapus, file baru tersimpan.
        $this->assertFalse(Storage::disk('local')->exists($pathLama));
        $this->assertTrue(Storage::disk('local')->exists($r1->path_file));
    }

    // Skenario 5 | Normal | Guru A menghapus R1
    public function test_tc_06_05_guru_menghapus_rpp(): void
    {
        $r1 = $this->buatR1();
        $path = $r1->path_file;

        $this->browse(function (Browser $browser) use ($r1) {
            // Langkah: dari daftar, tekan Hapus pada R1, lalu konfirmasi di dialog.
            $this->bukaDaftarRpp($browser)
                ->click('@hapus-rpp-'.$r1->id)
                ->waitFor('#dialog-hapus-rpp[open]')
                ->assertSeeIn('@dialog-hapus-rpp', $this->temaR1)
                ->click('@konfirmasi-hapus-rpp')
                // Expected Result - Tampilan: pesan berhasil dan R1 hilang dari daftar.
                ->waitForLocation('/guru/rpp')
                // Notifikasi muncul dengan animasi, jadi tunggu sampai teksnya terlihat.
                ->waitForTextIn('@pesan-status', 'RPP berhasil dihapus.')
                ->assertMissing('@baris-rpp-'.$r1->id);
        });

        // Expected Result - Database dan penyimpanan: RPP dan file terhapus.
        $this->assertDatabaseMissing('rpp', ['id' => $r1->id]);
        $this->assertFalse(Storage::disk('local')->exists($path));
    }

    // ---------------------------------------------------------------- Bantuan

    /**
     * R1: Kelompok B1, Tanaman di Sekitarku, RPPM, 01/10/2026–31/10/2026, milik Guru A.
     * Waktu ubah dimundurkan sehari agar perubahan waktu ubah dapat diperiksa.
     */
    private function buatR1(): Rpp
    {
        $kode = $this->kodeUnik();
        $nama = "RPPM_Oktober_KelB1_{$kode}.pdf";
        $path = "rpp/dusk-{$kode}-r1.pdf";

        Storage::disk('local')->put($path, $this->isiPdf());

        $rpp = Rpp::factory()->create([
            'guru_id' => $this->guruA->id,
            'kelas_id' => $this->kelasB1->id,
            'judul' => $this->temaR1,
            'jenis' => 'RPPM',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-31',
            'nama_file' => $nama,
            'path_file' => $path,
            'tipe_file' => 'pdf',
            'ukuran_file' => strlen($this->isiPdf()),
        ]);

        // Query builder DB dipakai agar Eloquent tidak mengisi ulang diubah_pada.
        DB::table('rpp')->where('id', $rpp->id)->update(['diubah_pada' => Carbon::now()->subDay()]);

        return $rpp->refresh();
    }

    /**
     * Isi formulir. Input tanggal (type="date") diisi lewat script karena cara mengetik
     * tanggal di Chrome bergantung pada bahasa browser.
     *
     * @param  array<string, string>  $data
     */
    private function isiFormulir(Browser $browser, array $data): void
    {
        $browser->select('kelas_id', $data['kelas_id'])
            ->select('jenis', $data['jenis'])
            ->script([
                "document.getElementById('tanggal_mulai').value = '{$data['tanggal_mulai']}';",
                "document.getElementById('tanggal_selesai').value = '{$data['tanggal_selesai']}';",
            ]);

        $browser->type('judul', $data['judul']);
    }

    /**
     * Login seperti pengguna sungguhan (beranda → Masuk → formulir login), lalu buka menu RPP
     * dari sidebar. Sesi browser dipakai ulang antar-test, jadi keluar dulu sebelum login.
     */
    private function bukaDaftarRpp(Browser $browser): Browser
    {
        return $browser->logout()
            ->visit('/')
            ->waitFor('@tombol-atas')
            ->click('@tombol-atas')
            ->waitForLocation('/login')
            ->type('login', $this->guruA->nama_pengguna)
            ->type('kata_sandi', self::SANDI_GURU)
            ->press('Masuk')
            ->waitUntilMissing('input[name="kata_sandi"]')
            ->click('#sidebar a[href$="/guru/rpp"]')
            ->waitForLocation('/guru/rpp')
            ->assertSee('RPP & Capaian Pembelajaran')
            ->waitFor('@tabel-rpp');
    }

    private function bukaFormUnggah(Browser $browser): Browser
    {
        return $this->bukaDaftarRpp($browser)
            ->click('@tombol-unggah')
            ->waitForLocation('/guru/rpp/unggah')
            ->waitFor('@form-rpp');
    }

    /**
     * File PDF dummy untuk diunggah lewat browser. Disimpan di folder testing
     * agar tidak tercampur file aplikasi.
     */
    private function buatPdf(string $nama): string
    {
        $folder = storage_path('framework/testing/dusk-rpp');

        if (! is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        $path = $folder.'/'.$nama;
        file_put_contents($path, $this->isiPdf());

        return $path;
    }

    /** PDF minimal yang dikenali sebagai application/pdf. */
    private function isiPdf(): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\n"
            ."trailer << /Root 1 0 R >>\n%%EOF\n";
    }
}
