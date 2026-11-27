<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('nama', 150);
            $table->string('email', 191)->unique();
            $table->string('password_hash', 255);
            $table->string('role_user', 10);
            $table->unsignedTinyInteger('status_aktif')->default(2);
            $table->unsignedBigInteger('id_penduduk')->nullable()->unique();
            $table->timestamps();

            $table->foreign('id_penduduk')->references('id_penduduk')->on('penduduk')->nullOnDelete();
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role_user CHECK (role_user IN ('Warga','KetuaRT'))");
        DB::statement('ALTER TABLE users ADD CONSTRAINT chk_users_status_aktif CHECK (status_aktif BETWEEN 0 AND 3)');
    }

    public function down(): void {}
};
