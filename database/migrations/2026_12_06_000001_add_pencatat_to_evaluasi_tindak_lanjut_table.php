<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-18: evaluasi tindak lanjut mencatat siapa pencatatnya dan kapan dicatat atau diubah.
// Nullable agar data evaluasi lama tetap valid.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
            $table->foreignId('dicatat_oleh')->nullable()->after('catatan')->constrained('users')->restrictOnDelete();
            $table->timestamp('dibuat_pada')->nullable()->after('dicatat_oleh');
            $table->timestamp('diubah_pada')->nullable()->after('dibuat_pada');
        });
    }

    public function down(): void
    {
        Schema::table('evaluasi_tindak_lanjut', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dicatat_oleh');
            $table->dropColumn(['dibuat_pada', 'diubah_pada']);
        });
    }
};
