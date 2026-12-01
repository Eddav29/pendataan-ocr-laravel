<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('penduduk')->where('status_hunian', 'Warga')->update(['status_hunian' => 'Tetap']);
        DB::table('data_usulan')->where('status_hunian', 'Warga')->update(['status_hunian' => 'Tetap']);
        DB::table('penduduk')->where('status_hunian', 'WargaTidakBerdomisili')->update(['status_hunian' => 'Tetap']);
        DB::table('data_usulan')->where('status_hunian', 'WargaTidakBerdomisili')->update(['status_hunian' => 'Tetap']);

        DB::statement('ALTER TABLE penduduk DROP CONSTRAINT chk_penduduk_status_hunian');
        DB::statement('ALTER TABLE data_usulan DROP CONSTRAINT chk_usulan_status_hunian');

        Schema::table('penduduk', function (Blueprint $table): void {
            $table->char('nik', 16)->nullable()->change();
            $table->string('status_hunian', 30)->nullable()->change();
            $table->string('kategori_penghuni', 20)->nullable();
            $table->string('program_studi', 150)->nullable();
            $table->string('pekerjaan', 150)->nullable();
            $table->string('organisasi_perusahaan', 150)->nullable();
        });

        Schema::table('data_usulan', function (Blueprint $table): void {
            $table->char('nik', 16)->nullable()->change();
            $table->string('status_hunian', 30)->nullable()->change();
            $table->string('kategori_penghuni', 20)->nullable();
            $table->string('program_studi', 150)->nullable();
            $table->string('pekerjaan', 150)->nullable();
            $table->string('organisasi_perusahaan', 150)->nullable();
        });

        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_status_hunian CHECK (status_hunian IN ('Tetap','Kontrak','Kos'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_status_hunian CHECK (status_hunian IN ('Tetap','Kontrak','Kos'))");
        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_kategori_penghuni CHECK (kategori_penghuni IS NULL OR kategori_penghuni IN ('Mahasiswa','Pekerja'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_kategori_penghuni CHECK (kategori_penghuni IS NULL OR kategori_penghuni IN ('Mahasiswa','Pekerja'))");

        Schema::table('dokumen_identitas', function (Blueprint $table): void {
            $table->unique('id_pengajuan', 'uq_dokumen_satu_per_pengajuan');
            $table->unique(['jenis_dokumen', 'nomor_dokumen'], 'uq_dokumen_jenis_nomor');
        });
    }

    public function down(): void
    {
        Schema::table('dokumen_identitas', function (Blueprint $table): void {
            $table->dropUnique('uq_dokumen_satu_per_pengajuan');
            $table->dropUnique('uq_dokumen_jenis_nomor');
        });

        DB::statement('ALTER TABLE penduduk DROP CONSTRAINT chk_penduduk_status_hunian');
        DB::statement('ALTER TABLE data_usulan DROP CONSTRAINT chk_usulan_status_hunian');
        DB::statement('ALTER TABLE penduduk DROP CONSTRAINT chk_penduduk_kategori_penghuni');
        DB::statement('ALTER TABLE data_usulan DROP CONSTRAINT chk_usulan_kategori_penghuni');

        DB::table('penduduk')->where('status_hunian', 'Tetap')->update(['status_hunian' => 'Warga']);
        DB::table('data_usulan')->where('status_hunian', 'Tetap')->update(['status_hunian' => 'Warga']);

        Schema::table('penduduk', function (Blueprint $table): void {
            $table->dropColumn(['kategori_penghuni', 'program_studi', 'pekerjaan', 'organisasi_perusahaan']);
            $table->char('nik', 16)->nullable(false)->change();
        });
        Schema::table('data_usulan', function (Blueprint $table): void {
            $table->dropColumn(['kategori_penghuni', 'program_studi', 'pekerjaan', 'organisasi_perusahaan']);
            $table->char('nik', 16)->nullable()->change();
        });

        DB::statement("ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_status_hunian CHECK (status_hunian IN ('Warga','Kontrak','Kos','WargaTidakBerdomisili'))");
        DB::statement("ALTER TABLE data_usulan ADD CONSTRAINT chk_usulan_status_hunian CHECK (status_hunian IN ('Warga','Kontrak','Kos','WargaTidakBerdomisili'))");
    }
};
