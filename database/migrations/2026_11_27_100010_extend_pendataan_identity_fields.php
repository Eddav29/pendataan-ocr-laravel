<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE penduduk DROP CONSTRAINT chk_penduduk_status_hunian');
        DB::statement('ALTER TABLE data_usulan DROP CONSTRAINT chk_usulan_status_hunian');

        Schema::table('penduduk', function (Blueprint $table) {
            $table->string('status_hunian', 30)->change();
            $table->string('golongan_darah', 3)->nullable();
            $table->string('kewarganegaraan', 3)->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->string('nim', 20)->nullable();
            $table->string('nomor_sim', 50)->nullable();
            $table->string('jurusan', 150)->nullable();
            $table->text('alamat_lengkap')->nullable();
            $table->text('alamat_kartu')->nullable();
        });

        Schema::table('data_usulan', function (Blueprint $table) {
            $table->string('status_hunian', 30)->nullable()->change();
            $table->string('golongan_darah', 3)->nullable();
            $table->string('kewarganegaraan', 3)->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->string('nim', 20)->nullable();
            $table->string('nomor_sim', 50)->nullable();
            $table->string('jurusan', 150)->nullable();
            $table->text('alamat_lengkap')->nullable();
            $table->text('alamat_kartu')->nullable();
        });

        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_status_hunian CHECK (status_hunian IN ('Warga','Kontrak','Kos','WargaTidakBerdomisili'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_status_hunian CHECK (status_hunian IN ('Warga','Kontrak','Kos','WargaTidakBerdomisili'))");
        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_golongan_darah CHECK (golongan_darah IN ('A','B','AB','O','-'))");
        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_kewarganegaraan CHECK (kewarganegaraan IN ('WNI','WNA'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_golongan_darah CHECK (golongan_darah IN ('A','B','AB','O','-'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_kewarganegaraan CHECK (kewarganegaraan IN ('WNI','WNA'))");
    }

    public function down(): void {}
};
