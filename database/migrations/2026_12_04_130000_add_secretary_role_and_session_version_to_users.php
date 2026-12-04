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
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('session_version')->default(0);
        });

        DB::statement('ALTER TABLE users DROP CHECK chk_users_role_user');
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role_user CHECK (role_user IN ('Warga','KetuaRT','Sekretaris'))");
    }

    public function down(): void
    {
        if (DB::table('users')->where('role_user', 'Sekretaris')->exists()) {
            throw new RuntimeException('Role Sekretaris masih digunakan dan tidak dapat dihapus.');
        }

        DB::statement('ALTER TABLE users DROP CHECK chk_users_role_user');
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role_user CHECK (role_user IN ('Warga','KetuaRT'))");

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('session_version');
        });
    }
};
