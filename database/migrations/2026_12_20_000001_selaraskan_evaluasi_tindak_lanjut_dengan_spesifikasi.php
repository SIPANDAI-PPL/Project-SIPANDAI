<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// PBI-18: menambahkan kolom evaluasi tindak lanjut sesuai spesifikasi terbaru
// (tanggal_evaluasi, status_efektivitas, catatan_evaluasi, rekomendasi_lanjutan, guru_id)
// tanpa menghapus kolom lama agar data dan fitur lain (PBI-19/20/21) tetap kompatibel.
// Kolom status tindak lanjut juga diperlebar untuk nilai "Sudah Dievaluasi".
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('evaluasi_tindak_lanjut', 'tanggal_evaluasi')) {
            Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
                $table->date('tanggal_evaluasi')->nullable()->after('tanggal');
            });
        }

        if (! Schema::hasColumn('evaluasi_tindak_lanjut', 'status_efektivitas')) {
            Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
                $table->string('status_efektivitas', 30)->nullable()->after('kesimpulan');
            });
        }

        if (! Schema::hasColumn('evaluasi_tindak_lanjut', 'catatan_evaluasi')) {
            Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
                $table->text('catatan_evaluasi')->nullable()->after('catatan');
            });
        }

        if (! Schema::hasColumn('evaluasi_tindak_lanjut', 'rekomendasi_lanjutan')) {
            Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
                $table->text('rekomendasi_lanjutan')->nullable()->after('catatan_evaluasi');
            });
        }

        if (! Schema::hasColumn('evaluasi_tindak_lanjut', 'guru_id')) {
            Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
                $table->foreignId('guru_id')->nullable()->after('dicatat_oleh')->constrained('users')->restrictOnDelete();
            });
        }

        // Isi kolom baru dari kolom lama agar data yang sudah ada tetap terbaca.
        DB::table('evaluasi_tindak_lanjut')
            ->whereNull('tanggal_evaluasi')
            ->update(['tanggal_evaluasi' => DB::raw('tanggal')]);

        DB::table('evaluasi_tindak_lanjut')
            ->whereNull('catatan_evaluasi')
            ->update(['catatan_evaluasi' => DB::raw('catatan')]);

        DB::table('evaluasi_tindak_lanjut')
            ->whereNull('guru_id')
            ->update(['guru_id' => DB::raw('dicatat_oleh')]);

        DB::table('evaluasi_tindak_lanjut')
            ->whereNull('status_efektivitas')
            ->update([
                'status_efektivitas' => DB::raw(
                    "CASE kesimpulan
                        WHEN 'dilanjutkan' THEN 'berhasil'
                        WHEN 'diubah' THEN 'perlu_penyesuaian'
                        WHEN 'dihentikan' THEN 'tidak_efektif'
                        ELSE kesimpulan
                    END"
                ),
            ]);

        Schema::table('tindak_lanjut', function (Blueprint $table) {
            $table->string('status', 30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guru_id');
            $table->dropColumn(['tanggal_evaluasi', 'status_efektivitas', 'catatan_evaluasi', 'rekomendasi_lanjutan']);
        });

        Schema::table('tindak_lanjut', function (Blueprint $table) {
            $table->string('status', 15)->change();
        });
    }
};
