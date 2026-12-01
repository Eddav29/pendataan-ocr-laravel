<?php

declare(strict_types=1);

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Enums\StatusLayanan;
use App\Models\LayananAdministrasi;
use App\Models\Penduduk;
use App\Models\PengajuanLayanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function buatWargaLayanan(): array
{
    $penduduk = Penduduk::factory()->create();
    $warga = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $penduduk->id_penduduk,
    ]);

    return [$warga, $penduduk];
}

test('warga dapat melihat katalog dan membuat pengajuan layanan', function () {
    [$warga] = buatWargaLayanan();
    $layanan = LayananAdministrasi::query()->where('aktif', true)->firstOrFail();

    $this->actingAs($warga)
        ->get(route('warga.layanan.index'))
        ->assertOk()
        ->assertSee($layanan->nama);

    Storage::fake('identitas');

    $this->actingAs($warga)
        ->post(route('warga.layanan.store', $layanan), [
            'keperluan' => 'Keperluan administrasi surat pengantar',
            'keterangan' => 'Untuk keperluan warga',
            'dokumen' => [
                UploadedFile::fake()->create('pendukung.pdf', 100, 'application/pdf'),
            ],
        ])
        ->assertRedirect();

    $pengajuan = PengajuanLayanan::query()->where('id_pemohon', $warga->id_user)->firstOrFail();

    expect($pengajuan->status)->toBe(StatusLayanan::Pending);
    expect($pengajuan->kode_pengajuan)->toStartWith('ADM-');
    expect($pengajuan->dokumen()->count())->toBe(1);
});

test('warga tidak dapat melihat atau merevisi pengajuan warga lain', function () {
    [$warga] = buatWargaLayanan();
    [$wargaLain] = buatWargaLayanan();
    $layanan = LayananAdministrasi::query()->where('aktif', true)->firstOrFail();

    $pengajuan = PengajuanLayanan::create([
        'kode_pengajuan' => 'ADM-2026-00001',
        'id_layanan' => $layanan->id_layanan,
        'id_pemohon' => $warga->id_user,
        'id_penduduk' => $warga->id_penduduk,
        'status' => StatusLayanan::Revisi,
        'data_pengajuan' => ['keperluan' => 'Keperluan lama', 'keterangan' => null],
        'tanggal_pengajuan' => now(),
    ]);

    $this->actingAs($wargaLain)
        ->get(route('warga.layanan.show', $pengajuan))
        ->assertForbidden();

    $this->actingAs($wargaLain)
        ->post(route('warga.layanan.revisi', $pengajuan), [
            'keperluan' => 'Diubah warga lain',
        ])
        ->assertForbidden();
});

test('ketua rt dapat memproses merevisi menolak dan menyelesaikan pengajuan', function () {
    [$warga] = buatWargaLayanan();
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
    $layanan = LayananAdministrasi::query()->where('aktif', true)->firstOrFail();

    $pengajuan = PengajuanLayanan::create([
        'kode_pengajuan' => 'ADM-2026-00002',
        'id_layanan' => $layanan->id_layanan,
        'id_pemohon' => $warga->id_user,
        'id_penduduk' => $warga->id_penduduk,
        'status' => StatusLayanan::Pending,
        'data_pengajuan' => ['keperluan' => 'Surat pengantar', 'keterangan' => null],
        'tanggal_pengajuan' => now(),
    ]);

    $this->actingAs($ketua)
        ->get(route('ketua-rt.layanan.index'))
        ->assertOk()
        ->assertSee($pengajuan->kode_pengajuan);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.layanan.proses', $pengajuan))
        ->assertRedirect();
    expect($pengajuan->fresh()->status)->toBe(StatusLayanan::Diproses);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.layanan.revisi', $pengajuan), [
            'catatan_revisi' => 'Lengkapi tujuan pengajuan.',
        ])
        ->assertRedirect();
    expect($pengajuan->fresh()->status)->toBe(StatusLayanan::Revisi);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.layanan.selesai', $pengajuan))
        ->assertStatus(422);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.layanan.tolak', $pengajuan), [
            'alasan_penolakan' => 'Dokumen pendukung tidak sesuai.',
        ])
        ->assertRedirect();
    expect($pengajuan->fresh()->status)->toBe(StatusLayanan::Ditolak);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.layanan.proses', $pengajuan))
        ->assertStatus(422);
});

test('warga dapat mengirim revisi dan dokumen keluaran hanya dapat diunduh setelah selesai', function () {
    [$warga] = buatWargaLayanan();
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
    $layanan = LayananAdministrasi::query()->where('aktif', true)->firstOrFail();

    $pengajuan = PengajuanLayanan::create([
        'kode_pengajuan' => 'ADM-2026-00003',
        'id_layanan' => $layanan->id_layanan,
        'id_pemohon' => $warga->id_user,
        'id_penduduk' => $warga->id_penduduk,
        'status' => StatusLayanan::Revisi,
        'catatan_revisi' => 'Perbaiki keperluan.',
        'data_pengajuan' => ['keperluan' => 'Keperluan lama', 'keterangan' => null],
        'tanggal_pengajuan' => now(),
    ]);

    $this->actingAs($warga)
        ->post(route('warga.layanan.revisi', $pengajuan), [
            'keperluan' => 'Keperluan diperbaiki',
            'keterangan' => 'Informasi tambahan',
            'dokumen' => [
                UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf'),
            ],
        ])
        ->assertRedirect();
    expect($pengajuan->fresh()->status)->toBe(StatusLayanan::Pending);
    expect($pengajuan->dokumen()->where('jenis', 'pendukung')->count())->toBe(1);

    $this->actingAs($ketua)
        ->post(route('ketua-rt.layanan.proses', $pengajuan))
        ->assertRedirect();

    Storage::fake('identitas');

    $this->actingAs($ketua)
        ->post(route('ketua-rt.layanan.selesai', $pengajuan), [
            'catatan_penyelesaian' => 'Surat telah selesai.',
            'dokumen_keluaran' => UploadedFile::fake()->create('surat-pengantar.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($pengajuan->fresh()->status)->toBe(StatusLayanan::Selesai);
    $dokumen = $pengajuan->fresh()->dokumen()->where('jenis', 'keluaran')->firstOrFail();

    $this->actingAs($warga)
        ->get(route('warga.layanan.dokumen', [$pengajuan->id_pengajuan_layanan, $dokumen->id_dokumen_layanan]))
        ->assertOk();

    $pendudukLain = Penduduk::factory()->create();
    $wargaLain = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $pendudukLain->id_penduduk,
    ]);
    $response = $this->actingAs($wargaLain)
        ->withSession(['wajib_ganti_kata_sandi' => false])
        ->get(route('warga.layanan.dokumen', [$pengajuan->id_pengajuan_layanan, $dokumen->id_dokumen_layanan]));
    $response->assertForbidden();
});
