<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel draf observasi (autosave formulir Tambah Observasi).
     *
     * - Satu guru hanya punya SATU draf (guru_id unik), sehingga autosave
     *   selalu meng-update draf yang sama, bukan membuat baris baru.
     * - Isi formulir disimpan sebagai JSON karena draf boleh belum lengkap.
     * - Draf TIDAK dihitung sebagai observasi; begitu observasi disimpan
     *   final, draf dihapus.
     */
    public function up(): void
    {
        Schema::create('observasi_draf', function (Blueprint $table) {
            $table->id();

            // Mengikuti nama tabel model User (users / pengguna / dll).
            $table->foreignId('guru_id')
                ->unique()
                ->constrained((new User)->getTable())
                ->cascadeOnDelete();

            $table->json('data');

            // Penamaan timestamp disamakan dengan tabel observasi.
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diubah_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observasi_draf');
    }
};