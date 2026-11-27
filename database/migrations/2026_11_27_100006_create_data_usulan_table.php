<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_usulan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pengajuan')->primary();
            $table->char('nik', 16)->nullable();
            $table->string('nama_lengkap_usulan', 150)->nullable();
            $table->string('tempat_lahir_usulan', 100)->nullable();
            $table->date('tanggal_lahir_usulan')->nullable();
            $table->string('jenis_kelamin_usulan', 10)->nullable();
            $table->string('status_perkawinan_usulan', 20)->nullable();
            $table->string('status_hunian', 10)->nullable();
            $table->string('kampus_usulan', 150)->nullable();
            $table->string('keterangan_kamar_usulan', 100)->nullable();
            $table->unsignedBigInteger('kk_tujuan')->nullable();
            $table->unsignedBigInteger('wilayah_usulan')->nullable();
            $table->string('role_kk_usulan', 15)->nullable();
            $table->char('nomor_kk_usulan', 16)->nullable();

            $table->index('nik');
            $table->index('kk_tujuan');
            $table->foreign('id_pengajuan')->references('id_pengajuan')->on('pengajuan_pendataan')->cascadeOnDelete();
            $table->foreign('kk_tujuan')->references('id_kk')->on('kartu_keluarga')->nullOnDelete();
            $table->foreign('wilayah_usulan')->references('id_wilayah')->on('wilayah')->nullOnDelete();
        });

        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_jenis_kelamin CHECK (jenis_kelamin_usulan IN ('Laki-laki','Perempuan'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_status_perkawinan CHECK (status_perkawinan_usulan IN ('Belum Kawin','Kawin','Cerai Hidup','Cerai Mati'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_status_hunian CHECK (status_hunian IN ('Warga','KontrakKos'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_role_kk CHECK (role_kk_usulan IN ('KepalaKeluarga','Anggota'))");
    }

    public function down(): void {}
};
