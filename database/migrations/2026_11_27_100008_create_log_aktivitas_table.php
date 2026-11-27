<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id('id_log');
            $table->unsignedBigInteger('id_user')->nullable();
            $table->string('nama_aktor', 150);
            $table->string('kategori', 20);
            $table->string('aksi', 100);
            $table->string('target_tipe', 50)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->dateTime('created_at');

            $table->index('created_at', 'idx_log_created_at');
            $table->index(['aksi', 'created_at'], 'idx_log_aksi_created_at');
            $table->index(['target_tipe', 'target_id'], 'idx_log_target');
            $table->index('id_user', 'idx_log_id_user');
            $table->foreign('id_user')->references('id_user')->on('users')->nullOnDelete();
        });

        DB::statement("ALTER TABLE log_aktivitas ADD CONSTRAINT chk_log_kategori CHECK (kategori IN ('Administratif','Keamanan','Pengajuan','Sistem'))");
    }

    public function down(): void {}
};
