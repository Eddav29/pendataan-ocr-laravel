<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kartu_keluarga', function (Blueprint $table): void {
            $table->unsignedBigInteger('deleted_by')->nullable()->after('deleted_at');
            $table->string('deletion_reason', 30)->nullable()->after('deleted_by');
            $table->text('deletion_note')->nullable()->after('deletion_reason');
            $table->foreign('deleted_by')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kartu_keluarga', function (Blueprint $table): void {
            $table->dropForeign(['deleted_by']);
            $table->dropColumn(['deleted_by', 'deletion_reason', 'deletion_note']);
        });
    }
};
