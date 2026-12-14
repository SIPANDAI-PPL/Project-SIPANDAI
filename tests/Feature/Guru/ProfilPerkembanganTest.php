<?php

namespace Tests\Feature\Guru;

use App\Enums\KategoriRespons;
use App\Models\AlternatifStrategi;
use App\Models\Anak;
use App\Models\AspekPerkembangan;
use App\Models\Kelas;
use App\Models\Observasi;
use App\Models\StrategiPembelajaran;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Fitur: PBI-13 Profil Perkembangan Anak
class ProfilPerkembanganTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $guruLain;

    private Anak $dedek;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::factory()->create();
        $this->guruLain = User::factory()->create();

        $kelas = Kelas::factory()->create(['guru_id' => $this->guru->id, 'nama_kelas' => 'Melati', 'kelompok' => 'TK A']);
        Kelas::factory()->create(['guru_id' => $this->guruLain->id]);

        $this->dedek = Anak::factory()->create([
            'kelas_id' => $kelas->id,
            'nama' => 'Dedek Pratama',
            'nama_panggilan' => 'Dedek',
        ]);
    }

    public function test_tc_13_01_guru_membuka_profil_perkembangan_anak(): void
    {
        $aspek = AspekPerkembangan::factory()->create(['nama' => 'Kognitif']);
        $strategi = StrategiPembelajaran::factory()->create(['nama' => 'Media visual']);

        Observasi::factory()->count(3)->create([
            'anak_id' => $this->dedek->id,
            'aspek_id' => $aspek->id,
            'strategi_id' => $strategi->id,
            'kategori_respons' => KategoriRespons::TerlibatAktif,
        ]);

        $this->actingAs($this->guru)
            ->get('/anak/'.$this->dedek->id)
            ->assertOk()
            ->assertViewIs('guru.profil-anak.show')
            ->assertSee('Dedek Pratama')
            ->assertSee('Melati (TK A)')
            ->assertSee('3 observasi')
            ->assertSee('Paling sering: Terlibat aktif')
            ->assertSee('Media visual');
    }

    public function test_tc_13_02_profil_menampilkan_tindak_lanjut_berjalan(): void
    {
        foreach (['berjalan' => 'Rencana berjalan', 'selesai' => 'Rencana selesai'] as $status => $rencana) {
            TindakLanjut::factory()->create([
                'alternatif_id' => AlternatifStrategi::factory()->create(['anak_id' => $this->dedek->id, 'status' => 'dipilih'])->id,
                'status' => $status,
                'rencana' => $rencana,
            ]);
        }

        $this->actingAs($this->guru)
            ->get('/anak/'.$this->dedek->id)
            ->assertOk()
            ->assertSee('Rencana berjalan')
            ->assertSee('Sedang berjalan')
            ->assertDontSee('Rencana selesai');
    }

    public function test_tc_13_03_guru_kelas_lain_ditolak_403(): void
    {
        $this->actingAs($this->guruLain)
            ->get('/anak/'.$this->dedek->id)
            ->assertForbidden()
            ->assertDontSee('Dedek Pratama');
    }

    public function test_tc_13_03_admin_ditolak_403(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)->get('/anak/'.$this->dedek->id)->assertForbidden();
    }

    public function test_tc_13_04_anak_baru_tanpa_observasi_tampil_kosong(): void
    {
        $this->actingAs($this->guru)
            ->get('/anak/'.$this->dedek->id)
            ->assertOk()
            ->assertSee('Dedek Pratama')
            ->assertSee('0 observasi')
            ->assertSee('Belum ada catatan observasi')
            ->assertSee('Tidak ada tindak lanjut yang sedang berjalan.');
    }
}
