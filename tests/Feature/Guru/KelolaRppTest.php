<?php

namespace Tests\Feature\Guru;

use App\Models\Kelas;
use App\Models\Rpp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Fitur: PBI-6 Kelola Rancangan Pelaksanaan Pembelajaran (RPP)
class KelolaRppTest extends TestCase
{
    use RefreshDatabase;

    private User $guruA;

    private User $guruB;

    private User $admin;

    private Kelas $kelasB1;

    private Kelas $kelasGuruB;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-01 08:00:00');
        Storage::fake('local');

        $this->admin = User::factory()->admin()->create();
        $this->guruA = User::factory()->create();
        $this->guruB = User::factory()->create();

        $this->kelasB1 = Kelas::factory()->create([
            'guru_id' => $this->guruA->id,
            'nama_kelas' => 'Kelompok B1',
            'kelompok' => 'TK B',
            'tahun_ajaran' => '2026/2027',
        ]);
        $this->kelasGuruB = Kelas::factory()->create(['guru_id' => $this->guruB->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<string, mixed> */
    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'kelas_id' => $this->kelasB1->id,
            'judul' => 'Tanaman di Sekitarku',
            'jenis' => 'RPPM',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-31',
            'berkas' => UploadedFile::fake()->create('RPPM_Oktober_KelB1.pdf', 120, 'application/pdf'),
        ], $ubah);
    }

    private function buatRpp(?User $guru = null, ?Kelas $kelas = null, string $nama = 'lama.pdf'): Rpp
    {
        $guru ??= $this->guruA;
        $kelas ??= $this->kelasB1;
        $path = 'rpp/'.$nama;
        Storage::disk('local')->put($path, '%PDF-1.4 isi lama');

        return Rpp::factory()->create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'judul' => 'Tanaman di Sekitarku',
            'jenis' => 'RPPM',
            'nama_file' => $nama,
            'path_file' => $path,
            'tipe_file' => 'pdf',
        ]);
    }

    public function test_tc_06_01_guru_mengunggah_rpp_valid(): void
    {
        $respons = $this->actingAs($this->guruA)->post(route('guru.rpp.store'), $this->dataValid());

        $respons->assertRedirect(route('guru.rpp.index'));
        $respons->assertSessionHas('status');

        $rpp = Rpp::firstOrFail();
        $this->assertSame($this->guruA->id, $rpp->guru_id);
        $this->assertSame($this->kelasB1->id, $rpp->kelas_id);
        $this->assertSame('Tanaman di Sekitarku', $rpp->judul);
        $this->assertSame('RPPM', $rpp->jenis);
        $this->assertSame('2026-10-01', $rpp->tanggal_mulai->toDateString());
        $this->assertSame('2026-10-31', $rpp->tanggal_selesai->toDateString());
        $this->assertSame('RPPM_Oktober_KelB1.pdf', $rpp->nama_file);
        $this->assertSame('pdf', $rpp->tipe_file);
        $this->assertGreaterThan(0, $rpp->ukuran_file);
        Storage::disk('local')->assertExists($rpp->path_file);

        $this->actingAs($this->guruA)->get(route('guru.rpp.index'))
            ->assertOk()
            ->assertSee('Tanaman di Sekitarku')
            ->assertSee('RPPM_Oktober_KelB1.pdf')
            ->assertSee('01/10/2026');
    }

    public function test_tc_06_02_tema_atau_jenis_kosong_ditolak(): void
    {
        $this->actingAs($this->guruA)
            ->post(route('guru.rpp.store'), $this->dataValid(['judul' => '', 'jenis' => '']))
            ->assertSessionHasErrors([
                'judul' => 'Tema wajib diisi.',
                'jenis' => 'Jenis wajib dipilih.',
            ]);

        $this->assertSame(0, Rpp::count());
    }

    public function test_tc_06_03_tanggal_selesai_lebih_awal_ditolak(): void
    {
        $this->actingAs($this->guruA)
            ->post(route('guru.rpp.store'), $this->dataValid([
                'tanggal_mulai' => '2026-10-31',
                'tanggal_selesai' => '2026-10-01',
            ]))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.']);

        $this->assertSame(0, Rpp::count());
    }

    public function test_tc_06_03a_tanggal_wajib_diisi(): void
    {
        $this->actingAs($this->guruA)
            ->post(route('guru.rpp.store'), $this->dataValid(['tanggal_mulai' => '', 'tanggal_selesai' => '']))
            ->assertSessionHasErrors(['tanggal_mulai', 'tanggal_selesai']);
    }

    public function test_tc_06_03b_jenis_di_luar_pilihan_ditolak(): void
    {
        $this->actingAs($this->guruA)
            ->post(route('guru.rpp.store'), $this->dataValid(['jenis' => 'RPPT']))
            ->assertSessionHasErrors('jenis');
    }

    public function test_tc_06_03c_file_bukan_pdf_ditolak_dan_file_wajib(): void
    {
        $this->actingAs($this->guruA)
            ->post(route('guru.rpp.store'), $this->dataValid([
                'berkas' => UploadedFile::fake()->create('RPPM.xlsx', 50, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            ]))
            ->assertSessionHasErrors(['berkas' => 'File RPP harus berformat PDF.']);

        $this->actingAs($this->guruA)
            ->post(route('guru.rpp.store'), $this->dataValid(['berkas' => null]))
            ->assertSessionHasErrors(['berkas' => 'File RPP wajib dipilih.']);

        $this->assertSame(0, Rpp::count());
    }

    public function test_tc_06_04_guru_mengubah_tema_dan_mengganti_file(): void
    {
        $rpp = $this->buatRpp();
        $pathLama = $rpp->path_file;

        Carbon::setTestNow('2026-10-05 10:00:00');

        $this->actingAs($this->guruA)
            ->put(route('guru.rpp.update', $rpp), $this->dataValid([
                'judul' => 'Hewan di Sekitarku',
                'jenis' => 'RPPH',
                'berkas' => UploadedFile::fake()->create('RPPH_baru.pdf', 80, 'application/pdf'),
            ]))
            ->assertRedirect(route('guru.rpp.index'))
            ->assertSessionHas('status');

        $rpp->refresh();
        $this->assertSame('Hewan di Sekitarku', $rpp->judul);
        $this->assertSame('RPPH', $rpp->jenis);
        $this->assertSame('RPPH_baru.pdf', $rpp->nama_file);
        $this->assertTrue($rpp->diubah_pada->equalTo('2026-10-05 10:00:00'));
        Storage::disk('local')->assertMissing($pathLama);
        Storage::disk('local')->assertExists($rpp->path_file);
    }

    public function test_tc_06_04a_ubah_tanpa_mengganti_file_mempertahankan_file(): void
    {
        $rpp = $this->buatRpp();

        $this->actingAs($this->guruA)
            ->put(route('guru.rpp.update', $rpp), $this->dataValid(['judul' => 'Tema Baru', 'berkas' => null]))
            ->assertRedirect(route('guru.rpp.index'));

        $rpp->refresh();
        $this->assertSame('Tema Baru', $rpp->judul);
        $this->assertSame('lama.pdf', $rpp->nama_file);
        Storage::disk('local')->assertExists('rpp/lama.pdf');
    }

    public function test_tc_06_05_guru_menghapus_rpp_beserta_file(): void
    {
        $rpp = $this->buatRpp();

        $this->actingAs($this->guruA)
            ->delete(route('guru.rpp.destroy', $rpp))
            ->assertRedirect(route('guru.rpp.index'))
            ->assertSessionHas('status');

        $this->assertModelMissing($rpp);
        Storage::disk('local')->assertMissing('rpp/lama.pdf');
    }

    public function test_tc_06_06_daftar_hanya_menampilkan_rpp_kelas_guru_login(): void
    {
        $this->buatRpp();
        $rppLain = $this->buatRpp($this->guruB, $this->kelasGuruB, 'milik-b.pdf');

        $this->actingAs($this->guruA)->get(route('guru.rpp.index'))
            ->assertOk()
            ->assertSee('lama.pdf')
            ->assertDontSee('milik-b.pdf');
    }

    public function test_tc_06_07_pilihan_kelas_hanya_kelas_diampu_dengan_tahun_ajaran(): void
    {
        $this->actingAs($this->guruA)->get(route('guru.rpp.create'))
            ->assertOk()
            ->assertSee('Kelompok B1 · 2026/2027')
            ->assertDontSee($this->kelasGuruB->nama_kelas.' · ');
    }

    public function test_tc_06_08_guru_melihat_dan_mengunduh_file(): void
    {
        $rpp = $this->buatRpp();

        $lihat = $this->actingAs($this->guruA)->get(route('guru.rpp.berkas', $rpp));
        $lihat->assertOk();
        $this->assertStringContainsString('inline', $lihat->headers->get('Content-Disposition'));

        $unduh = $this->actingAs($this->guruA)->get(route('guru.rpp.unduh', $rpp));
        $unduh->assertOk();
        $this->assertStringContainsString('attachment', $unduh->headers->get('Content-Disposition'));
    }

    public function test_tc_06_09_halaman_ubah_menampilkan_data_rpp(): void
    {
        $rpp = $this->buatRpp();

        $this->actingAs($this->guruA)->get(route('guru.rpp.edit', $rpp))
            ->assertOk()
            ->assertSee('Tanaman di Sekitarku')
            ->assertSee('lama.pdf');
    }

    public function test_tc_06_10_guru_lain_ditolak_403(): void
    {
        $rpp = $this->buatRpp();

        $this->actingAs($this->guruB)->get(route('guru.rpp.edit', $rpp))->assertForbidden();
        $this->actingAs($this->guruB)->put(route('guru.rpp.update', $rpp), $this->dataValid())->assertForbidden();
        $this->actingAs($this->guruB)->delete(route('guru.rpp.destroy', $rpp))->assertForbidden();
        $this->actingAs($this->guruB)->get(route('guru.rpp.berkas', $rpp))->assertForbidden();
        $this->actingAs($this->guruB)->get(route('guru.rpp.unduh', $rpp))->assertForbidden();

        $this->assertModelExists($rpp);
    }

    public function test_tc_06_11_guru_tidak_boleh_memakai_kelas_guru_lain(): void
    {
        $this->actingAs($this->guruA)
            ->post(route('guru.rpp.store'), $this->dataValid(['kelas_id' => $this->kelasGuruB->id]))
            ->assertForbidden();

        $rpp = $this->buatRpp();
        $this->actingAs($this->guruA)
            ->put(route('guru.rpp.update', $rpp), $this->dataValid(['kelas_id' => $this->kelasGuruB->id]))
            ->assertForbidden();

        $this->assertSame(1, Rpp::count());
    }

    public function test_tc_06_12_admin_ditolak_403(): void
    {
        $rpp = $this->buatRpp();

        $this->actingAs($this->admin)->get(route('guru.rpp.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('guru.rpp.create'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('guru.rpp.store'), $this->dataValid())->assertForbidden();
        $this->actingAs($this->admin)->delete(route('guru.rpp.destroy', $rpp))->assertForbidden();
    }

    public function test_tc_06_13_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('guru.rpp.index'))->assertRedirect(route('login'));
    }
}
