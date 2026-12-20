<?php

namespace Tests\Browser\PBI18_EvaluasiTindakLanjut;

use App\Enums\KategoriRespons;
use App\Models\AlternatifStrategi;
use App\Models\Anak;
use App\Models\EvaluasiTindakLanjut;
use App\Models\Kelas;
use App\Models\StrategiPembelajaran;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUnik;
use Tests\DuskTestCase;

/**
 * PBI-18 Evaluasi Tindak Lanjut (browser).
 *
 * Tiga test case utama PBI-18 dijalankan lewat Chrome (Dusk) agar setiap langkah dapat
 * ditonton lewat noVNC (http://localhost:7900):
 * - TC-18-01 menambah evaluasi tindak lanjut valid
 * - TC-18-02 mengubah evaluasi tindak lanjut
 * - TC-18-03 validasi wajib kosong
 *
 * Tanpa DatabaseMigrations: data dibuat lewat factory dengan kode unik, jadi setiap run menambah
 * data baru di database sipandai_dusk. Tanggal mengikuti hari ini (server aplikasi tidak memakai
 * Carbon::setTestNow), dengan tindak lanjut dimulai 4 hari lalu.
 */
class EvaluasiTindakLanjutTest extends DuskTestCase
{
    use DataUnik;

    private const SANDI = 'GuruMia#2026';

    private const TUNGGU = 10;

    /** Jeda (milidetik) antarlangkah agar proses mudah ditonton lewat noVNC. */
    private const JEDA = 1000;

    private User $mia;

    private Kelas $kelas;

    private Anak $anak;

    private TindakLanjut $tindakLanjut;

    private Carbon $mulai;

    protected function setUp(): void
    {
        parent::setUp();

        $kode = $this->kodeUnik();
        $this->mulai = now()->subDays(4)->startOfDay();

        // Data dummy: satu guru, satu kelas, satu anak, satu tindak lanjut berjalan sejak 4 hari lalu.
        $this->mia = $this->buatGuru("Mia Stacia {$kode}", "mia{$kode}");
        $this->kelas = Kelas::factory()->create([
            'guru_id' => $this->mia->id,
            'kelompok' => 'TK A',
            'nama_kelas' => "Melati {$kode}",
        ]);
        $this->anak = Anak::factory()->create([
            'kelas_id' => $this->kelas->id,
            'nama' => "Dedek {$kode}",
            'aktif' => true,
        ]);
        $this->tindakLanjut = $this->buatTindakLanjut($this->anak);
    }

    // TC-18-01 | Normal | Menambah evaluasi tindak lanjut valid
    public function test_tc_18_01_menambahkan_evaluasi_tindak_lanjut_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, $this->mia);
            $this->bukaDaftar($browser)
                ->click('@evaluasi-'.$this->tindakLanjut->id)
                ->waitForText('Catat Evaluasi Tindak Lanjut')
                ->pause(self::JEDA)
                ->assertInputValue('@isi-tanggal', now()->toDateString())
                ->click('@status-berhasil')
                ->type('@isi-catatan', 'Anak mulai aktif mengikuti kegiatan kelompok.')
                ->pause(self::JEDA)
                ->click('@tombol-simpan')
                ->waitForTextIn('@pesan-status', 'Evaluasi tindak lanjut berhasil disimpan.', self::TUNGGU)
                ->assertSeeIn('@status-tindak-lanjut', 'Sudah Dievaluasi')
                ->assertSeeIn('@riwayat-evaluasi', 'Berhasil')
                ->assertSeeIn('@riwayat-evaluasi', 'Anak mulai aktif mengikuti kegiatan kelompok.')
                ->assertSeeIn('@riwayat-evaluasi', $this->mia->nama)
                ->pause(self::JEDA);
        });

        $evaluasi = $this->tindakLanjut->evaluasi()->firstOrFail();
        $this->assertSame(now()->toDateString(), $evaluasi->tanggal_evaluasi->toDateString());
        $this->assertSame('berhasil', $evaluasi->status_efektivitas);
        $this->assertSame('Anak mulai aktif mengikuti kegiatan kelompok.', $evaluasi->catatan_evaluasi);
        $this->assertSame($this->mia->id, $evaluasi->guru_id);
        $this->assertSame('Sudah Dievaluasi', $this->tindakLanjut->fresh()->status);
        $this->assertDatabaseHas('riwayat_perubahan', [
            'tindak_lanjut_id' => $this->tindakLanjut->id,
            'aksi' => 'evaluasi',
        ]);
    }

    // TC-18-02 | Normal | Mengubah evaluasi tindak lanjut
    public function test_tc_18_02_mengubah_evaluasi_tindak_lanjut(): void
    {
        $tindakLanjutKedua = $this->buatTindakLanjut($this->anak, [
            'tanggal_mulai' => $this->mulai->toDateString(),
            'status' => TindakLanjut::STATUS_SUDAH_DIEVALUASI,
        ]);
        $evaluasi = EvaluasiTindakLanjut::factory()->create([
            'tindak_lanjut_id' => $tindakLanjutKedua->id,
            'guru_id' => $this->mia->id,
            'tanggal_evaluasi' => $this->mulai->copy()->addDay()->toDateString(),
            'status_efektivitas' => 'tidak_efektif',
            'catatan_evaluasi' => 'Catatan awal evaluasi.',
            'rekomendasi_lanjutan' => null,
        ]);

        $this->browse(function (Browser $browser) use ($tindakLanjutKedua, $evaluasi) {
            $this->login($browser, $this->mia);
            $this->bukaDetail($browser, $tindakLanjutKedua)
                ->pause(self::JEDA)
                ->click('@ubah-evaluasi-'.$evaluasi->id)
                ->waitForText('Ubah Evaluasi Tindak Lanjut')
                ->assertRadioSelected('status_efektivitas', 'tidak_efektif')
                ->click('@status-perlu-penyesuaian')
                ->clear('@isi-catatan')
                ->type('@isi-catatan', 'Kegiatan perlu disesuaikan dengan kebutuhan anak.')
                ->pause(self::JEDA)
                ->click('@tombol-simpan')
                ->waitForTextIn('@pesan-status', 'Evaluasi tindak lanjut berhasil diperbarui.', self::TUNGGU)
                ->assertSeeIn('@status-tindak-lanjut', 'Sudah Dievaluasi')
                ->assertSeeIn('@riwayat-evaluasi', 'Perlu Penyesuaian')
                ->assertSeeIn('@riwayat-evaluasi', 'Kegiatan perlu disesuaikan dengan kebutuhan anak.')
                ->pause(self::JEDA);
        });

        $evaluasi->refresh();
        $this->assertSame('perlu_penyesuaian', $evaluasi->status_efektivitas);
        $this->assertSame('diubah', $evaluasi->kesimpulan);
        $this->assertSame('Kegiatan perlu disesuaikan dengan kebutuhan anak.', $evaluasi->catatan_evaluasi);
        $this->assertSame(1, $tindakLanjutKedua->evaluasi()->count());
    }

    // TC-18-03 | Exception | Validasi wajib kosong saat menambah evaluasi
    public function test_tc_18_03_validasi_wajib_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $this->login($browser, $this->mia);
            $this->bukaFormulirCatat($browser)
                ->type('@isi-catatan', '   ')
                ->pause(self::JEDA)
                ->click('@tombol-simpan')
                ->waitForTextIn('@galat-status', 'Status efektivitas wajib dipilih.', self::TUNGGU)
                ->assertSeeIn('@galat-catatan', 'Catatan evaluasi wajib diisi.')
                ->assertPathIs($this->urlDetail('/catat'))
                ->pause(self::JEDA);
        });

        $this->assertSame(0, $this->tindakLanjut->evaluasi()->count());
        $this->assertSame('berjalan', $this->tindakLanjut->fresh()->status);
    }

    // ---------------------------------------------------------------- Bantuan

    /**
     * Login seperti pengguna sungguhan: buka beranda, klik tombol "Masuk", lalu isi formulir login.
     * Sesi browser dipakai ulang antar-test, jadi keluar dulu sebelum login.
     */
    private function login(Browser $browser, User $pengguna): Browser
    {
        return $browser->logout()
            ->visit('/')
            ->waitFor('@tombol-atas')
            ->click('@tombol-atas')
            ->waitForLocation('/login')
            ->type('login', $pengguna->nama_pengguna)
            ->type('kata_sandi', self::SANDI)
            ->pause(self::JEDA)
            ->press('Masuk')
            ->waitUntilMissing('input[name="kata_sandi"]')
            ->pause(self::JEDA);
    }

    /**
     * Buka daftar evaluasi lewat menu sidebar.
     */
    private function bukaDaftar(Browser $browser): Browser
    {
        return $browser->clickLink('Evaluasi Tindak Lanjut')
            ->waitForLocation('/guru/tindak-lanjut/evaluasi')
            ->waitForText('Tindak lanjut berjalan')
            ->pause(self::JEDA);
    }

    /**
     * Buka detail tindak lanjut dari daftar (klik nama anak pada barisnya).
     */
    private function bukaDetail(Browser $browser, ?TindakLanjut $tindakLanjut = null): Browser
    {
        $tindakLanjut ??= $this->tindakLanjut;

        $this->bukaDaftar($browser)
            ->within('@baris-evaluasi-'.$tindakLanjut->id, function (Browser $baris) {
                $baris->clickLink($this->anak->nama);
            });

        return $browser->waitForLocation('/guru/tindak-lanjut/evaluasi/'.$tindakLanjut->id)
            ->waitForText('Ringkasan tindak lanjut')
            ->pause(self::JEDA);
    }

    private function bukaFormulirCatat(Browser $browser): Browser
    {
        return $this->bukaDetail($browser)
            ->click('@tombol-catat-evaluasi')
            ->waitForLocation($this->urlDetail('/catat'))
            ->waitForText('Catat Evaluasi Tindak Lanjut');
    }

    private function urlDetail(string $akhiran = ''): string
    {
        return '/guru/tindak-lanjut/evaluasi/'.$this->tindakLanjut->id.$akhiran;
    }

    private function buatGuru(string $nama, string $namaPengguna): User
    {
        return User::factory()->create([
            'nama' => $nama,
            'nama_pengguna' => $namaPengguna,
            'email' => "{$namaPengguna}@tkceria.sch.id",
            'kata_sandi' => self::SANDI,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatTindakLanjut(Anak $anak, array $atribut = []): TindakLanjut
    {
        $alternatif = AlternatifStrategi::factory()->create([
            'anak_id' => $anak->id,
            'strategi_id' => StrategiPembelajaran::factory()->create([
                'nama' => 'Media Visual '.$this->kodeUnik().'-'.uniqid(),
            ])->id,
            'aturan_id' => null,
            'status' => 'dipilih',
        ]);

        return TindakLanjut::factory()->create(array_merge([
            'alternatif_id' => $alternatif->id,
            'tanggal_mulai' => $this->mulai->toDateString(),
            'status' => 'berjalan',
            'kategori_respons_awal' => KategoriRespons::KurangTertarik,
        ], $atribut));
    }
}
