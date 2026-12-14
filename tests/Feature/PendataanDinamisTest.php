<?php

declare(strict_types=1);

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\DataUsulan;
use App\Models\KartuKeluarga;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('mahasiswa kos dapat mengirim KTM tanpa NIK dan tanpa KK', function () {
    $alamat = Wilayah::factory()->create();

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kos',
            'kategori_penghuni' => 'Mahasiswa',
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kos',
            'kategori_penghuni' => 'Mahasiswa',
            'jenis_dokumen' => 'KTM',
            'nim' => '2341760091',
            'nama_lengkap' => 'Mahasiswa Polinema',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '2004-01-02',
            'jenis_kelamin' => 'Perempuan',
            'status_perkawinan' => 'Belum Kawin',
            'kampus' => 'Politeknik Negeri Malang',
            'program_studi' => 'Teknik Informatika',
            'keterangan_kamar' => 'Kamar 12',
            'email' => 'mahasiswa.ktm@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertRedirect();

    $pengajuan = PengajuanPendataan::query()->firstOrFail();
    $usulan = DataUsulan::query()->where('id_pengajuan', $pengajuan->id_pengajuan)->firstOrFail();

    expect($pengajuan->status)->toBe(StatusPengajuan::Pending);
    expect($pengajuan->id_kk_target)->toBeNull();
    expect($usulan->nik)->toBeNull();
    expect($usulan->nim)->toBe('2341760091');
    expect($usulan->status_hunian->value)->toBe('Kos');
    expect($usulan->kategori_penghuni->value)->toBe('Mahasiswa');
    expect($usulan->kk_tujuan)->toBeNull();
});

test('pengajuan aktif menolak nomor SIM yang sama setelah normalisasi', function () {
    $alamat = Wilayah::factory()->create();
    $data = [
        'id_wilayah' => $alamat->id_wilayah,
        'status_hunian' => 'Kontrak',
        'kategori_penghuni' => 'Pekerja',
        'jenis_dokumen' => 'SIM',
        'nomor_sim' => 'SIM-123 456',
        'nama_lengkap' => 'Pekerja Pertama',
        'tempat_lahir' => 'Malang',
        'tanggal_lahir' => '1995-03-04',
        'jenis_kelamin' => 'Laki-laki',
        'status_perkawinan' => 'Kawin',
        'email' => 'sim.pertama@example.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ];

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kontrak',
            'kategori_penghuni' => 'Pekerja',
        ],
    ])->post(route('pendataan-otomatis.kirim'), $data)->assertRedirect();

    $data['nomor_sim'] = 'sim123456';
    $data['email'] = 'sim.kedua@example.test';

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kontrak',
            'kategori_penghuni' => 'Pekerja',
        ],
    ])->post(route('pendataan-otomatis.kirim'), $data)
        ->assertSessionHasErrors('aturan');

    expect(PengajuanPendataan::query()->count())->toBe(1);
});

test('nomor dokumen dari pengajuan ditolak dapat diajukan kembali', function () {
    $alamat = Wilayah::factory()->create();
    $user = User::factory()->create();
    $pengajuan = PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
        'status' => StatusPengajuan::Ditolak,
        'tanggal_pengajuan' => now(),
        'id_user' => $user->id_user,
    ]);
    DataUsulan::create([
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'nim' => '2341760091',
    ]);

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kos',
            'kategori_penghuni' => 'Mahasiswa',
        ],
    ])->post(route('pendataan-otomatis.kirim'), [
        'id_wilayah' => $alamat->id_wilayah,
        'status_hunian' => 'Kos',
        'kategori_penghuni' => 'Mahasiswa',
        'jenis_dokumen' => 'KTM',
        'nim' => '2341760091',
        'nama_lengkap' => 'Mahasiswa Baru',
        'tempat_lahir' => 'Malang',
        'tanggal_lahir' => '2004-01-02',
        'jenis_kelamin' => 'Perempuan',
        'status_perkawinan' => 'Belum Kawin',
        'kampus' => 'Polinema',
        'email' => 'ktm.resubmit@example.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect();

    expect(PengajuanPendataan::query()->where('status', StatusPengajuan::Pending)->count())->toBe(1);
});

test('pekerja kontrak dapat menggunakan SIM tanpa NIK', function () {
    $alamat = Wilayah::factory()->create();

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kontrak',
            'kategori_penghuni' => 'Pekerja',
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kontrak',
            'kategori_penghuni' => 'Pekerja',
            'jenis_dokumen' => 'SIM',
            'nomor_sim' => '123456789',
            'nama_lengkap' => 'Pekerja Kontrak',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '1995-03-04',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Teknisi',
            'organisasi_perusahaan' => 'CV Contoh',
            'keterangan_kamar' => 'Rumah nomor 8',
            'email' => 'pekerja.sim@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertRedirect();

    $usulan = DataUsulan::query()->firstOrFail();
    expect($usulan->nik)->toBeNull();
    expect($usulan->nomor_sim)->toBe('123456789');
    expect($usulan->status_hunian->value)->toBe('Kontrak');
    expect($usulan->kategori_penghuni->value)->toBe('Pekerja');
});

test('alamat KTP disimpan terpisah dari alamat domisili', function () {
    $alamat = Wilayah::factory()->create();

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'baru',
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'baru',
            'nomor_kk' => '1234567890123456',
            'role_kk' => 'KepalaKeluarga',
            'jenis_dokumen' => 'KTP',
            'nik' => '3507123456789012',
            'nama_lengkap' => 'Warga KTP',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Kawin',
            'alamat_lengkap' => 'Alamat domisili saat ini',
            'alamat_ktp_sumber' => 'Jl. Melati No. 10',
            'rt' => '003',
            'rw' => '006',
            'kelurahan_desa' => 'Jatimulyo',
            'kecamatan' => 'Lowokwaru',
            'kabupaten_kota' => 'Malang',
            'provinsi' => 'Jawa Timur',
            'email' => 'warga.ktp.address@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertRedirect();

    $usulan = DataUsulan::query()->firstOrFail();
    expect($usulan->alamat_lengkap)->toBe('Alamat domisili saat ini');
    expect($usulan->alamat_kartu)->toBe(
        'Jl. Melati No. 10, RT 003/RW 006, Kelurahan Jatimulyo, Kecamatan Lowokwaru, Kota Malang, Provinsi Jawa Timur',
    );
});

test('KTP tetap memerlukan NIK dan KTM diterima untuk kategori pekerja', function () {
    $alamat = Wilayah::factory()->create();

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'baru',
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'baru',
            'nomor_kk' => '1234567890123456',
            'role_kk' => 'KepalaKeluarga',
            'jenis_dokumen' => 'KTP',
            'nama_lengkap' => 'Warga Tetap',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Kawin',
            'email' => 'warga.ktp@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertSessionHasErrors('nik');

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kos',
            'kategori_penghuni' => 'Pekerja',
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kos',
            'kategori_penghuni' => 'Pekerja',
            'jenis_dokumen' => 'KTM',
            'nim' => '2341760091',
            'nama_lengkap' => 'Dokumen Salah',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '2000-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Belum Kawin',
            'email' => 'dokumen.salah@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertRedirect();

    expect(DataUsulan::query()->firstOrFail()->nim)->toBe('2341760091');
});

test('anggota KK tetap memakai default identitas dan menyimpan pekerjaan', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'existing',
            'id_kk' => $kk->id_kk,
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'existing',
            'id_kk' => $kk->id_kk,
            'role_kk' => 'Anggota',
            'jenis_dokumen' => 'SIM',
            'nomor_sim' => 'SIM-ANGGOTA-001',
            'nama_lengkap' => 'Anggota Uji KK',
            'tempat_lahir' => 'Kota Uji',
            'tanggal_lahir' => '1995-03-04',
            'jenis_kelamin' => 'Laki-laki',
            'pekerjaan' => 'Teknisi jaringan',
            'email' => 'anggota.kk.sim@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertRedirect();

    $pengajuan = PengajuanPendataan::query()->firstOrFail();
    $usulan = DataUsulan::query()->where('id_pengajuan', $pengajuan->id_pengajuan)->firstOrFail();

    expect($pengajuan->jenis_pengajuan)->toBe(JenisPengajuan::TambahAnggota);
    expect($usulan->status_perkawinan_usulan->value)->toBe('Belum Kawin');
    expect($usulan->kewarganegaraan)->toBe('WNI');
    expect($usulan->golongan_darah)->toBe('-');
    expect($usulan->pekerjaan)->toBe('Teknisi jaringan');
});

test('pekerjaan tampil untuk kepala keluarga pada form identitas', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'existing',
            'id_kk' => $kk->id_kk,
            'konfirmasi' => true,
        ],
    ])
        ->get(route('pendataan-otomatis.create'))
        ->assertOk()
        ->assertSee('name="pekerjaan"', false)
        ->assertDontSee('id="field-pekerjaan" data-kategori="" hidden', false)
        ->assertDontSee('name="nomor_dokumen"', false);
});

test('wizard pendataan dapat kembali dan membersihkan state langkah berikutnya', function () {
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'existing',
            'id_kk' => $kk->id_kk,
            'konfirmasi' => true,
        ],
    ])
        ->post(route('pendataan-otomatis.kembali-status-hunian'))
        ->assertRedirect(route('pendataan-otomatis.create'))
        ->assertSessionHas('pendataan_otomatis.id_wilayah', $alamat->id_wilayah)
        ->assertSessionMissing('pendataan_otomatis.status_hunian');

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'existing',
            'id_kk' => $kk->id_kk,
            'konfirmasi' => true,
        ],
    ])
        ->post(route('pendataan-otomatis.kembali-kk'))
        ->assertRedirect(route('pendataan-otomatis.create'))
        ->assertSessionHas('pendataan_otomatis.status_hunian', 'Tetap')
        ->assertSessionMissing('pendataan_otomatis.pilihan_kk');

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Tetap',
            'pilihan_kk' => 'existing',
            'id_kk' => $kk->id_kk,
            'konfirmasi' => true,
        ],
    ])
        ->post(route('pendataan-otomatis.kembali-konfirmasi'))
        ->assertRedirect(route('pendataan-otomatis.create'))
        ->assertSessionHas('pendataan_otomatis.pilihan_kk', 'existing')
        ->assertSessionMissing('pendataan_otomatis.konfirmasi');
});

test('mahasiswa kos dapat menggunakan SIM tanpa menyimpan data akademik', function () {
    $alamat = Wilayah::factory()->create();

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kos',
            'kategori_penghuni' => 'Mahasiswa',
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kos',
            'kategori_penghuni' => 'Mahasiswa',
            'jenis_dokumen' => 'SIM',
            'nomor_sim' => 'SIM-MHS-001',
            'nama_lengkap' => 'Mahasiswa Pakai SIM',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '2004-01-02',
            'jenis_kelamin' => 'Perempuan',
            'status_perkawinan' => 'Belum Kawin',
            'kampus' => 'Politeknik Negeri Malang',
            'program_studi' => 'Teknik Informatika',
            'nim' => '2341760099',
            'keterangan_kamar' => 'Kamar 3',
            'email' => 'mahasiswa.sim@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertRedirect();

    $usulan = DataUsulan::query()->firstOrFail();

    expect($usulan->nomor_sim)->toBe('SIM-MHS-001')
        ->and($usulan->kategori_penghuni->value)->toBe('Mahasiswa')
        ->and($usulan->nim)->toBeNull()
        ->and($usulan->kampus)->toBeNull()
        ->and($usulan->program_studi)->toBeNull();
});

test('pekerja kontrak dapat menggunakan KTM', function () {
    $alamat = Wilayah::factory()->create();

    $this->withSession([
        'pendataan_otomatis' => [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kontrak',
            'kategori_penghuni' => 'Pekerja',
        ],
    ])
        ->post(route('pendataan-otomatis.kirim'), [
            'id_wilayah' => $alamat->id_wilayah,
            'status_hunian' => 'Kontrak',
            'kategori_penghuni' => 'Pekerja',
            'jenis_dokumen' => 'KTM',
            'nim' => '2341760100',
            'nama_lengkap' => 'Pekerja Pakai KTM',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '1995-03-04',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Teknisi',
            'organisasi_perusahaan' => 'CV Contoh',
            'keterangan_kamar' => 'Rumah nomor 8',
            'email' => 'pekerja.ktm@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
        ->assertRedirect();

    $usulan = DataUsulan::query()->firstOrFail();

    expect($usulan->nim)->toBe('2341760100')
        ->and($usulan->kategori_penghuni->value)->toBe('Pekerja')
        ->and($usulan->nomor_sim)->toBeNull();
});
