<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_pendataan', function (Blueprint $table) {
            $table->id('id_pengajuan');
            $table->string('jenis_pengajuan', 20);
            $table->string('status', 10)->default('Pending');
            $table->text('deskripsi_pengajuan')->nullable();
            $table->text('catatan_revisi')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->dateTime('tanggal_pengajuan');
            $table->dateTime('tanggal_validasi')->nullable();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_validator')->nullable();
            $table->unsignedBigInteger('id_kk_target')->nullable();
            $table->unsignedBigInteger('id_penduduk_target')->nullable();
            $table->char('nik_aktif', 16)->nullable()->unique('uq_pengajuan_nik_aktif');

            $table->index(['id_user', 'status'], 'idx_pengajuan_user_status');
            $table->index(['status', 'jenis_pengajuan'], 'idx_pengajuan_status_jenis');
            $table->index('tanggal_validasi', 'idx_pengajuan_tgl_validasi');
            $table->index('id_kk_target', 'idx_pengajuan_kk_target');
            $table->index('id_penduduk_target', 'idx_pengajuan_penduduk_target');
            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('id_validator')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('id_kk_target')->references('id_kk')->on('kartu_keluarga')->nullOnDelete();
            $table->foreign('id_penduduk_target')->references('id_penduduk')->on('penduduk')->nullOnDelete();
        });

        DB::statement("ALTER TABLE pengajuan_pendataan ADD CONSTRAINT chk_pengajuan_jenis CHECK (jenis_pengajuan IN ('PendataanAwal','TambahKK','UbahKK','HapusKK','TambahAnggota','UbahAnggota','HapusAnggota','Lainnya'))");
        DB::statement("ALTER TABLE pengajuan_pendataan ADD CONSTRAINT chk_pengajuan_status CHECK (status IN ('Pending','Revisi','Disetujui','Ditolak'))");
        // nik_aktif diisi NIK ternormalisasi oleh NikGuard saat status Pending/Revisi dan jenis
        // PendataanAwal/TambahAnggota, diset NULL saat keluar dari kondisi itu (TDD §5.3, §5.7a).
        // Logikanya dibuat di fase lain.
    }

    public function down(): void {}
};
