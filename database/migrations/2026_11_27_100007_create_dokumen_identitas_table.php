<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_identitas', function (Blueprint $table) {
            $table->id('id_dokumen');
            $table->unsignedBigInteger('id_pengajuan');
            $table->string('jenis_dokumen', 5);
            $table->string('nomor_dokumen', 50)->nullable();
            $table->string('lokasi_berkas', 255);
            $table->dateTime('waktu_unggah');

            $table->index('id_pengajuan');
            $table->foreign('id_pengajuan')->references('id_pengajuan')->on('pengajuan_pendataan')->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE dokumen_identitas ADD CONSTRAINT chk_dokumen_jenis CHECK (jenis_dokumen IN ('KTP','SIM','KTM'))");
    }

    public function down(): void {}
};
