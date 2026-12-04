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
        Schema::table('wilayah', static function (Blueprint $table): void {
            $table->string('blok', 10)->nullable()->change();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        if (DB::table('wilayah')->whereNull('blok')->exists()) {
            throw new RuntimeException('Kolom blok tidak dapat dikembalikan ke NOT NULL selama masih ada alamat tanpa blok.');
        }

        Schema::table('wilayah', static function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->string('blok', 10)->nullable(false)->change();
        });
    }
};
