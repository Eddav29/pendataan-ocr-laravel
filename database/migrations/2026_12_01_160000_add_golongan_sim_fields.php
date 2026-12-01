<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penduduk', function (Blueprint $table): void {
            $table->string('golongan_sim', 10)->nullable()->after('nomor_sim');
        });
        Schema::table('data_usulan', function (Blueprint $table): void {
            $table->string('golongan_sim', 10)->nullable()->after('nomor_sim');
        });
    }

    public function down(): void
    {
        Schema::table('penduduk', function (Blueprint $table): void {
            $table->dropColumn('golongan_sim');
        });
        Schema::table('data_usulan', function (Blueprint $table): void {
            $table->dropColumn('golongan_sim');
        });
    }
};
