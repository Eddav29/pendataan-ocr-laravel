<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kartu_keluarga', function (Blueprint $table) {
            $table->id('id_kk');
            $table->char('nomor_kk', 16)->nullable()->unique();
            $table->unsignedBigInteger('id_wilayah');
            $table->softDeletes();
            $table->timestamps();

            $table->index('id_wilayah');
            $table->foreign('id_wilayah')->references('id_wilayah')->on('wilayah')->restrictOnDelete();
        });
    }

    public function down(): void {}
};
