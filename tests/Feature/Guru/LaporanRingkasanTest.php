<?php

namespace Tests\Feature\Guru;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Fitur: PBI-20 Laporan Ringkasan per Anak dan per Kelas
class LaporanRingkasanTest extends TestCase
{
    use RefreshDatabase;

    private User $guruA;

    private User $guruB;

    private Kelas $kelasMelati;

    private Kelas $kelasB;

    private Anak $anak1;

    private Anak $anak2;

    private Anak $anak9;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-28 16:40:00');

        $this->guruA = User::factory()->create(['nama' => 'Mia Stacia', 'nama_pengguna' => 'mia']);
        $this->guruB = User::factory()->create(['nama' => 'Guru B', 'nama_pengguna' => 'gurub']);

        $this->kelasMelati = Kelas::factory()->create([
            'guru_id' => $this->guruA->id,
            'nama_kelas' => 'Melati',
            'kelompok' => 'TK A',
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->kelasB = Kelas::factory()->create([
            'guru_id' => $this->guruB->id,
            'nama_kelas' => 'Mawar',
            'kelompok' => 'TK B',
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->anak1 = Anak::factory()->create([
            'kelas_id' => $this->kelasMelati->id,
            'nama' => 'Dedek Piplup',
            'nama_panggilan' => 'Dedek',
            'aktif' => true,
        ]);

        $this->anak9 = Anak::factory()->create([
            'kelas_id' => $this->kelasMelati->id,
            'nama' => 'Nina Sembilan',
            'nama_panggilan' => 'Nina',
            'aktif' => true,
        ]);

        // Anak 2 ada di kelas guru lain.
        $this->anak2 = Anak::factory()->create([
            'kelas_id' => $this->kelasB->id,
            'nama' => 'Anak Dua',
            'nama_panggilan' => 'Dua',
            'aktif' => true,
        ]);

        // Lengkapi 10 anak aktif di TK A - Melati (termasuk Dedek dan Nina).
        foreach ([3, 4, 5, 6, 7, 8, 10, 11] as $i) {
            Anak::factory()->create([
                'kelas_id' => $this->kelasMelati->id,
                'nama' => "Anak {$i}",
                'nama_panggilan' => "Anak{$i}",
                'aktif' => true,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tc_20_01_laporan_per_anak_menampilkan_ringkasan_lengkap(): void
    {
        [$aspekSeni, $aspekBahasa] = $this->siapkanObservasiAnak1();

        $respons = $this->actingAs($this->guruA)->post(route('guru.laporan.store'), [
            'jenis' => 'anak',
            'kelas_id' => $this->kelasMelati->id,
            'anak_id' => $this->anak1->id,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-10-31',
        ]);

        $laporan = Laporan::query()->firstOrFail();
        $respons->assertRedirect(route('guru.laporan.show', $laporan));

        $halaman = $this->actingAs($this->guruA)->get(route('guru.laporan.show', $laporan));
        $halaman->assertOk()
            ->assertSee('Laporan Per Anak')
            ->assertSee('Dedek')
            ->assertSee('TK A – Melati')
            ->assertSee('1–31 Okt 2026')
            ->assertSee('12')
            ->assertSee('4')
            ->assertSee('3')
            ->assertSee('1')
            ->assertSee($aspekSeni->nama)
            ->assertSee($aspekBahasa->nama)
            ->assertSee('Strategi yang diterapkan')
            ->assertSee('Media visual')
            ->assertSee('Kelompok kecil')
            ->assertSee('Tindak lanjut')
            ->assertSee('Dilanjutkan')
            ->assertDontSee('diagnosis')
            ->assertDontSee('label permanen');
    }

    public function test_tc_20_02_laporan_per_kelas_menampilkan_ringkasan_kelas(): void
    {
        $this->siapkanObservasiKelas();

        $respons = $this->actingAs($this->guruA)->post(route('guru.laporan.store'), [
            'jenis' => 'kelas',
            'kelas_id' => $this->kelasMelati->id,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-10-31',
        ]);

        $laporan = Laporan::query()->firstOrFail();
        $respons->assertRedirect(route('guru.laporan.show', $laporan));

        $this->actingAs($this->guruA)->get(route('guru.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Laporan Per Kelas')
            ->assertSee('TK A – Melati')
            ->assertSee('9')
            ->assertSee('dari 10')
            ->assertSee('20')
            ->assertSee('Belum diobservasi')
            ->assertSee('Nina')
            ->assertSee('Direncanakan')
            ->assertSee('Berjalan')
            ->assertSee('Selesai');
    }

    public function test_tc_20_03_laporan_tersimpan_di_riwayat(): void
    {
        $this->siapkanObservasiAnak1();

        $this->actingAs($this->guruA)->post(route('guru.laporan.store'), [
            'jenis' => 'anak',
            'kelas_id' => $this->kelasMelati->id,
            'anak_id' => $this->anak1->id,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-10-31',
        ])->assertRedirect();

        $laporan = Laporan::query()->firstOrFail();
        $this->assertSame('anak', $laporan->jenis);
        $this->assertSame($this->anak1->id, $laporan->anak_id);
        $this->assertSame($this->guruA->id, $laporan->guru_id);
        $this->assertSame('2026-10-01', $laporan->periode_mulai->toDateString());
        $this->assertSame('2026-10-31', $laporan->periode_selesai->toDateString());
        $this->assertNotNull($laporan->dibuat_pada);

        $this->actingAs($this->guruA)->get(route('guru.laporan.index'))
            ->assertOk()
            ->assertSee('Riwayat laporan')
            ->assertSee('Per anak')
            ->assertSee('Dedek')
            ->assertSee('1–31 Okt 2026');
    }

    public function test_tc_20_04_buka_laporan_lama_dari_riwayat(): void
    {
        $this->siapkanObservasiKelas();

        $this->actingAs($this->guruA)->post(route('guru.laporan.store'), [
            'jenis' => 'kelas',
            'kelas_id' => $this->kelasMelati->id,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-10-31',
        ]);

        $laporan = Laporan::query()->firstOrFail();

        $this->actingAs($this->guruA)->get(route('guru.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Laporan Per Kelas')
            ->assertSee('TK A – Melati')
            ->assertSee('1–31 Okt 2026');

        $this->assertSame(1, Laporan::query()->count());
    }

    public function test_tc_20_05_pilihan_anak_sesuai_kelas(): void
    {
        $respons = $this->actingAs($this->guruA)->get(route('guru.laporan.index', [
            'jenis' => 'anak',
            'kelas_id' => $this->kelasMelati->id,
        ]));

        $respons->assertOk()
            ->assertSee('Dedek')
            ->assertSee('Nina')
            ->assertDontSee('Anak Dua');
    }

    public function test_tc_20_06_periode_kosong_ditolak(): void
    {
        $respons = $this->from(route('guru.laporan.index'))
            ->actingAs($this->guruA)
            ->post(route('guru.laporan.store'), [
                'jenis' => 'anak',
                'kelas_id' => $this->kelasMelati->id,
                'anak_id' => $this->anak1->id,
                'periode_mulai' => '',
                'periode_selesai' => '',
            ]);

        $respons->assertRedirect(route('guru.laporan.index'));
        $respons->assertSessionHasErrors(['periode_mulai', 'periode_selesai']);
        $this->assertSame(0, Laporan::query()->count());
    }

    public function test_tc_20_07_tanggal_selesai_sebelum_mulai_ditolak(): void
    {
        $respons = $this->from(route('guru.laporan.index'))
            ->actingAs($this->guruA)
            ->post(route('guru.laporan.store'), [
                'jenis' => 'anak',
                'kelas_id' => $this->kelasMelati->id,
                'anak_id' => $this->anak1->id,
                'periode_mulai' => '2026-10-31',
                'periode_selesai' => '2026-10-01',
            ]);

        $respons->assertRedirect(route('guru.laporan.index'));
        $respons->assertSessionHasErrors(['periode_selesai']);
        $this->assertSame(0, Laporan::query()->count());
    }

    public function test_tc_20_08_per_anak_tanpa_memilih_anak_ditolak(): void
    {
        $respons = $this->from(route('guru.laporan.index'))
            ->actingAs($this->guruA)
            ->post(route('guru.laporan.store'), [
                'jenis' => 'anak',
                'kelas_id' => $this->kelasMelati->id,
                'anak_id' => '',
                'periode_mulai' => '2026-10-01',
                'periode_selesai' => '2026-10-31',
            ]);

        $respons->assertRedirect(route('guru.laporan.index'));
        $respons->assertSessionHasErrors(['anak_id']);
        $this->assertSame(0, Laporan::query()->count());
    }

    public function test_tc_20_09_periode_tanpa_data_menampilkan_pesan_kosong(): void
    {
        $respons = $this->actingAs($this->guruA)->post(route('guru.laporan.store'), [
            'jenis' => 'anak',
            'kelas_id' => $this->kelasMelati->id,
            'anak_id' => $this->anak9->id,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-10-31',
        ]);

        $laporan = Laporan::query()->firstOrFail();
        $respons->assertRedirect(route('guru.laporan.show', $laporan));

        $this->actingAs($this->guruA)->get(route('guru.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Tidak ada observasi pada periode ini')
            ->assertSee('Nina');
    }

    public function test_tc_20_10_anak_di_kelas_lain_ditolak(): void
    {
        $this->actingAs($this->guruA)->post(route('guru.laporan.store'), [
            'jenis' => 'anak',
            'kelas_id' => $this->kelasB->id,
            'anak_id' => $this->anak2->id,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-10-31',
        ])->assertForbidden();

        $this->assertSame(0, Laporan::query()->count());
    }

    private function siapkanObservasiAnak1(): array
    {
        $aspekSeni = AspekPerkembangan::factory()->create(['nama' => 'Seni']);
        $aspekBahasa = AspekPerkembangan::factory()->create(['nama' => 'Bahasa']);
        $strategiVisual = StrategiPembelajaran::factory()->create(['nama' => 'Media visual']);
        $strategiKelompok = StrategiPembelajaran::factory()->create(['nama' => 'Kelompok kecil']);

        $this->buatObservasi($this->anak1, $aspekSeni, $strategiVisual, '2026-10-05', KategoriRespons::TerlibatAktif, 4);
        $this->buatObservasi($this->anak1, $aspekSeni, $strategiVisual, '2026-10-06', KategoriRespons::TerlibatDenganPendampingan, 3);
        $this->buatObservasi($this->anak1, $aspekBahasa, $strategiKelompok, '2026-10-07', KategoriRespons::KurangTertarik, 4);
        $this->buatObservasi($this->anak1, $aspekBahasa, $strategiKelompok, '2026-10-08', KategoriRespons::BelumTerlibat, 1);

        $alternatif = AlternatifStrategi::factory()->create([
            'anak_id' => $this->anak1->id,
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

    private function siapkanObservasiKelas(): void
    {
        $this->siapkanObservasiAnak1();

        $aspek = AspekPerkembangan::factory()->create(['nama' => 'Motorik']);
        $strategi = StrategiPembelajaran::factory()->create(['nama' => 'Demonstrasi']);

        // 8 anak lain (selain anak1) punya observasi; anak9 tidak.
        $anakLain = Anak::query()
            ->where('kelas_id', $this->kelasMelati->id)
            ->whereNotIn('id', [$this->anak1->id, $this->anak9->id])
            ->get();

        foreach ($anakLain as $index => $anak) {
            $this->buatObservasi($anak, $aspek, $strategi, '2026-10-1'.min($index, 9), KategoriRespons::TerlibatAktif, 1);
        }

        // Tindak lanjut status contoh agar ringkasan status kelas muncul.
        $alternatif2 = AlternatifStrategi::factory()->create(['anak_id' => $anakLain[0]->id, 'status' => 'dipilih']);
        TindakLanjut::factory()->create(['alternatif_id' => $alternatif2->id, 'status' => 'direncanakan', 'tanggal_mulai' => '2026-10-11']);
        $alternatif3 = AlternatifStrategi::factory()->create(['anak_id' => $anakLain[1]->id, 'status' => 'dipilih']);
        TindakLanjut::factory()->create(['alternatif_id' => $alternatif3->id, 'status' => 'selesai', 'tanggal_mulai' => '2026-10-12']);
    }

    private function buatObservasi(Anak $anak, AspekPerkembangan $aspek, StrategiPembelajaran $strategi, string $tanggal, KategoriRespons $kategori, int $jumlah): void
    {
        Observasi::factory()->count($jumlah)->create([
            'anak_id' => $anak->id,
            'guru_id' => $this->guruA->id,
            'aspek_id' => $aspek->id,
            'strategi_id' => $strategi->id,
            'tanggal' => $tanggal,
            'kategori_respons' => $kategori,
        ]);
    }
}

