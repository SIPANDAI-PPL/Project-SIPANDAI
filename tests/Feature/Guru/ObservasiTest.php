<?php

namespace Tests\Feature\Guru;

use App\Enums\KategoriRespons;
use App\Models\Aktivitas;
use App\Models\Anak;
use App\Models\AspekPerkembangan;
use App\Models\Kelas;
use App\Models\Observasi;
use App\Models\ObservasiDraf;
use App\Models\StrategiPembelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Fitur: PBI-07 Formulir Pencatatan Observasi per Anak
// Fitur: PBI-09 Penyimpanan Draf Observasi Otomatis
class ObservasiTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $guruLain;

    private Kelas $kelasGuru;

    private Kelas $kelasGuruLain;

    private Anak $anak1;

    private Anak $anak2;

    private Anak $anakKelasLain;

    private Anak $anakNonaktif;

    private Aktivitas $aktivitas;

    private AspekPerkembangan $aspek;

    private StrategiPembelajaran $strategi;

    protected function setUp(): void
    {
        parent::setUp();

        // Menggunakan tanggal tetap agar pengujian konsisten.
        Carbon::setTestNow('2026-11-14 09:00:00');

        // Membuat akun guru.
        $this->guru = User::factory()->create([
            'nama' => 'Mia Stacia',
            'nama_pengguna' => 'miastacia',
        ]);

        $this->guruLain = User::factory()->create([
            'nama' => 'Ayu Rizki',
            'nama_pengguna' => 'ayurizki',
        ]);

        // Kelas yang menjadi tanggung jawab guru.
        $this->kelasGuru = Kelas::factory()->create([
            'guru_id' => $this->guru->id,
            'nama_kelas' => 'Melati',
            'kelompok' => 'TK A',
        ]);

        // Kelas milik guru lain.
        $this->kelasGuruLain = Kelas::factory()->create([
            'guru_id' => $this->guruLain->id,
            'nama_kelas' => 'Cendrawasih',
            'kelompok' => 'TK B',
        ]);

        // Data master observasi.
        $this->aktivitas = Aktivitas::factory()->create([
            'nama' => 'Menyusun balok',
            'aktif' => true,
        ]);

        $this->aspek = AspekPerkembangan::factory()->create([
            'nama' => 'Kognitif',
        ]);

        $this->strategi = StrategiPembelajaran::factory()->create([
            'nama' => 'Media visual',
            'aktif' => true,
        ]);

        // Anak pada kelas guru.
        $this->anak1 = Anak::factory()->create([
            'kelas_id' => $this->kelasGuru->id,
            'nama' => 'Dedek Tirta',
            'nama_panggilan' => 'Tirta',
            'aktif' => true,
        ]);

        $this->anak2 = Anak::factory()->create([
            'kelas_id' => $this->kelasGuru->id,
            'nama' => 'Waluyo Putra',
            'nama_panggilan' => 'Waluyo',
            'aktif' => true,
        ]);

        // Anak pada kelas guru lain.
        $this->anakKelasLain = Anak::factory()->create([
            'kelas_id' => $this->kelasGuruLain->id,
            'nama' => 'Cagak Putra',
            'nama_panggilan' => 'Cagak',
            'aktif' => true,
        ]);

        // Anak nonaktif tidak boleh muncul pada formulir baru.
        $this->anakNonaktif = Anak::factory()->create([
            'kelas_id' => $this->kelasGuru->id,
            'nama' => 'Sadina Putri',
            'nama_panggilan' => 'Sadina',
            'aktif' => false,
        ]);
    }

    protected function tearDown(): void
    {
        // Mengembalikan waktu ke kondisi semula.
        Carbon::setTestNow();

        parent::tearDown();
    }

    /* =====================================================================
     * PBI-07 Formulir Pencatatan Observasi per Anak
     * ===================================================================== */

    /**
     * TC-07-01
     * Menampilkan daftar anak sesuai kelas yang menjadi tanggung jawab guru.
     */
    public function test_tc_07_01_menampilkan_daftar_anak_sesuai_kelas_guru(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Pilih Kelas')
            ->assertSee('Melati')
            ->assertSee('Dedek Tirta')
            ->assertSee('Waluyo Putra')
            ->assertDontSee('Cendrawasih')
            ->assertDontSee('Cagak Putra')
            ->assertDontSee('Sadina Putri');
    }

    /**
     * TC-07-02
     * Memilih anak yang akan diobservasi.
     */
    public function test_tc_07_02_memilih_anak_yang_akan_diobservasi(): void
    {
        $respons = $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Pilih Anak')
            ->assertSee('name="anak_id"', false)
            ->assertSee('Dedek Tirta');

        // Memastikan pilihan anak disesuaikan dengan kelas yang dipilih.
        $respons->assertSee(
            'String(a.kelas_id) === kelas.value',
            false
        );
    }

    /**
     * TC-07-03
     * Menampilkan formulir pencatatan observasi.
     */
    public function test_tc_07_03_menampilkan_formulir_observasi(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Formulir Observasi Perkembangan')
            ->assertSee('name="tanggal"', false)
            ->assertSee('name="aktivitas_id"', false)
            ->assertSee('name="strategi_id"', false)
            ->assertSee('name="aspek_id"', false)
            ->assertSee('name="kategori_respons"', false)
            ->assertSee('name="catatan_pendukung"', false);
    }

    /**
     * TC-07-04
     * Memilih aktivitas pembelajaran.
     */
    public function test_tc_07_04_memilih_aktivitas_pembelajaran(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Aktivitas Observasi')
            ->assertSee('Menyusun balok');
    }

    /**
     * TC-07-05
     * Memilih strategi pembelajaran.
     */
    public function test_tc_07_05_memilih_strategi_pembelajaran(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Strategi Pembelajaran')
            ->assertSee('Media visual');
    }

    /**
     * TC-07-06
     * Memilih kategori respons.
     */
    public function test_tc_07_06_menampilkan_pilihan_kategori_respons(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Terlibat aktif')
            ->assertSee('Terlibat dengan pendampingan')
            ->assertSee('Kurang tertarik')
            ->assertSee('Belum terlibat');

        // Memastikan seluruh kategori enum tersedia pada formulir.
        $this->assertCount(4, KategoriRespons::cases());
    }

    /**
     * TC-07-07
     * Menyimpan observasi dengan data lengkap.
     */
    public function test_tc_07_07_menyimpan_observasi_dengan_data_lengkap(): void
    {
        $data = $this->dataObservasi();

        $this->actingAs($this->guru)
            ->post(route('guru.observasi.store'), $data)
            ->assertRedirect(route('guru.observasi.index'))
            ->assertSessionHas(
                'notifikasi.judul',
                'Observasi berhasil disimpan'
            );

        $this->assertDatabaseHas('observasi', [
            'guru_id' => $this->guru->id,
            'anak_id' => $this->anak1->id,
            'tanggal' => '2026-11-14',
            'aktivitas_id' => $this->aktivitas->id,
            'aspek_id' => $this->aspek->id,
            'strategi_id' => $this->strategi->id,
            'kategori_respons' => KategoriRespons::TerlibatAktif->value,
            'catatan_pendukung' => 'Anak mengikuti kegiatan dengan baik.',
        ]);
    }

    /**
     * TC-07-08
     * Menyimpan observasi tanpa catatan tambahan.
     */
    public function test_tc_07_08_menyimpan_observasi_tanpa_catatan_tambahan(): void
    {
        $data = $this->dataObservasi();

        // Catatan pendukung tidak diisi karena bersifat opsional.
        unset($data['catatan_pendukung']);

        $this->actingAs($this->guru)
            ->post(route('guru.observasi.store'), $data)
            ->assertRedirect(route('guru.observasi.index'))
            ->assertSessionHas(
                'notifikasi.judul',
                'Observasi berhasil disimpan'
            );

        $this->assertDatabaseHas('observasi', [
            'guru_id' => $this->guru->id,
            'anak_id' => $this->anak1->id,
            'catatan_pendukung' => null,
        ]);
    }

    /**
     * TC-07-09
     * Menolak penyimpanan apabila kolom wajib kosong.
     */
    public function test_tc_07_09_menolak_observasi_dengan_kolom_wajib_kosong(): void
    {
        $data = $this->dataObservasi([
            'kategori_respons' => '',
        ]);

        $this->actingAs($this->guru)
            ->from(route('guru.observasi.create'))
            ->post(route('guru.observasi.store'), $data)
            ->assertRedirect(route('guru.observasi.create'))
            ->assertSessionHasErrors('kategori_respons');

        $this->assertDatabaseCount('observasi', 0);
    }

    /**
     * TC-07-10
     * Memastikan data observasi terhubung dengan anak yang dipilih.
     */
    public function test_tc_07_10_observasi_terhubung_dengan_anak_yang_dipilih(): void
    {
        $tanggal = '2026-10-20';

        $data = $this->dataObservasi([
            'anak_id' => $this->anak2->id,
            'tanggal' => $tanggal,
            'kategori_respons' => KategoriRespons::KurangTertarik->value,
            'catatan_pendukung' => 'Anak membutuhkan pendampingan.',
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.observasi.store'), $data)
            ->assertRedirect(route('guru.observasi.index'));

        $this->assertDatabaseHas('observasi', [
            'guru_id' => $this->guru->id,
            'anak_id' => $this->anak2->id,
            'tanggal' => $tanggal,
            'kategori_respons' => KategoriRespons::KurangTertarik->value,
            'catatan_pendukung' => 'Anak membutuhkan pendampingan.',
        ]);

        // Memastikan observasi tidak terhubung ke anak yang berbeda.
        $this->assertDatabaseMissing('observasi', [
            'anak_id' => $this->anak1->id,
            'tanggal' => $tanggal,
        ]);
    }

    /**
     * TC-07-11
     * Menampilkan observasi yang sudah disimpan pada riwayat anak.
     */
    public function test_tc_07_11_menampilkan_observasi_pada_riwayat_anak(): void
    {
        $this->actingAs($this->guru)
            ->post(
                route('guru.observasi.store'),
                $this->dataObservasi([
                    'catatan_pendukung' => 'Catatan observasi PBI-07.',
                ])
            )
            ->assertRedirect(route('guru.observasi.index'));

        // Membuka kembali halaman riwayat anak.
        $this->actingAs($this->guru)
            ->get(route('guru.riwayat-observasi', $this->anak1->id))
            ->assertOk()
            ->assertSee($this->anak1->nama_panggilan)
            ->assertSee('Catatan observasi PBI-07.')
            ->assertSee('Menyusun balok')
            ->assertSee('Terlibat aktif');
    }

    /**
     * TC-07-12
     * Menangani kegagalan penyimpanan observasi.
     */
    public function test_tc_07_12_menampilkan_notifikasi_ketika_penyimpanan_gagal(): void
    {
        // Mensimulasikan kegagalan saat query INSERT observasi dijalankan.
        DB::connection()->beforeExecuting(
            function (string $query): void {
                if (
                    preg_match(
                        '/insert\s+into\s+[\`"\\[]?observasi[\`"\\]]?/i',
                        $query
                    )
                ) {
                    throw new \RuntimeException(
                        'Simulasi kegagalan penyimpanan observasi.'
                    );
                }
            }
        );

        $this->actingAs($this->guru)
            ->post(
                route('guru.observasi.store'),
                $this->dataObservasi()
            )
            ->assertRedirect(route('guru.observasi.index'))
            ->assertSessionHas('gagal');

        // Memastikan pesan kegagalan ditampilkan pada halaman observasi.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.index'))
            ->assertOk()
            ->assertSee('Data observasi gagal disimpan');

        $this->assertDatabaseCount('observasi', 0);
    }

    /**
     * TC-07-13
     * Menolak pencatatan observasi pada kelas milik guru lain.
     */
    public function test_tc_07_13_menolak_pencatatan_anak_di_kelas_guru_lain(): void
    {
        $data = $this->dataObservasi([
            'kelas_id' => $this->kelasGuruLain->id,
            'anak_id' => $this->anakKelasLain->id,
        ]);

        $this->actingAs($this->guru)
            ->from(route('guru.observasi.create'))
            ->post(route('guru.observasi.store'), $data)
            ->assertRedirect(route('guru.observasi.create'))
            ->assertSessionHasErrors('kelas_id');

        $this->assertDatabaseCount('observasi', 0);
    }

    /**
     * TC-07-14
     * Menolak anak dari kelas guru lain meskipun kelas yang dikirim
     * adalah kelas milik guru yang sedang login.
     */
    public function test_tc_07_14_menolak_anak_dari_kelas_guru_lain(): void
    {
        $data = $this->dataObservasi([
            'kelas_id' => $this->kelasGuru->id,
            'anak_id' => $this->anakKelasLain->id,
        ]);

        $this->actingAs($this->guru)
            ->from(route('guru.observasi.create'))
            ->post(route('guru.observasi.store'), $data)
            ->assertRedirect(route('guru.observasi.create'))
            ->assertSessionHasErrors('anak_id');

        $this->assertDatabaseCount('observasi', 0);
    }

    /* =====================================================================
     * PBI-09 Penyimpanan Draf Observasi Otomatis
     * ===================================================================== */

    /**
     * TC-09-00
     * Login guru (prasyarat): guru yang sudah login diarahkan ke dashboard guru.
     */
    public function test_tc_09_00_guru_login_diarahkan_ke_dashboard(): void
    {
        $this->actingAs($this->guru)
            ->get(route('dashboard'))
            ->assertRedirect(route($this->guru->ruteDashboard()));

        $this->assertAuthenticatedAs($this->guru);
    }

    /**
     * TC-09-01
     * Membuka formulir observasi (belum ada draf).
     */
    public function test_tc_09_01_membuka_formulir_observasi(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Formulir Observasi Perkembangan')
            ->assertSee('Belum ada perubahan')
            ->assertSee('Formulir baru')
            ->assertDontSee('Melanjutkan draf terakhir')
            ->assertViewHas('draf', fn ($draf) => $draf === null);
    }

    /**
     * TC-09-02
     * Mengubah isian formulir: formulir memantau setiap perubahan isian
     * dan memiliki alamat penyimpanan draf.
     */
    public function test_tc_09_02_formulir_mendeteksi_perubahan_isian(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('data-url-draf="'.route('guru.observasi.draf.simpan').'"', false)
            ->assertSee("form.addEventListener('input', tandaiBerubah)", false)
            ->assertSee("form.addEventListener('change', tandaiBerubah)", false);
    }

    /**
     * TC-09-03
     * Menyimpan draf otomatis setelah guru berhenti mengisi beberapa saat.
     */
    public function test_tc_09_03_menyimpan_draf_otomatis(): void
    {
        // Penyimpanan otomatis berjalan ±2 detik setelah guru berhenti mengisi.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertSee('const JEDA_MS = 2000', false);

        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertOk()
            ->assertJson(['status' => 'tersimpan']);

        $draf = ObservasiDraf::where('guru_id', $this->guru->id)->first();

        $this->assertNotNull($draf);
        $this->assertSame($this->kelasGuru->id, $draf->nilai('kelas_id'));
        $this->assertSame($this->anak1->id, $draf->nilai('anak_id'));
        $this->assertSame($this->aktivitas->id, $draf->nilai('aktivitas_id'));
        $this->assertSame('Dedek menyusun balok menjadi menara.', $draf->nilai('catatan_pendukung'));
    }

    /**
     * TC-09-04
     * Menampilkan status penyimpanan "Menyimpan..." lalu "Draf tersimpan".
     */
    public function test_tc_09_04_menampilkan_status_penyimpanan(): void
    {
        // Teks status tersedia di formulir.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Menyimpan...')
            ->assertSee('Draf tersimpan');

        // Server mengembalikan jam simpan untuk ditampilkan pada indikator.
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertOk()
            ->assertJsonPath('status', 'tersimpan')
            ->assertJsonPath('waktu', '09.00');

        // Setelah dibuka ulang, indikator langsung menampilkan "Draf tersimpan".
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('data-status="tersimpan"', false)
            ->assertSee('09.00');
    }

    /**
     * TC-09-05
     * Menyimpan draf dengan data belum lengkap.
     */
    public function test_tc_09_05_menyimpan_draf_dengan_data_belum_lengkap(): void
    {
        // Hanya kelas dan anak yang diisi; kolom wajib lain masih kosong.
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), [
                'kelas_id' => $this->kelasGuru->id,
                'anak_id' => $this->anak1->id,
                'tanggal' => '2026-11-14',
            ])
            ->assertOk()
            ->assertJson(['status' => 'tersimpan']);

        $draf = ObservasiDraf::where('guru_id', $this->guru->id)->firstOrFail();

        $this->assertSame($this->anak1->id, $draf->nilai('anak_id'));
        $this->assertNull($draf->nilai('aktivitas_id'));
        $this->assertNull($draf->nilai('strategi_id'));
        $this->assertNull($draf->nilai('kategori_respons'));

        // Data belum lengkap tidak masuk ke tabel observasi.
        $this->assertDatabaseCount('observasi', 0);
    }

    /**
     * TC-09-06
     * Membuka kembali formulir: data draf ditampilkan kembali.
     */
    public function test_tc_09_06_membuka_kembali_formulir_menampilkan_draf(): void
    {
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertOk();

        // Guru meninggalkan halaman lalu membuka formulir lagi.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Melanjutkan draf terakhir')
            ->assertSee('hari ini pukul 09.00')
            ->assertSee('Dedek menyusun balok menjadi menara.')
            ->assertSee('const anakAwal = "'.$this->anak1->id.'"', false)
            ->assertSee('data-jenis="draf"', false)
            ->assertViewHas('draf', fn ($draf) => $draf instanceof ObservasiDraf
                && $draf->nilai('anak_id') === $this->anak1->id
                && $draf->nilai('aktivitas_id') === $this->aktivitas->id);
    }

    /**
     * TC-09-07
     * Melanjutkan pengisian draf yang telah dibuka kembali.
     */
    public function test_tc_09_07_melanjutkan_pengisian_draf(): void
    {
        // Draf awal belum lengkap.
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertOk();

        // Guru melengkapi strategi dan respons anak.
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf([
                'strategi_id' => $this->strategi->id,
                'kategori_respons' => KategoriRespons::TerlibatAktif->value,
            ]))
            ->assertOk()
            ->assertJson(['status' => 'tersimpan']);

        $draf = ObservasiDraf::where('guru_id', $this->guru->id)->firstOrFail();

        $this->assertSame($this->strategi->id, $draf->nilai('strategi_id'));
        $this->assertSame(KategoriRespons::TerlibatAktif->value, $draf->nilai('kategori_respons'));
        $this->assertSame($this->anak1->id, $draf->nilai('anak_id'));
    }

    /**
     * TC-09-08
     * Memperbarui draf yang sama tanpa membuat draf duplikat.
     */
    public function test_tc_09_08_memperbarui_draf_yang_sama(): void
    {
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf([
                'catatan_pendukung' => 'Perubahan pertama.',
            ]))
            ->assertOk();

        $idDraf = ObservasiDraf::where('guru_id', $this->guru->id)->value('id');

        // Beberapa perubahan berikutnya pada draf yang sama.
        foreach (['Perubahan kedua.', 'Perubahan ketiga.'] as $catatan) {
            Carbon::setTestNow(now()->addMinute());

            $this->actingAs($this->guru)
                ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf([
                    'catatan_pendukung' => $catatan,
                ]))
                ->assertOk();
        }

        $this->assertDatabaseCount('observasi_draf', 1);

        $draf = ObservasiDraf::firstOrFail();

        $this->assertSame($idDraf, $draf->id);
        $this->assertSame('Perubahan ketiga.', $draf->nilai('catatan_pendukung'));
        $this->assertSame('09.02', $draf->diubah_pada->format('H.i'));
    }

    /**
     * TC-09-09
     * Memuat ulang halaman setelah draf tersimpan.
     */
    public function test_tc_09_09_memuat_ulang_halaman_draf_tetap_tersedia(): void
    {
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertOk();

        // Refresh halaman dua kali.
        foreach (range(1, 2) as $_) {
            $this->actingAs($this->guru)
                ->get(route('guru.observasi.create'))
                ->assertOk()
                ->assertSee('Melanjutkan draf terakhir')
                ->assertSee('Dedek menyusun balok menjadi menara.');
        }

        // Membuka halaman tidak membuat atau menghapus draf.
        $this->assertDatabaseCount('observasi_draf', 1);
    }

    /**
     * TC-09-10
     * Menyimpan observasi secara final melalui tombol "Simpan Observasi".
     */
    public function test_tc_09_10_menyimpan_observasi_secara_final(): void
    {
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertOk();

        $this->actingAs($this->guru)
            ->post(route('guru.observasi.store'), $this->dataObservasi())
            ->assertRedirect(route('guru.observasi.index'))
            ->assertSessionHas('notifikasi.judul', 'Observasi berhasil disimpan');

        $this->assertDatabaseHas('observasi', [
            'guru_id' => $this->guru->id,
            'anak_id' => $this->anak1->id,
            'strategi_id' => $this->strategi->id,
        ]);

        // Draf dihapus setelah observasi menjadi final.
        $this->assertDatabaseMissing('observasi_draf', [
            'guru_id' => $this->guru->id,
        ]);

        // Formulir berikutnya kembali kosong.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Formulir baru')
            ->assertDontSee('Melanjutkan draf terakhir');
    }

    /**
     * TC-09-11
     * Memastikan draf bukan data final.
     */
    public function test_tc_09_11_draf_bukan_data_final(): void
    {
        // Walaupun isian draf sudah lengkap, belum ditekan "Simpan Observasi".
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataObservasi())
            ->assertOk();

        $this->assertDatabaseCount('observasi_draf', 1);
        $this->assertDatabaseCount('observasi', 0);

        // Draf tidak tampil dan tidak terhitung pada Data Observasi.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.index'))
            ->assertOk()
            ->assertViewHas('total', 0)
            ->assertViewHas('anakUnik', 0)
            ->assertDontSee('Dedek Tirta');
    }

    /**
     * TC-09-12
     * Menangani kegagalan penyimpanan draf.
     */
    public function test_tc_09_12_menangani_kegagalan_penyimpanan_draf(): void
    {
        // Formulir memiliki teks status & notifikasi gagal.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertSee('Draf gagal disimpan');

        // a. Isian tidak valid (catatan melebihi 2000 karakter).
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf([
                'catatan_pendukung' => str_repeat('a', 2001),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('catatan_pendukung');

        $this->assertDatabaseCount('observasi_draf', 0);

        // b. Database gagal menyimpan draf.
        DB::connection()->beforeExecuting(
            function (string $query): void {
                if (
                    preg_match(
                        '/(insert\s+into|update)\s+[\`"\\[]?observasi_draf[\`"\\]]?/i',
                        $query
                    )
                ) {
                    throw new \RuntimeException(
                        'Simulasi kegagalan penyimpanan draf.'
                    );
                }
            }
        );

        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertStatus(500);

        $this->assertDatabaseCount('observasi_draf', 0);
    }

    /**
     * TC-09-13
     * Membatasi akses draf: guru hanya dapat mengakses draf miliknya sendiri.
     */
    public function test_tc_09_13_membatasi_akses_draf(): void
    {
        // Guru lain sudah memiliki draf.
        $this->actingAs($this->guruLain)
            ->putJson(route('guru.observasi.draf.simpan'), [
                'kelas_id' => $this->kelasGuruLain->id,
                'anak_id' => $this->anakKelasLain->id,
                'tanggal' => '2026-11-14',
                'catatan_pendukung' => 'Catatan rahasia guru lain.',
            ])
            ->assertOk();

        $drafGuruLain = ObservasiDraf::where('guru_id', $this->guruLain->id)->firstOrFail();

        // a. Guru tidak melihat draf guru lain pada formulirnya.
        $this->actingAs($this->guru)
            ->get(route('guru.observasi.create'))
            ->assertOk()
            ->assertDontSee('Catatan rahasia guru lain.')
            ->assertDontSee('Melanjutkan draf terakhir')
            ->assertViewHas('draf', fn ($draf) => $draf === null);

        // b. Mengirim guru_id milik guru lain tidak mengubah draf guru lain.
        $this->actingAs($this->guru)
            ->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf([
                'guru_id' => $this->guruLain->id,
            ]))
            ->assertOk();

        $this->assertSame(
            'Catatan rahasia guru lain.',
            $drafGuruLain->fresh()->nilai('catatan_pendukung')
        );

        $this->assertDatabaseHas('observasi_draf', ['guru_id' => $this->guru->id]);

        // c. "Mulai formulir baru" hanya menghapus draf milik sendiri.
        $this->actingAs($this->guru)
            ->delete(route('guru.observasi.draf.hapus'))
            ->assertRedirect(route('guru.observasi.create'));

        $this->assertDatabaseMissing('observasi_draf', ['guru_id' => $this->guru->id]);
        $this->assertDatabaseHas('observasi_draf', ['guru_id' => $this->guruLain->id]);

        // d. Pengguna yang belum login ditolak.
        $this->app['auth']->forgetGuards();

        $this->putJson(route('guru.observasi.draf.simpan'), $this->dataDraf())
            ->assertUnauthorized();
    }

    /* =====================================================================
     * Helper
     * ===================================================================== */

    /**
     * Menyiapkan data valid untuk pengujian penyimpanan observasi.
     */
    private function dataObservasi(array $tambahan = []): array
    {
        $data = [
            'kelas_id' => $this->kelasGuru->id,
            'anak_id' => $this->anak1->id,
            'tanggal' => '2026-11-14',
            'aktivitas_id' => $this->aktivitas->id,
            'aspek_id' => $this->aspek->id,
            'strategi_id' => $this->strategi->id,
            'kategori_respons' => KategoriRespons::TerlibatAktif->value,
            'catatan_pendukung' => 'Anak mengikuti kegiatan dengan baik.',
        ];

        return array_merge($data, $tambahan);
    }

    /**
     * Menyiapkan data draf yang belum lengkap (strategi & respons belum diisi).
     */
    private function dataDraf(array $tambahan = []): array
    {
        $data = [
            'kelas_id' => $this->kelasGuru->id,
            'anak_id' => $this->anak1->id,
            'tanggal' => '2026-11-14',
            'aktivitas_id' => $this->aktivitas->id,
            'aspek_id' => $this->aspek->id,
            'strategi_id' => null,
            'kategori_respons' => null,
            'catatan_pendukung' => 'Dedek menyusun balok menjadi menara.',
        ];

        return array_merge($data, $tambahan);
    }
}