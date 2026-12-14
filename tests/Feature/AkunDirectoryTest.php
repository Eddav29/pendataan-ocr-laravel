<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\StatusAkun;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AkunDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_ketua_rt_can_open_the_account_directory_and_details(): void
    {
        $penduduk = Penduduk::factory()->create();
        $warga = User::factory()->create(['id_penduduk' => $penduduk->id_penduduk]);
        $akun = User::factory()->create();

        $this->actingAs($warga)
            ->get(route('ketua-rt.akun.index'))
            ->assertForbidden();
        $this->actingAs($warga)
            ->get(route('ketua-rt.akun.show', $akun->id_user))
            ->assertForbidden();
    }

    public function test_ketua_rt_can_search_and_filter_accounts_without_exposing_password_hash(): void
    {
        $ketua = User::factory()->ketuaRt()->create();
        $penduduk = Penduduk::factory()->create(['nama_lengkap' => 'Penduduk Direktori Sintetis']);
        $akun = User::factory()->create([
            'nama' => 'Akun Direktori Sintetis',
            'email' => 'direktori@example.test',
            'password_hash' => 'PasswordAkunUji123!',
            'status_aktif' => StatusAkun::MenungguPersetujuan,
            'id_penduduk' => $penduduk->id_penduduk,
        ]);
        User::factory()->create([
            'nama' => 'Akun Tidak Cocok',
            'email' => 'lain@example.test',
            'status_aktif' => StatusAkun::Aktif,
        ]);

        $hash = $akun->getAuthPassword();
        $this->actingAs($ketua)
            ->get(route('ketua-rt.akun.index', ['cari' => 'Penduduk Direktori', 'status' => StatusAkun::MenungguPersetujuan->value]))
            ->assertOk()
            ->assertSee('Akun Direktori Sintetis')
            ->assertSee('direktori@example.test')
            ->assertSee('Penduduk Direktori Sintetis')
            ->assertSee('Menunggu persetujuan')
            ->assertDontSee('Akun Tidak Cocok')
            ->assertDontSee('password_hash')
            ->assertDontSee($hash);
    }

    public function test_database_still_enforces_one_account_per_penduduk(): void
    {
        $penduduk = Penduduk::factory()->create();
        User::factory()->create(['id_penduduk' => $penduduk->id_penduduk]);

        $this->expectException(QueryException::class);
        User::factory()->create(['id_penduduk' => $penduduk->id_penduduk]);
    }

    public function test_account_detail_shows_edit_action_and_omits_password_hash(): void
    {
        $ketua = User::factory()->ketuaRt()->create();
        $penduduk = Penduduk::factory()->create(['nama_lengkap' => 'Penduduk Detail Sintetis']);
        $akun = User::factory()->create([
            'nama' => 'Akun Detail Sintetis',
            'email' => 'detail@example.test',
            'status_aktif' => StatusAkun::Nonaktif,
            'id_penduduk' => $penduduk->id_penduduk,
        ]);

        $this->actingAs($ketua)
            ->get(route('ketua-rt.akun.show', $akun->id_user))
            ->assertOk()
            ->assertSee('Akun Detail Sintetis')
            ->assertSee('detail@example.test')
            ->assertSee('Nonaktif')
            ->assertSee('Penduduk Detail Sintetis')
            ->assertSee('Edit akun')
            ->assertDontSee('password_hash')
            ->assertDontSee($akun->getAuthPassword());

        $this->assertTrue(Route::has('ketua-rt.akun.edit'));
        $this->assertTrue(Route::has('ketua-rt.akun.update'));
        $this->assertTrue(Route::has('ketua-rt.akun.destroy'));
        $this->assertFalse(Route::has('ketua-rt.akun.activate'));
    }
}
