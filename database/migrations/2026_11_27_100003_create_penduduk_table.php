<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penduduk', function (Blueprint $table) {
            $table->id('id_penduduk');
            $table->char('nik', 16)->unique();
            $table->string('nama_lengkap', 150);
            $table->string('tempat_lahir', 100);
            $table->date('tanggal_lahir');
            $table->string('jenis_kelamin', 10);
            $table->string('status_perkawinan', 20);
            $table->string('status_hunian', 10);
            $table->string('role_kk', 15)->nullable();
            $table->string('kampus', 150)->nullable();
            $table->string('keterangan_kamar', 100)->nullable();
            $table->unsignedBigInteger('id_kk')->nullable();
            $table->unsignedBigInteger('id_wilayah')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('id_kk');
            $table->index('id_wilayah');
            $table->index('deleted_at');
            $table->foreign('id_kk')->references('id_kk')->on('kartu_keluarga')->restrictOnDelete();
            $table->foreign('id_wilayah')->references('id_wilayah')->on('wilayah')->restrictOnDelete();
        });

        // DI-06 dijaga di aplikasi (TDD §5.3).
        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_jenis_kelamin CHECK (jenis_kelamin IN ('Laki-laki','Perempuan'))");
        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_status_perkawinan CHECK (status_perkawinan IN ('Belum Kawin','Kawin','Cerai Hidup','Cerai Mati'))");
        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_status_hunian CHECK (status_hunian IN ('Warga','KontrakKos'))");
        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_role_kk CHECK (role_kk IN ('KepalaKeluarga','Anggota'))");
    }

    public function down(): void {}
};
