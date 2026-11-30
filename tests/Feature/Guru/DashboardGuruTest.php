<?php

namespace Tests\Feature\Guru;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

// Fitur: PBI-14 Dashboard Guru
class DashboardGuruTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Kelas $melati;

    private Kelas $mawar;

    private Kelas $kelasGuruLain;

    /** @var Collection<int, Anak> */
    private Collection $anakMelati;

    /** @var array<string, AspekPerkembangan> */
    private array $aspek = [];

    /** @var array<string, Aktivitas> */
    private array $aktivitas = [];

    /** @var array<string, StrategiPembelajaran> */
    private array $strategi = [];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-28 09:00:00');

        $this->guru = User::factory()->create([
            'nama' => 'Mia Stacia',
            'nama_pengguna' => 'miastacia',
        ]);

        $guruLain = User::factory()->create(['nama_pengguna' => 'ayurizki']);

        $this->melati = Kelas::factory()->create([
            'guru_id' => $this->guru->id,
            'nama_kelas' => 'Melati',
            'kelompok' => 'TK A',
        ]);

        $this->mawar = Kelas::factory()->create([
            'guru_id' => $this->guru->id,
            'nama_kelas' => 'Mawar',
            'kelompok' => 'TK A',
        ]);

        $this->kelasGuruLain = Kelas::factory()->create([
            'guru_id' => $guruLain->id,
            'nama_kelas' => 'Cendrawasih',
            'kelompok' => 'TK B',
        ]);

        foreach (['Kognitif', 'Bahasa', 'Fisik Motorik', 'Sosial Emosional', 'Seni'] as $nama) {
            $this->aspek[$nama] = AspekPerkembangan::factory()->create(['nama' => $nama]);
        }

        foreach (['Menyusun balok', 'Bercerita', 'Permainan gerak', 'Mewarnai gambar', 'Bermain peran', 'Menggambar bebas'] as $nama) {
            $this->aktivitas[$nama] = Aktivitas::factory()->create(['nama' => $nama]);
        }

        foreach (['Media visual', 'Kelompok kecil', 'Permainan gerak'] as $nama) {
            $this->strategi[$nama] = StrategiPembelajaran::factory()->create(['nama' => $nama]);
        }

        $this->anakMelati = collect(range(1, 10))->map(fn (int $nomor) => Anak::factory()->create([
            'kelas_id' => $this->melati->id,
            'nama' => 'Anak '.$nomor,
            'nama_panggilan' => 'Anak '.$nomor,
        ]));

        Anak::factory()->nonaktif()->create([
            'kelas_id' => $this->melati->id,
            'nama' => 'Anak Nonaktif',
            'nama_panggilan' => 'Nonaktif',
        ]);

        foreach (range(1, 5) as $nomor) {
            Anak::factory()->create([
                'kelas_id' => $this->mawar->id,
                'nama' => 'Mawar '.$nomor,
                'nama_panggilan' => 'Mawar '.$nomor,
            ]);
        }

        $this->buatObservasiPekanIni();
        $this->buatSaranDanTindakLanjut();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tc_14_01_dashboard_tampil_setelah_login(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Selamat datang, Mia Stacia')
            ->assertSee('TK A - Melati')
            ->assertSee('dusk="jumlah-anak">10<', false)
            ->assertSee('dusk="observasi-pekan-ini">9<', false)
            ->assertSee('dusk="sudah-diobservasi">6<', false)
            ->assertSee('dusk="tindak-lanjut-berjalan">1<', false);
    }

    public function test_tc_14_02_observasi_terbaru_lengkap_dan_kronologis(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['28 Okt 2026', '27 Okt 2026'])
            ->assertSee('Anak 1')
            ->assertSee('Menyusun balok')
            ->assertSee('Media visual')
            ->assertSee('Kognitif')
            ->assertSee('Terlibat dengan pendampingan');
    }

    public function test_tc_14_03_filter_observasi_terbaru_dan_reset(): void
    {
        $respons = $this->actingAs($this->guru)
            ->get(route('guru.dashboard', ['respons' => KategoriRespons::KurangTertarik->value]))
            ->assertOk()
            ->assertSee('Menampilkan 3 dari 3 observasi')
            ->assertSee('Anak 2')
            ->assertSee('Hapus filter');

        $jumlahBadge = substr_count($respons->getContent(), 'data-respons="kurang_tertarik"');
        $this->assertSame(3, $jumlahBadge);

        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Menampilkan 5 dari 9 observasi');
    }

    public function test_tc_14_04_anak_belum_diobservasi_tanpa_anak_nonaktif(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Belum diobservasi')
            ->assertSee('Anak 7')
            ->assertSee('Anak 10')
            ->assertDontSee('Anak Nonaktif');
    }

    public function test_tc_14_05_hanya_saran_strategi_disarankan(): void
    {
        $respons = $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Saran strategi baru')
            ->assertSee('Anak 2')
            ->assertSee('Anak 5');

        $this->assertSame(2, substr_count($respons->getContent(), 'data-saran="disarankan"'));
        $respons->assertDontSee('Rencana yang sudah dipilih');
        $respons->assertDontSee('Saran yang diabaikan');
    }

    public function test_tc_14_06_tindak_lanjut_belum_selesai(): void
    {
        $respons = $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Tindak lanjut berjalan')
            ->assertSee('Rencana berjalan')
            ->assertSee('Rencana direncanakan')
            ->assertDontSee('Rencana selesai');

        $this->assertSame(2, substr_count($respons->getContent(), 'data-tindak-lanjut="belum-selesai"'));
    }

    public function test_tc_14_07_ganti_kelas_mengubah_seluruh_dashboard(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.dashboard', ['kelas' => $this->mawar->id]))
            ->assertOk()
            ->assertSee('TK A - Mawar')
            ->assertSee('dusk="jumlah-anak">5<', false)
            ->assertSee('dusk="observasi-pekan-ini">0<', false)
            ->assertSee('Belum ada observasi di kelas ini')
            ->assertDontSee('Anak 10');
    }

    public function test_tc_14_08_kelas_tanpa_data_menampilkan_angka_nol_dan_pesan_kosong(): void
    {
        $guruBaru = User::factory()->create(['nama_pengguna' => 'gurubaru']);
        $kelasBaru = Kelas::factory()->create([
            'guru_id' => $guruBaru->id,
            'nama_kelas' => 'Anggrek',
            'kelompok' => 'TK B',
        ]);

        $this->actingAs($guruBaru)
            ->get(route('guru.dashboard', ['kelas' => $kelasBaru->id]))
            ->assertOk()
            ->assertSee('dusk="jumlah-anak">0<', false)
            ->assertSee('dusk="observasi-pekan-ini">0<', false)
            ->assertSee('dusk="sudah-diobservasi">0<', false)
            ->assertSee('dusk="tindak-lanjut-berjalan">0<', false)
            ->assertSee('Belum ada data')
            ->assertSee('Belum ada observasi di kelas ini');
    }

    public function test_tc_14_09_akses_kelas_guru_lain_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.dashboard', ['kelas' => $this->kelasGuruLain->id]))
            ->assertForbidden()
            ->assertSee('Anda tidak memiliki akses ke kelas ini')
            ->assertDontSee('Anak 10')
            ->assertDontSee('Cendrawasih');
    }

    public function test_tc_14_10_akses_tanpa_login_dialihkan_ke_login(): void
    {
        $this->get(route('guru.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_tc_14_08_guru_belum_punya_kelas_menampilkan_pesan(): void
    {
        $guruTanpaKelas = User::factory()->create(['nama_pengguna' => 'tanpakelas']);

        $this->actingAs($guruTanpaKelas)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada kelas Anda')
            ->assertSee('Hubungi admin sekolah')
            ->assertSee('Muat ulang');
    }

    public function test_tc_14_03_pencarian_nama_anak_menyaring_observasi(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.dashboard', ['q' => 'Anak 4']))
            ->assertOk()
            ->assertSee('Menampilkan 1 dari 1 observasi')
            ->assertSee('Anak 4')
            ->assertDontSee('data-anak="Anak 1"', false);
    }

    private function buatObservasiPekanIni(): void
    {
        $baris = [
            [1, '2026-10-26', 'Menyusun balok', 'Media visual', 'Kognitif', KategoriRespons::TerlibatAktif],
            [2, '2026-10-26', 'Bercerita', 'Kelompok kecil', 'Bahasa', KategoriRespons::KurangTertarik],
            [3, '2026-10-27', 'Permainan gerak', 'Permainan gerak', 'Fisik Motorik', KategoriRespons::TerlibatDenganPendampingan],
            [4, '2026-10-27', 'Mewarnai gambar', 'Media visual', 'Seni', KategoriRespons::TerlibatAktif],
            [5, '2026-10-28', 'Bermain peran', 'Kelompok kecil', 'Sosial Emosional', KategoriRespons::TerlibatDenganPendampingan],
            [6, '2026-10-28', 'Menyusun balok', 'Media visual', 'Kognitif', KategoriRespons::KurangTertarik],
            [1, '2026-10-28', 'Bercerita', 'Kelompok kecil', 'Bahasa', KategoriRespons::TerlibatAktif],
            [2, '2026-10-27', 'Menggambar bebas', 'Media visual', 'Seni', KategoriRespons::KurangTertarik],
            [3, '2026-10-26', 'Menyusun balok', 'Kelompok kecil', 'Kognitif', KategoriRespons::TerlibatAktif],
        ];

        foreach ($baris as [$anak, $tanggal, $aktivitas, $strategi, $aspek, $respons]) {
            $this->buatObservasi($this->anakMelati[$anak - 1], $tanggal, $aktivitas, $strategi, $aspek, $respons);
        }

        $this->buatObservasi(
            $this->anakMelati[0],
            '2026-10-10',
            'Bercerita',
            'Kelompok kecil',
            'Bahasa',
            KategoriRespons::TerlibatAktif,
        );
    }

    private function buatObservasi(
        Anak $anak,
        string $tanggal,
        string $aktivitas,
        string $strategi,
        string $aspek,
        KategoriRespons $respons,
    ): Observasi {
        return Observasi::factory()->create([
            'anak_id' => $anak->id,
            'guru_id' => $this->guru->id,
            'aktivitas_id' => $this->aktivitas[$aktivitas]->id,
            'strategi_id' => $this->strategi[$strategi]->id,
            'aspek_id' => $this->aspek[$aspek]->id,
            'tanggal' => $tanggal,
            'kategori_respons' => $respons,
        ]);
    }

    private function buatSaranDanTindakLanjut(): void
    {
        foreach ([2 => 'disarankan', 5 => 'disarankan', 3 => 'diabaikan'] as $nomor => $status) {
            AlternatifStrategi::factory()->create([
                'anak_id' => $this->anakMelati[$nomor - 1]->id,
                'strategi_id' => $this->strategi['Media visual']->id,
                'status' => $status,
                'dasar_saran' => $status === 'diabaikan'
                    ? 'Saran yang diabaikan'
                    : 'Saran media visual untuk Anak '.$nomor,
            ]);
        }

        foreach ([
            ['Anak 1', 'direncanakan', 'Rencana direncanakan', '2026-10-20'],
            ['Anak 4', 'berjalan', 'Rencana berjalan', '2026-10-15'],
            ['Anak 6', 'selesai', 'Rencana selesai', '2026-10-05'],
        ] as [$anak, $status, $rencana, $tanggalMulai]) {
            $nomor = (int) str_replace('Anak ', '', $anak);
            $alternatif = AlternatifStrategi::factory()->create([
                'anak_id' => $this->anakMelati[$nomor - 1]->id,
                'strategi_id' => $this->strategi['Kelompok kecil']->id,
                'status' => 'dipilih',
                'dasar_saran' => null,
            ]);

            TindakLanjut::factory()->create([
                'alternatif_id' => $alternatif->id,
                'status' => $status,
                'rencana' => $rencana,
                'tanggal_mulai' => $tanggalMulai,
            ]);
        }
    }
}
