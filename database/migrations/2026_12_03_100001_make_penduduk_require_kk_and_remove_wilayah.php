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
        if (! Schema::hasColumn('penduduk', 'id_wilayah')) {
            return;
        }

        $tanpaKk = DB::table('penduduk')
            ->whereNull('id_kk')
            ->count();
        $wilayahTidakSesuai = DB::table('penduduk')
            ->join('kartu_keluarga', 'kartu_keluarga.id_kk', '=', 'penduduk.id_kk')
            ->whereNotNull('penduduk.id_wilayah')
            ->whereColumn('penduduk.id_wilayah', '!=', 'kartu_keluarga.id_wilayah')
            ->count();

        if ($tanpaKk > 0 || $wilayahTidakSesuai > 0) {
            throw new RuntimeException(sprintf(
                'Migration dibatalkan: ditemukan %d Penduduk tanpa KK dan %d Penduduk dengan wilayah tidak sesuai KK. Perbaiki data terlebih dahulu; tidak ada data yang diubah.',
                $tanpaKk,
                $wilayahTidakSesuai,
            ));
        }

        Schema::table('penduduk', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_kk')->nullable(false)->change();
            $table->dropForeign(['id_wilayah']);
            $table->dropIndex(['id_wilayah']);
            $table->dropColumn('id_wilayah');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Migration penghapusan penduduk.id_wilayah tidak dapat dibatalkan otomatis tanpa definisi sumber wilayah yang redundan.');
    }
};
