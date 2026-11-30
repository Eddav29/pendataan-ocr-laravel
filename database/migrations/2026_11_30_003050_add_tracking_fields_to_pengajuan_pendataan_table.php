<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengajuan_pendataan', function (Blueprint $table) {
            $table->string('kode_pengajuan', 30)->nullable()->unique('uq_pengajuan_kode');
            $table->char('access_token_hash', 64)->nullable()->index('idx_pengajuan_access_token_hash');
            $table->dateTime('access_token_expired_at')->nullable();
            $table->dateTime('access_token_revoked_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_pendataan', function (Blueprint $table) {
            $table->dropUnique('uq_pengajuan_kode');
            $table->dropIndex('idx_pengajuan_access_token_hash');
            $table->dropColumn([
                'kode_pengajuan',
                'access_token_hash',
                'access_token_expired_at',
                'access_token_revoked_at',
            ]);
        });
    }
};
