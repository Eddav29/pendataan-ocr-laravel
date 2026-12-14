<?php

declare(strict_types=1);

use App\Enums\JenisKelamin;
use App\Enums\StatusAkun;
use App\Enums\StatusHunian;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\DataTable\Penduduk\PendudukQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ketuaRtUntukDataTable(): User
{
    return User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
}

test('data penduduk dapat dicari berdasarkan nama dan nomor KK dengan masking identitas', function () {
    $kk = KartuKeluarga::factory()->create(['nomor_kk' => '9900000000000001']);
    Penduduk::factory()->create([
        'id_kk' => $kk->id_kk,
        'nama_lengkap' => 'Warga Sintetis Utama',
        'nik' => '9000000000000001',
    ]);
    Penduduk::factory()->create(['nama_lengkap' => 'Warga Sintetis Lain']);

    $query = app(PendudukQuery::class)->build(['cari' => '990000000000000']);
    expect($query->count())->toBe(1);

    $response = $this->actingAs(ketuaRtUntukDataTable())
        ->get(route('ketua-rt.dashboard', ['bagian' => 'penduduk', 'cari' => '990000000000000']));

    $response->assertOk()
        ->assertSee('Warga Sintetis Utama')
        ->assertSee('9900************')
        ->assertDontSee('9000000000000001')
        ->assertDontSee('Warga Sintetis Lain');
});

test('data penduduk menerapkan kombinasi filter dan tanggal pendataan', function () {
    $target = Penduduk::factory()->create([
        'nama_lengkap' => 'Penduduk Filter Cocok',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'status_hunian' => StatusHunian::Kos,
        'role_kk' => null,
        'created_at' => '2026-01-15 10:00:00',
    ]);
    Penduduk::factory()->create([
        'nama_lengkap' => 'Penduduk Filter Tidak Cocok',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'status_hunian' => StatusHunian::Tetap,
        'created_at' => '2026-02-15 10:00:00',
    ]);

    $this->actingAs(ketuaRtUntukDataTable())
        ->get(route('ketua-rt.dashboard', [
            'bagian' => 'penduduk',
            'jenis_kelamin' => JenisKelamin::Perempuan->value,
            'status_hunian' => StatusHunian::Kos->value,
            'status_kk' => '',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_akhir' => '2026-01-31',
        ]))
        ->assertOk()
        ->assertSee($target->nama_lengkap)
        ->assertDontSee('Penduduk Filter Tidak Cocok');
});

test('DataTable Penduduk mengurutkan pembaruan terbaru lebih dahulu secara default', function () {
    $lama = Penduduk::factory()->create(['nama_lengkap' => 'Penduduk Lama Sintetis']);
    $baru = Penduduk::factory()->create(['nama_lengkap' => 'Penduduk Baru Sintetis']);

    $lama->forceFill(['updated_at' => '2026-01-01 10:00:00'])->saveQuietly();
    $baru->forceFill(['updated_at' => '2026-02-01 10:00:00'])->saveQuietly();

    $this->actingAs(ketuaRtUntukDataTable())
        ->getJson(route('ketua-rt.penduduk.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
        ->assertOk()
        ->assertJsonPath('data.0.nama', 'Penduduk Baru Sintetis');
});

test('parameter sorting yang tidak diizinkan ditolak', function () {
    $this->actingAs(ketuaRtUntukDataTable())
        ->get(route('ketua-rt.dashboard', ['bagian' => 'penduduk', 'sort' => 'nik']))
        ->assertRedirect()
        ->assertSessionHasErrors('sort');
});

test('export penduduk hanya mengeluarkan field yang sudah dimasking', function () {
    $penduduk = Penduduk::factory()->create([
        'nik' => '9000000000000002',
        'nama_lengkap' => 'Penduduk Export Sintetis',
    ]);

    $response = $this->actingAs(ketuaRtUntukDataTable())
        ->get(route('ketua-rt.penduduk.export', ['ids' => [$penduduk->id_penduduk]]));

    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($response->streamedContent())
        ->toContain('Penduduk Export Sintetis')
        ->toContain('9000************')
        ->not->toContain('9000000000000002');
});

test('export penduduk menetralkan nilai yang dapat dianggap formula spreadsheet', function () {
    $penduduk = Penduduk::factory()->create([
        'nama_lengkap' => '=HYPERLINK("https://contoh.invalid")',
    ]);

    $response = $this->actingAs(ketuaRtUntukDataTable())
        ->get(route('ketua-rt.penduduk.export', ['ids' => [$penduduk->id_penduduk]]));

    expect($response->streamedContent())
        ->toContain("'=HYPERLINK(")
        ->not->toContain('"=HYPERLINK(');
});
