<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->id('id_wilayah');
            $table->string('nama_jalan', 150);
            $table->string('nomor_rumah', 20);
            $table->string('blok', 10);
            $table->string('rt', 5);
            $table->string('rw', 5);
            $table->timestamps();

            $table->unique(['nama_jalan', 'nomor_rumah', 'blok', 'rt', 'rw'], 'uq_wilayah_alamat');
        });
    }

    public function down(): void {}
};
