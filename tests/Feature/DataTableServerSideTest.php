<?php

declare(strict_types=1);

use App\Enums\StatusAkun;
use App\Models\User;

function ketuaRtUntukServerSide(): User
{
    return User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
}

it('mengembalikan kontrak DataTables untuk seluruh tabel administratif', function (string $route) {
    $response = $this->actingAs(ketuaRtUntukServerSide())
        ->getJson(route($route, ['draw' => 2, 'start' => 0, 'length' => 10]));

    $response->assertOk()->assertJsonStructure([
        'draw', 'recordsTotal', 'recordsFiltered', 'data',
    ])->assertJsonPath('draw', 2);
})->with([
    'ketua-rt.penduduk.data',
    'ketua-rt.kk.data',
    'ketua-rt.pengajuan.data',
    'ketua-rt.layanan.data',
]);

it('menolak sorting yang tidak masuk whitelist DataTables', function (string $route) {
    $this->actingAs(ketuaRtUntukServerSide())
        ->getJson(route($route, ['sort' => 'nik']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sort');
})->with([
    'ketua-rt.penduduk.data',
    'ketua-rt.kk.data',
    'ketua-rt.pengajuan.data',
    'ketua-rt.layanan.data',
]);
