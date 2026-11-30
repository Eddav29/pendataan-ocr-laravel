<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('revisi_pengajuan', function (Blueprint $table) {
            $table->id('id_revisi');
            $table->unsignedBigInteger('id_pengajuan');
            $table->unsignedBigInteger('id_validator')->nullable();
            $table->text('catatan');
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->dateTime('diajukan_pada');
            $table->dateTime('diselesaikan_pada')->nullable();

            $table->index(['id_pengajuan', 'diajukan_pada'], 'idx_revisi_pengajuan_waktu');
            $table->foreign('id_pengajuan')->references('id_pengajuan')->on('pengajuan_pendataan')->cascadeOnDelete();
            $table->foreign('id_validator')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revisi_pengajuan');
    }
};
