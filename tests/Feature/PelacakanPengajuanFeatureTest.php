<?php

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\PengajuanPendataan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function buatPengajuanTerpantau(): array
{
    $user = User::factory()->create();
    $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $pengajuan = PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::TambahAnggota,
        'status' => StatusPengajuan::Pending,
        'tanggal_pengajuan' => now(),
        'id_user' => $user->id_user,
        'kode_pengajuan' => 'PD-2026-00128',
        'access_token_hash' => hash('sha256', $token),
        'access_token_expired_at' => now()->addDays(30),
    ]);

    return [$pengajuan, $token];
}

test('pelacakan publik hanya menampilkan status tanpa detail pribadi', function () {
    [$pengajuan] = buatPengajuanTerpantau();

    $this->post(route('lacak.cari'), [
        'kode_pengajuan' => $pengajuan->kode_pengajuan,
    ])
        ->assertOk()
        ->assertSee($pengajuan->kode_pengajuan)
        ->assertSee('Pending')
        ->assertSee('Buka Detail Terproteksi')
        ->assertDontSee('NIK')
        ->assertDontSee('Nama');
});

test('token yang benar membuka detail dan token salah ditolak', function () {
    [$pengajuan, $token] = buatPengajuanTerpantau();

    $this->post(route('lacak.token'), [
        'kode_pengajuan' => $pengajuan->kode_pengajuan,
        'access_token' => 'token-salah-yang-panjang-sekali',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('access_token');

    $this->post(route('lacak.token'), [
        'kode_pengajuan' => $pengajuan->kode_pengajuan,
        'access_token' => $token,
    ])
        ->assertOk()
        ->assertSee('Detail Pengajuan');
});

test('kode pelacakan yang tidak ada tidak membocorkan status', function () {
    $this->post(route('lacak.cari'), [
        'kode_pengajuan' => 'PD-2026-99999',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('kode_pengajuan');
});

test('pemohon dapat mengirim revisi hanya ketika status revisi dan token benar', function () {
    [$pengajuan, $token] = buatPengajuanTerpantau();
    $pengajuan->update([
        'status' => StatusPengajuan::Revisi,
        'catatan_revisi' => 'Perbaiki nama dan alamat.',
    ]);
    DataUsulan::create([
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'nik' => '3507123456789012',
        'nama_lengkap_usulan' => 'Nama Lama',
        'tempat_lahir_usulan' => 'Malang',
        'tanggal_lahir_usulan' => '1999-01-31',
        'jenis_kelamin_usulan' => 'Perempuan',
        'status_perkawinan_usulan' => 'Belum Kawin',
        'status_hunian' => 'Tetap',
        'alamat_lengkap' => 'Alamat lama',
    ]);

    $this->post(route('lacak.revisi'), [
        'kode_pengajuan' => $pengajuan->kode_pengajuan,
        'access_token' => $token,
        'nama_lengkap' => 'Nama Baru',
        'tempat_lahir' => 'Malang',
        'tanggal_lahir' => '1999-01-31',
        'jenis_kelamin' => 'Perempuan',
        'status_perkawinan' => 'Belum Kawin',
        'status_hunian' => 'Tetap',
        'alamat_lengkap' => 'Alamat baru',
    ])
        ->assertRedirect(route('lacak.index'))
        ->assertSessionHas('status');

    $pengajuan->refresh();
    $pengajuan->load('dataUsulan');

    $this->assertSame(StatusPengajuan::Pending, $pengajuan->status);
    $this->assertSame('Nama Baru', $pengajuan->dataUsulan->nama_lengkap_usulan);
    $this->assertDatabaseHas('revisi_pengajuan', [
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'catatan' => 'Perbaiki nama dan alamat.',
    ]);
});
