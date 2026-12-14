<?php

namespace Tests\Browser\PBI13_ProfilPerkembangan;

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
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUnik;
use Tests\DuskTestCase;

/**
 * PBI-13 Profil Perkembangan Anak (FR-10, NFR-04).
 *
 * Browser: TC-13-01 sampai TC-13-04. Guru membuka profil dari halaman Data Anak
 * (tombol "Profil Perkembangan") atau langsung lewat URL /anak/{id}.
 *
 * Tanpa DatabaseMigrations: prasyarat dibuat lewat factory dengan kode unik,
 * jadi data run sebelumnya di database sipandai_dusk tetap tersimpan.
 */
class ProfilPerkembanganTest extends DuskTestCase
{
    use DataUnik;

    private string $kode;

    private User $guru;

    private User $guruLain;

    private Anak $dedek;

    private Anak $anakBaru;

    private StrategiPembelajaran $media;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kode = $this->kodeUnik();

        $this->guru = User::factory()->create([
            'nama' => "Mia Stacia {$this->kode}",
            'nama_pengguna' => "mia{$this->kode}",
            'email' => "mia.{$this->kode}@tkceria.sch.id",
        ]);
        $this->guruLain = User::factory()->create([
            'nama' => "Ayu Rizki {$this->kode}",
            'nama_pengguna' => "ayu{$this->kode}",
            'email' => "ayu.{$this->kode}@tkceria.sch.id",
        ]);

        $kelas = Kelas::factory()->create([
            'guru_id' => $this->guru->id,
            'kelompok' => 'TK A',
            'nama_kelas' => "Melati {$this->kode}",
        ]);
        Kelas::factory()->create([
            'guru_id' => $this->guruLain->id,
            'kelompok' => 'TK B',
            'nama_kelas' => "Mawar {$this->kode}",
        ]);

        $this->dedek = Anak::factory()->create([
            'kelas_id' => $kelas->id,
            'nama' => "Dedek Pratama {$this->kode}",
            'nama_panggilan' => 'Dedek',
            'tanggal_lahir' => Carbon::today()->subYears(5)->subMonths(2)->toDateString(),
        ]);
        $this->anakBaru = Anak::factory()->create([
            'kelas_id' => $kelas->id,
            'nama' => "Rara Anindya {$this->kode}",
            'nama_panggilan' => 'Rara',
            'tanggal_lahir' => Carbon::today()->subYears(4)->subMonths(1)->toDateString(),
        ]);

        $kognitif = AspekPerkembangan::factory()->create(['nama' => "Kognitif {$this->kode}"]);
        $bahasa = AspekPerkembangan::factory()->create(['nama' => "Bahasa {$this->kode}"]);
        $balok = Aktivitas::factory()->create(['nama' => "Menyusun balok {$this->kode}"]);
        $bercerita = Aktivitas::factory()->create(['nama' => "Bercerita {$this->kode}"]);
        $this->media = StrategiPembelajaran::factory()->create(['nama' => "Media visual {$this->kode}"]);
        $bermainPeran = StrategiPembelajaran::factory()->create(['nama' => "Bermain peran {$this->kode}"]);

        $hariIni = Carbon::today();
        $baris = [
            [$hariIni->copy()->subDays(1), $kognitif, $balok, $this->media, KategoriRespons::KurangTertarik],
            [$hariIni->copy()->subDays(3), $bahasa, $bercerita, $bermainPeran, KategoriRespons::TerlibatAktif],
            [$hariIni->copy()->subDays(8), $bahasa, $bercerita, $this->media, KategoriRespons::TerlibatAktif],
            [$hariIni->copy()->subDays(15), $kognitif, $balok, $this->media, KategoriRespons::KurangTertarik],
        ];

        foreach ($baris as [$tanggal, $aspek, $aktivitas, $strategi, $respons]) {
            Observasi::factory()->create([
                'anak_id' => $this->dedek->id,
                'aspek_id' => $aspek->id,
                'aktivitas_id' => $aktivitas->id,
                'strategi_id' => $strategi->id,
                'tanggal' => $tanggal->toDateString(),
                'kategori_respons' => $respons,
            ]);
        }
    }

    private function bukaProfil(Browser $browser, Anak $anak): Browser
    {
        return $browser->loginAs($this->guru)
            ->visitRoute('guru.anak.show', $anak)
            ->click('@tombol-profil-perkembangan')
            ->waitForLocation('/anak/'.$anak->id)
            ->assertSee('Profil Perkembangan Anak');
    }

    public function test_tc_13_01_guru_membuka_profil_perkembangan_anak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->bukaProfil($browser, $this->dedek)
                // Data dasar.
                ->assertSeeIn('@data-dasar', "Dedek Pratama {$this->kode}")
                ->assertSeeIn('[data-kolom="nama-panggilan"]', 'Dedek')
                ->assertSeeIn('[data-kolom="usia"]', '5 tahun')
                ->assertSeeIn('[data-kolom="kelas"]', "Melati {$this->kode} (TK A)")
                // Statistik observasi.
                ->assertSeeIn('#jumlah-observasi', '4 observasi')
                ->assertSeeIn('[data-kategori="kurang_tertarik"]', '2')
                ->assertSeeIn('[data-kategori="terlibat_aktif"]', '2')
                // Catatan observasi terbaru.
                ->assertSeeIn('#catatan-terbaru', "Kognitif {$this->kode}")
                ->assertMissing('#observasi-kosong')
                // Tren respons per aspek.
                ->assertSeeIn('#tren-aspek', "Bahasa {$this->kode}")
                ->assertSeeIn('#tren-aspek', 'Paling sering: Terlibat aktif')
                ->assertSeeIn('#tren-aspek', "Kognitif {$this->kode}")
                ->assertSeeIn('#tren-aspek', 'Paling sering: Kurang tertarik')
                // Strategi yang pernah diterapkan.
                ->assertSeeIn('#strategi-diterapkan', "Media visual {$this->kode}")
                ->assertSeeIn('#strategi-diterapkan', '3 observasi')
                ->assertSeeIn('#strategi-diterapkan', "Bermain peran {$this->kode}");

            $this->assertCount(4, $browser->elements('#catatan-terbaru li'));
        });
    }

    public function test_tc_13_02_profil_menampilkan_tindak_lanjut_berjalan(): void
    {
        $buatTindakLanjut = function (string $status, string $rencana) {
            $alternatif = AlternatifStrategi::factory()->create([
                'anak_id' => $this->dedek->id,
                'strategi_id' => $this->media->id,
                'status' => 'dipilih',
            ]);

            return TindakLanjut::factory()->create([
                'alternatif_id' => $alternatif->id,
                'rencana' => $rencana,
                'status' => $status,
            ]);
        };

        $berjalan = $buatTindakLanjut('berjalan', "Pakai kartu bergambar {$this->kode}");
        $direncanakan = $buatTindakLanjut('direncanakan', "Ajak bermain balok berpasangan {$this->kode}");
        $buatTindakLanjut('selesai', "Rencana lama selesai {$this->kode}");

        $this->browse(function (Browser $browser) use ($berjalan, $direncanakan) {
            $this->bukaProfil($browser, $this->dedek)
                ->scrollIntoView('#tindak-lanjut-berjalan')
                ->assertSeeIn('#tindak-lanjut-berjalan', "Pakai kartu bergambar {$this->kode}")
                ->assertSeeIn("[data-tindak-lanjut=\"{$berjalan->id}\"] [data-status]", 'Sedang berjalan')
                ->assertSeeIn("[data-tindak-lanjut=\"{$direncanakan->id}\"] [data-status]", 'Direncanakan')
                // Tindak lanjut yang sudah selesai tidak termasuk panel berjalan.
                ->assertDontSeeIn('#tindak-lanjut-berjalan', "Rencana lama selesai {$this->kode}");

            $this->assertCount(2, $browser->elements('#tindak-lanjut-berjalan [data-tindak-lanjut]'));
        });
    }

    public function test_tc_13_03_guru_kelas_lain_ditolak_403(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->guruLain)
                ->visit('/anak/'.$this->dedek->id)
                ->assertSee('403')
                ->assertSee('Anda tidak memiliki akses ke data anak ini')
                ->assertSee('Profil perkembangan hanya dapat dilihat oleh guru pengampu kelas anak tersebut.')
                ->assertDontSee("Dedek Pratama {$this->kode}")
                ->assertMissing('#statistik-observasi');
        });

        // Status HTTP tidak bisa dibaca WebDriver; dicek lewat HTTP test.
        $this->actingAs($this->guruLain)
            ->get('/anak/'.$this->dedek->id)
            ->assertForbidden();
    }

    public function test_tc_13_04_anak_baru_tanpa_observasi_tampil_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $this->bukaProfil($browser, $this->anakBaru)
                ->assertSeeIn('@data-dasar', "Rara Anindya {$this->kode}")
                ->assertSeeIn('[data-kolom="usia"]', '4 tahun')
                ->assertSeeIn('[data-kolom="kelas"]', "Melati {$this->kode}")
                ->assertSeeIn('#jumlah-observasi', '0 observasi')
                ->assertVisible('#observasi-kosong')
                ->assertSeeIn('#observasi-kosong', 'Belum ada catatan observasi')
                ->assertSeeLink('Catat observasi pertama')
                ->assertSeeIn('#tren-aspek', 'Belum ada catatan untuk ditampilkan.')
                ->assertSeeIn('#strategi-diterapkan', 'Belum ada strategi yang tercatat.')
                ->assertSeeIn('#tindak-lanjut-berjalan', 'Tidak ada tindak lanjut yang sedang berjalan.')
                ->assertDontSee('Server Error');
        });
    }
}
