<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasswordHashTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_store_the_authentication_secret_in_password_hash_only(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'password_hash'));
        $this->assertFalse(Schema::hasColumn('users', 'password'));
        $this->assertFalse(Schema::hasColumn('users', 'remember_token'));
    }

    public function test_auth_guard_validates_credentials_against_password_hash(): void
    {
        $user = User::factory()->ketuaRt()->create([
            'role_user' => RoleUser::KetuaRT,
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => 'rahasia-uji-123',
        ]);

        $this->assertTrue(Auth::validate([
            'email' => $user->email,
            'password' => 'rahasia-uji-123',
        ]));
        $this->assertFalse(Auth::validate([
            'email' => $user->email,
            'password' => 'kata-sandi-salah',
        ]));
    }

    public function test_login_rehashes_password_hash_after_bcrypt_cost_changes(): void
    {
        config(['hashing.bcrypt.rounds' => 4]);
        Hash::forgetDrivers();
        $kataSandi = 'rahasia-uji-123';
        $user = User::factory()->ketuaRt()->create([
            'status_aktif' => StatusAkun::Aktif,
            'password_hash' => Hash::make($kataSandi),
        ]);

        config(['hashing.bcrypt.rounds' => 6]);
        Hash::forgetDrivers();

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => $kataSandi,
        ])->assertRedirect(route('ketua-rt.dashboard'));

        $user->refresh();
        $hashTerbaru = (string) $user->getAuthPassword();

        $this->assertFalse(Hash::needsRehash($hashTerbaru));
        $this->assertTrue(Hash::check($kataSandi, $hashTerbaru));
    }
}
