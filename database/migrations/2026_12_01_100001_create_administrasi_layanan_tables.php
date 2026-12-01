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
        Schema::create('layanan_administrasi', function (Blueprint $table): void {
            $table->id('id_layanan');
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->text('deskripsi');
            $table->json('persyaratan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pengajuan_layanan', function (Blueprint $table): void {
            $table->id('id_pengajuan_layanan');
            $table->string('kode_pengajuan', 30)->nullable()->unique();
            $table->unsignedBigInteger('id_layanan');
            $table->unsignedBigInteger('id_pemohon');
            $table->unsignedBigInteger('id_penduduk')->nullable();
            $table->unsignedBigInteger('id_validator')->nullable();
            $table->string('status', 20)->default('Pending');
            $table->json('data_pengajuan');
            $table->text('catatan_revisi')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->dateTime('tanggal_pengajuan');
            $table->dateTime('tanggal_validasi')->nullable();
            $table->timestamps();

            $table->index(['id_pemohon', 'status']);
            $table->index(['status', 'tanggal_pengajuan']);
            $table->foreign('id_layanan')->references('id_layanan')->on('layanan_administrasi')->restrictOnDelete();
            $table->foreign('id_pemohon')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('id_penduduk')->references('id_penduduk')->on('penduduk')->nullOnDelete();
            $table->foreign('id_validator')->references('id_user')->on('users')->nullOnDelete();
        });

        DB::statement("ALTER TABLE pengajuan_layanan ADD CONSTRAINT chk_pengajuan_layanan_status CHECK (status IN ('Pending','Diproses','Revisi','Ditolak','Selesai'))");

        Schema::create('dokumen_layanan', function (Blueprint $table): void {
            $table->id('id_dokumen_layanan');
            $table->unsignedBigInteger('id_pengajuan_layanan');
            $table->string('jenis', 20);
            $table->string('nama_asli', 255);
            $table->string('lokasi_berkas', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('ukuran')->nullable();
            $table->dateTime('waktu_unggah');
            $table->timestamps();

            $table->index(['id_pengajuan_layanan', 'jenis']);
            $table->foreign('id_pengajuan_layanan')->references('id_pengajuan_layanan')->on('pengajuan_layanan')->cascadeOnDelete();
        });

        Schema::create('riwayat_pengajuan_layanan', function (Blueprint $table): void {
            $table->id('id_riwayat_layanan');
            $table->unsignedBigInteger('id_pengajuan_layanan');
            $table->unsignedBigInteger('id_user')->nullable();
            $table->string('status', 20);
            $table->text('catatan')->nullable();
            $table->dateTime('waktu');
            $table->timestamps();

            $table->index(['id_pengajuan_layanan', 'waktu']);
            $table->foreign('id_pengajuan_layanan')->references('id_pengajuan_layanan')->on('pengajuan_layanan')->cascadeOnDelete();
            $table->foreign('id_user')->references('id_user')->on('users')->nullOnDelete();
        });

        DB::statement("ALTER TABLE riwayat_pengajuan_layanan ADD CONSTRAINT chk_riwayat_pengajuan_layanan_status CHECK (status IN ('Pending','Diproses','Revisi','Ditolak','Selesai'))");

        DB::table('layanan_administrasi')->insert([
            'kode' => 'SURAT-PENGANTAR',
            'nama' => 'Surat Pengantar',
            'deskripsi' => 'Pengajuan surat pengantar administrasi RT untuk keperluan warga.',
            'persyaratan' => json_encode([
                'Pengguna terdaftar sebagai penduduk',
                'Dokumen pendukung sesuai keperluan yang dilampirkan',
            ], JSON_THROW_ON_ERROR),
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pengajuan_layanan');
        Schema::dropIfExists('dokumen_layanan');
        Schema::dropIfExists('pengajuan_layanan');
        Schema::dropIfExists('layanan_administrasi');
    }
};
