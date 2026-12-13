<?php

namespace Tests\Feature\Sistem;

use App\Models\Kelas;
use App\Models\User;
use App\Services\PencadanganBasisDataService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Fitur: PBI-10 Pencadangan Basis Data Berkala
class PencadanganBasisDataTest extends TestCase
{
    use RefreshDatabase;

    private const FILE_PERTAMA = 'backup/sipandai-backup-20261209-010000.sql';

    private string $fileLog;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-09 01:00:00');
        Storage::fake('local');

        config([
            'pencadangan.koneksi' => null,
            'pencadangan.disk' => 'local',
            'pencadangan.folder' => 'backup',
            'pencadangan.simpan_terakhir' => 7,
        ]);

        // Log pencadangan selama test ditulis ke file terpisah supaya bisa diperiksa.
        $this->fileLog = storage_path('framework/testing/pencadangan-test.log');
        @unlink($this->fileLog);
        config(['logging.channels.pencadangan' => ['driver' => 'single', 'path' => $this->fileLog]]);
    }

    protected function tearDown(): void
    {
        @unlink($this->fileLog);
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tc_10_01_menjalankan_proses_backup(): void
    {
        $this->artisan('sipandai:cadangkan-basis-data')
            ->expectsOutputToContain(PencadanganBasisDataService::PESAN_BERHASIL)
            ->assertSuccessful();
    }

    public function test_tc_10_01_backup_terjadwal_setiap_hari(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'sipandai:cadangkan-basis-data'));

        $this->assertNotNull($event, 'Perintah pencadangan belum dijadwalkan.');
        $this->assertSame('0 1 * * *', $event->expression);
    }

    public function test_tc_10_02_membuat_file_backup_format_sql(): void
    {
        $guru = User::factory()->create(['nama' => 'Guru Cadangan', 'nama_pengguna' => 'guru_cadangan']);
        Kelas::factory()->create(['guru_id' => $guru->id, 'nama_kelas' => 'Melati']);

        $this->artisan('sipandai:cadangkan-basis-data')->assertSuccessful();

        Storage::disk('local')->assertExists(self::FILE_PERTAMA);
        $this->assertStringEndsWith('.sql', self::FILE_PERTAMA);

        $isi = Storage::disk('local')->get(self::FILE_PERTAMA);
        $this->assertStringContainsString('CREATE TABLE `users`', $isi);
        $this->assertStringContainsString('CREATE TABLE `kelas`', $isi);
        $this->assertStringContainsString('INSERT INTO `users`', $isi);
        $this->assertStringContainsString("'guru_cadangan'", $isi);
        $this->assertStringEndsWith(PencadanganBasisDataService::PENANDA_SELESAI."\n", $isi);
    }

    public function test_tc_10_03_menyimpan_file_backup_di_lokasi_yang_ditentukan(): void
    {
        config(['pencadangan.folder' => 'cadangan/harian']);

        $this->artisan('sipandai:cadangkan-basis-data')->assertSuccessful();

        Storage::disk('local')->assertExists('cadangan/harian/sipandai-backup-20261209-010000.sql');
        Storage::disk('local')->assertMissing(self::FILE_PERTAMA);
        $this->assertStringContainsString(PencadanganBasisDataService::PESAN_BERHASIL, file_get_contents($this->fileLog));
    }

    public function test_tc_10_03_hanya_menyimpan_cadangan_terbaru_sesuai_batas(): void
    {
        config(['pencadangan.simpan_terakhir' => 3]);

        foreach (['2026-12-05', '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09'] as $tanggal) {
            Carbon::setTestNow($tanggal.' 01:00:00');
            $this->artisan('sipandai:cadangkan-basis-data')->assertSuccessful();
        }

        $this->assertSame([
            'backup/sipandai-backup-20261207-010000.sql',
            'backup/sipandai-backup-20261208-010000.sql',
            'backup/sipandai-backup-20261209-010000.sql',
        ], collect(Storage::disk('local')->files('backup'))->sort()->values()->all());
    }

    public function test_tc_10_04_backup_gagal_ketika_basis_data_tidak_tersedia(): void
    {
        config([
            'database.connections.mysql_tidak_tersedia' => array_merge(
                config('database.connections.'.config('database.default')),
                ['host' => '127.0.0.1', 'port' => 1],
            ),
            'pencadangan.koneksi' => 'mysql_tidak_tersedia',
        ]);

        $this->artisan('sipandai:cadangkan-basis-data')
            ->expectsOutputToContain(PencadanganBasisDataService::PESAN_DB_TIDAK_TERSEDIA)
            ->assertFailed();

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertStringContainsString(PencadanganBasisDataService::PESAN_DB_TIDAK_TERSEDIA, file_get_contents($this->fileLog));
    }

    public function test_tc_10_04_backup_gagal_ketika_lokasi_penyimpanan_tidak_tersedia(): void
    {
        config(['pencadangan.disk' => 'disk_tidak_ada']);

        $this->artisan('sipandai:cadangkan-basis-data')
            ->expectsOutputToContain(PencadanganBasisDataService::PESAN_PENYIMPANAN_TIDAK_TERSEDIA)
            ->assertFailed();

        $this->assertStringContainsString(PencadanganBasisDataService::PESAN_PENYIMPANAN_TIDAK_TERSEDIA, file_get_contents($this->fileLog));
    }

    public function test_tc_10_05_memulihkan_basis_data_dari_file_backup(): void
    {
        $guru = User::factory()->create(['nama' => "Guru Baris\nBaru; 'kutip'", 'nama_pengguna' => 'guru_pulih']);
        Kelas::factory()->count(3)->create(['guru_id' => $guru->id]);

        $this->artisan('sipandai:cadangkan-basis-data')->assertSuccessful();

        // Pemulihan diuji pada basis data terpisah, supaya basis data test tidak tertimpa.
        $namaDb = $this->siapkanBasisDataPemulihan();

        try {
            $this->artisan('sipandai:pulihkan-basis-data', [
                'file' => basename(self::FILE_PERTAMA),
                '--koneksi' => 'mysql_pemulihan',
                '--force' => true,
            ])
                ->expectsOutputToContain(PencadanganBasisDataService::PESAN_PULIHKAN_BERHASIL)
                ->assertSuccessful();

            $pulih = DB::connection('mysql_pemulihan');

            $this->assertSame(DB::table('users')->count(), $pulih->table('users')->count());
            $this->assertSame(3, $pulih->table('kelas')->where('guru_id', $guru->id)->count());
            $this->assertSame("Guru Baris\nBaru; 'kutip'", $pulih->table('users')->where('nama_pengguna', 'guru_pulih')->value('nama'));
            $this->assertSame(DB::table('migrations')->count(), $pulih->table('migrations')->count());
        } finally {
            DB::connection('mysql_admin_uji')->statement("DROP DATABASE IF EXISTS `{$namaDb}`");
            DB::purge('mysql_pemulihan');
            DB::purge('mysql_admin_uji');
        }
    }

    public function test_tc_10_05_pemulihan_ditolak_jika_file_tidak_ditemukan(): void
    {
        $this->artisan('sipandai:pulihkan-basis-data', ['file' => 'tidak-ada.sql', '--force' => true])
            ->expectsOutputToContain(PencadanganBasisDataService::PESAN_FILE_TIDAK_DITEMUKAN)
            ->assertFailed();
    }

    public function test_tc_10_05_pemulihan_ditolak_jika_file_tidak_lengkap(): void
    {
        Storage::disk('local')->put('backup/rusak.sql', "DROP TABLE IF EXISTS `users`;\n");

        $this->artisan('sipandai:pulihkan-basis-data', ['file' => 'rusak.sql', '--force' => true])
            ->expectsOutputToContain(PencadanganBasisDataService::PESAN_FILE_RUSAK)
            ->assertFailed();

        $this->assertTrue(DB::getSchemaBuilder()->hasTable('users'));
    }

    public function test_tc_10_05_pemulihan_dibatalkan_tanpa_konfirmasi(): void
    {
        $this->artisan('sipandai:cadangkan-basis-data')->assertSuccessful();

        $this->artisan('sipandai:pulihkan-basis-data', ['file' => basename(self::FILE_PERTAMA)])
            ->expectsConfirmation('Semua tabel di basis data tujuan akan ditimpa dengan isi file cadangan. Lanjutkan?', 'no')
            ->expectsOutputToContain('Pemulihan dibatalkan.')
            ->assertFailed();
    }

    /**
     * Buat basis data kosong "<db test>_pemulihan" lewat koneksi terpisah.
     * Perintah DDL di koneksi lain tidak mengganggu transaksi RefreshDatabase.
     */
    private function siapkanBasisDataPemulihan(): string
    {
        $dasar = config('database.connections.'.config('database.default'));
        $namaDb = $dasar['database'].'_pemulihan';

        config([
            'database.connections.mysql_admin_uji' => $dasar,
            'database.connections.mysql_pemulihan' => array_merge($dasar, ['database' => $namaDb]),
        ]);

        $admin = DB::connection('mysql_admin_uji');
        $admin->statement("DROP DATABASE IF EXISTS `{$namaDb}`");
        $admin->statement("CREATE DATABASE `{$namaDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        return $namaDb;
    }
}
