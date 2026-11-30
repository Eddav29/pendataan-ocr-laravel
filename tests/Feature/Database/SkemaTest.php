<?php

use App\Enums\JenisPengajuan;
use App\Enums\StatusAkun;
use App\Enums\StatusHunian;
use App\Enums\StatusPengajuan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PengajuanPendataan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('schema contains only the approved tables', function () {
    $tables = collect(DB::select('SHOW TABLES'))
        ->map(fn (object $row) => array_values((array) $row)[0])
        ->sort()
        ->values()
        ->all();

    expect($tables)->toContain(
        'wilayah',
        'kartu_keluarga',
        'penduduk',
        'users',
        'pengajuan_pendataan',
        'data_usulan',
        'dokumen_identitas',
        'log_aktivitas',
        'password_reset_tokens',
        'jobs',
        'failed_jobs',
        'migrations',
    );
    expect($tables)->not->toContain('sessions', 'cache', 'cache_locks', 'job_batches');
});

test('penduduk nik remains unique after soft deletion', function () {
    $penduduk = Penduduk::factory()->create(['nik' => '1234567890123456']);
    $penduduk->delete();

    try {
        Penduduk::factory()->create(['nik' => '1234567890123456']);
        $this->fail('Duplicate NIK was accepted.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }
});

test('nullable unique columns allow null and reject duplicates', function () {
    DB::table('kartu_keluarga')->insert([
        ['nomor_kk' => null, 'id_wilayah' => Wilayah::factory()->create()->id_wilayah, 'created_at' => now(), 'updated_at' => now()],
        ['nomor_kk' => null, 'id_wilayah' => Wilayah::factory()->create()->id_wilayah, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $wilayah = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['nomor_kk' => '1234567890123456', 'id_wilayah' => $wilayah->id_wilayah]);

    try {
        KartuKeluarga::factory()->create(['nomor_kk' => '1234567890123456', 'id_wilayah' => $wilayah->id_wilayah]);
        $this->fail('Duplicate nomor_kk was accepted.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }

    expect($kk)->not->toBeNull();
});

test('nik aktif allows null and rejects duplicates', function () {
    $user = User::factory()->create();

    PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
        'status' => StatusPengajuan::Pending,
        'tanggal_pengajuan' => now(),
        'id_user' => $user->id_user,
        'nik_aktif' => null,
    ]);
    PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
        'status' => StatusPengajuan::Pending,
        'tanggal_pengajuan' => now(),
        'id_user' => $user->id_user,
        'nik_aktif' => null,
    ]);

    PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
        'status' => StatusPengajuan::Pending,
        'tanggal_pengajuan' => now(),
        'id_user' => $user->id_user,
        'nik_aktif' => '1234567890123456',
    ]);

    try {
        PengajuanPendataan::create([
            'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
            'status' => StatusPengajuan::Pending,
            'tanggal_pengajuan' => now(),
            'id_user' => $user->id_user,
            'nik_aktif' => '1234567890123456',
        ]);
        $this->fail('Duplicate nik_aktif was accepted.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }
});

test('enum checks reject invalid values', function () {
    $assertRejected = function (string $table, array $values): void {
        try {
            DB::table($table)->insert($values);
            throw new RuntimeException("Invalid {$table} value was accepted.");
        } catch (QueryException) {
            expect(true)->toBeTrue();
        }
    };

    $assertRejected('users', [
        'nama' => 'Invalid', 'email' => 'invalid@example.test', 'password_hash' => 'hash',
        'role_user' => 'Invalid', 'status_aktif' => 1,
    ]);
    $assertRejected('users', [
        'nama' => 'Invalid', 'email' => 'invalid-status@example.test', 'password_hash' => 'hash',
        'role_user' => 'Warga', 'status_aktif' => 4,
    ]);
    $wilayah = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $wilayah->id_wilayah]);
    $assertRejected('penduduk', [
        'nik' => '1111111111111111', 'nama_lengkap' => 'X', 'tempat_lahir' => 'Y',
        'tanggal_lahir' => '2000-01-01', 'jenis_kelamin' => 'Invalid',
        'status_perkawinan' => 'Belum Kawin', 'status_hunian' => 'Warga',
        'role_kk' => 'Anggota', 'id_kk' => $kk->id_kk,
    ]);
    $assertRejected('penduduk', [
        'nik' => '1111111111111112', 'nama_lengkap' => 'X', 'tempat_lahir' => 'Y',
        'tanggal_lahir' => '2000-01-01', 'jenis_kelamin' => 'Laki-laki',
        'status_perkawinan' => 'Invalid', 'status_hunian' => 'Warga',
        'role_kk' => 'Anggota', 'id_kk' => $kk->id_kk,
    ]);
    $assertRejected('penduduk', [
        'nik' => '1111111111111113', 'nama_lengkap' => 'X', 'tempat_lahir' => 'Y',
        'tanggal_lahir' => '2000-01-01', 'jenis_kelamin' => 'Laki-laki',
        'status_perkawinan' => 'Belum Kawin', 'status_hunian' => 'Invalid',
        'role_kk' => 'Anggota', 'id_kk' => $kk->id_kk,
    ]);
    $assertRejected('penduduk', [
        'nik' => '1111111111111114', 'nama_lengkap' => 'X', 'tempat_lahir' => 'Y',
        'tanggal_lahir' => '2000-01-01', 'jenis_kelamin' => 'Laki-laki',
        'status_perkawinan' => 'Belum Kawin', 'status_hunian' => 'Warga',
        'role_kk' => 'Invalid', 'id_kk' => $kk->id_kk,
    ]);

    $user = User::factory()->create();
    $pengajuanId = DB::table('pengajuan_pendataan')->insertGetId([
        'jenis_pengajuan' => 'Lainnya', 'status' => 'Pending',
        'tanggal_pengajuan' => now(), 'id_user' => $user->id_user,
    ]);
    $assertRejected('pengajuan_pendataan', [
        'jenis_pengajuan' => 'Invalid', 'status' => 'Pending',
        'tanggal_pengajuan' => now(), 'id_user' => $user->id_user,
    ]);
    $assertRejected('pengajuan_pendataan', [
        'jenis_pengajuan' => 'Lainnya', 'status' => 'Invalid',
        'tanggal_pengajuan' => now(), 'id_user' => $user->id_user,
    ]);
    $assertRejected('dokumen_identitas', [
        'id_pengajuan' => $pengajuanId, 'jenis_dokumen' => 'Invalid',
        'lokasi_berkas' => 'identitas/invalid.pdf', 'waktu_unggah' => now(),
    ]);
    $assertRejected('log_aktivitas', [
        'nama_aktor' => 'SISTEM', 'kategori' => 'Invalid', 'aksi' => 'test',
        'created_at' => now(),
    ]);
    $dataUsulanIds = [$pengajuanId];
    foreach (range(1, 3) as $_) {
        $dataUsulanIds[] = DB::table('pengajuan_pendataan')->insertGetId([
            'jenis_pengajuan' => 'PendataanAwal', 'status' => 'Pending',
            'tanggal_pengajuan' => now(), 'id_user' => $user->id_user,
        ]);
    }
    $assertRejected('data_usulan', ['id_pengajuan' => $dataUsulanIds[0], 'jenis_kelamin_usulan' => 'Invalid']);
    $assertRejected('data_usulan', ['id_pengajuan' => $dataUsulanIds[1], 'status_perkawinan_usulan' => 'Invalid']);
    $assertRejected('data_usulan', ['id_pengajuan' => $dataUsulanIds[2], 'status_hunian' => 'Invalid']);
    $assertRejected('data_usulan', ['id_pengajuan' => $dataUsulanIds[3], 'role_kk_usulan' => 'Invalid']);
});

test('foreign key actions protect and cascade related records', function () {
    $penduduk = Penduduk::factory()->create();
    $user = User::factory()->create(['id_penduduk' => $penduduk->id_penduduk]);
    $penduduk->forceDelete();
    $user->refresh();
    expect($user->id_penduduk)->toBeNull();

    $kkOwner = Penduduk::factory()->create();
    try {
        $kkOwner->kartuKeluarga->forceDelete();
        $this->fail('Deleting a kartu keluarga with members was accepted.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }

    $pengajuan = PengajuanPendataan::create([
        'jenis_pengajuan' => JenisPengajuan::PendataanAwal,
        'status' => StatusPengajuan::Pending,
        'tanggal_pengajuan' => now(),
        'id_user' => $user->id_user,
    ]);
    DB::table('data_usulan')->insert(['id_pengajuan' => $pengajuan->id_pengajuan]);
    DB::table('dokumen_identitas')->insert([
        'id_pengajuan' => $pengajuan->id_pengajuan,
        'jenis_dokumen' => 'KTP',
        'lokasi_berkas' => 'identitas/contoh.pdf',
        'waktu_unggah' => now(),
    ]);
    $pengajuan->delete();
    expect(Schema::hasTable('data_usulan'))->toBeTrue();
    expect(DB::table('data_usulan')->where('id_pengajuan', $pengajuan->id_pengajuan)->exists())->toBeFalse();
    expect(DB::table('dokumen_identitas')->where('id_pengajuan', $pengajuan->id_pengajuan)->exists())->toBeFalse();
});

test('soft deleted penduduk is included only by with trashed', function () {
    $penduduk = Penduduk::factory()->create();
    $penduduk->delete();

    expect(Penduduk::withTrashed()->find($penduduk->id_penduduk))->not->toBeNull();
    expect(Penduduk::find($penduduk->id_penduduk))->toBeNull();
    expect($penduduk->fresh())->not->toBeNull();
    expect($penduduk->fresh()->deleted_at)->not->toBeNull();
});

test('user authentication uses password hash and active status', function () {
    $user = User::factory()->create([
        'email' => 'auth@example.test',
        'password_hash' => 'Password123!',
        'status_aktif' => StatusAkun::Aktif,
    ]);

    expect($user->getAuthPasswordName())->toBe('password_hash');
    expect(Hash::check('Password123!', $user->password_hash))->toBeTrue();
    expect(Auth::attempt([
        'email' => 'auth@example.test',
        'password' => 'Password123!',
        'status_aktif' => StatusAkun::Aktif,
    ]))->toBeTrue();

    Auth::logout();

    $inactive = User::factory()->create([
        'email' => 'inactive@example.test',
        'password_hash' => 'Password123!',
        'status_aktif' => StatusAkun::Nonaktif,
    ]);
    expect(Auth::attempt([
        'email' => $inactive->email,
        'password' => 'Password123!',
        'status_aktif' => StatusAkun::Aktif,
    ]))->toBeFalse();
});

test('pengajuan registration number is formatted', function () {
    $pengajuan = new PengajuanPendataan;
    $pengajuan->id_pengajuan = 1;

    expect($pengajuan->nomor_registrasi)->toBe('PND-000001');
});

test('seeders are idempotent and do not replace the admin password', function () {
    $this->seed();
    $this->seed();

    expect(Wilayah::count())->toBe(6);
    expect(User::where('email', config('pendataan.admin_email'))->count())->toBe(1);

    $admin = User::where('email', config('pendataan.admin_email'))->firstOrFail();
    $hash = $admin->password_hash;
    $this->seed();

    expect(User::where('email', config('pendataan.admin_email'))->firstOrFail()->password_hash)->toBe($hash);
});

test('all factories create valid rows', function () {
    expect(Wilayah::factory()->create())->not->toBeNull();
    expect(KartuKeluarga::factory()->create())->not->toBeNull();
    expect(Penduduk::factory()->kepalaKeluarga()->create())->not->toBeNull();
    expect(Penduduk::factory()->kontrakKos()->create())->not->toBeNull();
    expect(User::factory()->create())->not->toBeNull();
    expect(User::factory()->ketuaRt()->create())->not->toBeNull();
});

test('pendataan filters kartu keluarga by the selected address', function () {
    $warga = User::factory()->create();
    $alamatA = Wilayah::factory()->create();
    $alamatB = Wilayah::factory()->create();
    $kkA = KartuKeluarga::factory()->create(['id_wilayah' => $alamatA->id_wilayah]);
    $kkB = KartuKeluarga::factory()->create(['id_wilayah' => $alamatB->id_wilayah]);

    $response = $this->actingAs($warga)->get(route('pendataan.create', ['alamat' => $alamatA->id_wilayah]));

    $response->assertOk();
    $response->assertSee((string) $kkA->nomor_kk);
    $response->assertDontSee((string) $kkB->nomor_kk);
});

test('submission creates only a pending proposal until approval', function () {
    $warga = User::factory()->create();
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);

    $response = $this->actingAs($warga)->post(route('pendataan.store'), [
        'id_wilayah' => $alamat->id_wilayah,
        'pilihan_kk' => 'existing',
        'id_kk' => $kk->id_kk,
        'nik' => '2222222222222222',
        'nama_lengkap' => 'Warga Contoh',
        'tempat_lahir' => 'Kota Contoh',
        'tanggal_lahir' => '2000-01-02',
        'jenis_kelamin' => 'Perempuan',
        'status_perkawinan' => 'Belum Kawin',
        'status_hunian' => 'Warga',
        'role_kk' => 'Anggota',
        'golongan_darah' => 'O',
        'kewarganegaraan' => 'WNI',
    ]);

    $pengajuan = PengajuanPendataan::firstOrFail();
    $response->assertRedirect(route('pendataan.status', $pengajuan));
    expect(Penduduk::where('nik', '2222222222222222')->exists())->toBeFalse();
    expect($pengajuan->status)->toBe(StatusPengajuan::Pending);
    expect($pengajuan->dataUsulan->kk_tujuan)->toBe($kk->id_kk);
});

test('approval creates the resident and links the applicant', function () {
    $warga = User::factory()->create();
    $ketuaRt = User::factory()->ketuaRt()->create();
    $alamat = Wilayah::factory()->create();
    $kk = KartuKeluarga::factory()->create(['id_wilayah' => $alamat->id_wilayah]);

    $this->actingAs($warga)->post(route('pendataan.store'), [
        'id_wilayah' => $alamat->id_wilayah,
        'pilihan_kk' => 'existing',
        'id_kk' => $kk->id_kk,
        'nik' => '3333333333333333',
        'nama_lengkap' => 'Warga Disetujui',
        'tempat_lahir' => 'Kota Contoh',
        'tanggal_lahir' => '2001-03-04',
        'jenis_kelamin' => 'Laki-laki',
        'status_perkawinan' => 'Belum Kawin',
        'status_hunian' => 'Kos',
        'role_kk' => 'Anggota',
        'keterangan_kamar' => 'Kamar 12',
        'golongan_darah' => 'A',
        'kewarganegaraan' => 'WNI',
    ]);
    $pengajuan = PengajuanPendataan::firstOrFail();

    $this->actingAs($ketuaRt)->post(route('pendataan.approve', $pengajuan))->assertRedirect();

    $penduduk = Penduduk::where('nik', '3333333333333333')->firstOrFail();
    expect($penduduk->id_kk)->toBe($kk->id_kk);
    expect($penduduk->status_hunian)->toBe(StatusHunian::Kos);
    expect($pengajuan->fresh()->status)->toBe(StatusPengajuan::Disetujui);
    expect($warga->fresh()->id_penduduk)->toBe($penduduk->id_penduduk);
    expect($warga->fresh()->status_aktif)->toBe(StatusAkun::Aktif);
});
