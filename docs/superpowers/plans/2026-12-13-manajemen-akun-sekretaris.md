# CRUD Manajemen Akun dan Penunjukan Sekretaris — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ketua RT dapat membuat, mengubah, menonaktifkan, dan menghapus akun, serta menunjuk Sekretaris lewat pencarian penduduk.

**Architecture:** CRUD akun memakai controller + FormRequest + Blade seperti modul admin lain. Pencarian penduduk memakai satu komponen combobox JavaScript tanpa dependency, dengan dua endpoint JSON khusus Ketua RT. Role Sekretaris tetap dikelola di halaman terpisah dengan konfirmasi kata sandi.

**Tech Stack:** Laravel 13.44, PHP 8.3, Blade, Tailwind 4, JavaScript vanilla, Pest 4, MySQL 8.4.

**Spec:** `docs/superpowers/specs/2026-12-13-manajemen-akun-sekretaris-design.md`

## Global Constraints

- Jangan mengubah CRUD wilayah atau alur approval `PengajuanPendataan`.
- Role hanya `Warga`, `KetuaRT`, `Sekretaris`.
- Hard delete hanya untuk akun tanpa pengajuan/layanan sendiri.
- Minimal satu Ketua RT aktif selalu tersisa.
- Akun sendiri tidak boleh diubah role/status/penduduk/kata sandinya dan tidak boleh dihapus.
- Akun Sekretaris hanya boleh diubah nama/email dari halaman akun; aksi lain lewat Manajemen Sekretaris.
- Kata sandi tidak boleh muncul di audit, view, atau JSON.
- NIK pada hasil pencarian selalu dimask dengan `App\Support\Masker::nik()`.
- Jangan commit ke git; pengguna belum meminta commit.
- Jalankan `vendor/bin/pint --dirty --format agent` setelah mengubah PHP.
- Test memakai MySQL `pendataan_rt_test`; pastikan database test tersedia sebelum menjalankan test.

## Review Focus

- Self-lockout: mengedit role/status akun sendiri atau akun Ketua RT aktif terakhir harus ditolak.
- Akun Sekretaris: menghapus/menonaktifkan/mengubah penduduknya lewat halaman akun tidak boleh meninggalkan akun yang tidak bisa login.
- Hapus akun dengan riwayat: pelanggaran FK `restrictOnDelete` harus menjadi pesan validasi, bukan error 500.
- Endpoint pencarian: hanya Ketua RT, hanya kandidat yang sah, NIK termask, penduduk terarsip tidak muncul.
- Audit: password tidak tersimpan; perubahan role/status/penduduk/password memutus sesi lama.

---

### Task 1: Endpoint pencarian penduduk untuk form akun

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/KetuaRt/AkunController.php`
- Test: `tests/Feature/AkunManagementTest.php` (create)

**Interfaces:**
- Produces: `GET /ketua-rt/akun/cari-penduduk?q={string}&kecuali_akun={int|null}` → `{"data":[{"id":int,"label":string,"keterangan":string}]}`
- Produces: `AkunController::cariPenduduk(Request $request): JsonResponse`

- [ ] **Step 1: Write the failing test**

Buat `tests/Feature/AkunManagementTest.php` (Pest) dengan test:

```php
test('ketua rt can search residents without accounts and nik is masked', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $bebas = Penduduk::factory()->create(['nama_lengkap' => 'Siti Bebas', 'nik' => '3573011234567890']);
    $terhubung = Penduduk::factory()->create(['nama_lengkap' => 'Sudah Punya Akun']);
    User::factory()->create(['id_penduduk' => $terhubung->id_penduduk]);
    $terarsip = Penduduk::factory()->create(['nama_lengkap' => 'Penduduk Arsip']);
    $terarsip->delete();

    $response = $this->actingAs($ketua)
        ->getJson(route('ketua-rt.akun.cari-penduduk', ['q' => 'Siti']))
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.label'))->toBe('Siti Bebas')
        ->and($response->json('data.0.keterangan'))->toContain('3573************')
        ->and($response->json('data.0.keterangan'))->not->toContain('3573011234567890');

    $this->actingAs(User::factory()->create())->getJson(route('ketua-rt.akun.cari-penduduk'))->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="ketua rt can search residents without accounts"`
Expected: FAIL karena route `ketua-rt.akun.cari-penduduk` belum ada.

- [ ] **Step 3: Implement route and controller method**

Di `routes/web.php`, tambahkan **sebelum** route `/ketua-rt/akun/{idUser}`:

```php
Route::get('/ketua-rt/akun/cari-penduduk', [AkunController::class, 'cariPenduduk'])
    ->middleware('peran:KetuaRT')
    ->name('ketua-rt.akun.cari-penduduk');
```

Di `AkunController`, method memvalidasi `q` (nullable, max 100) dan `kecuali_akun` (nullable integer). Jika `mb_strlen(trim($q)) < 2`, kembalikan `['data' => []]`. Query `Penduduk` dengan eager load `kartuKeluarga:id_kk,id_wilayah` dan `kartuKeluarga.wilayah`, `whereDoesntHave('user')` atau `whereHas('user', id_user = kecuali_akun)`, cari `nama_lengkap`/`nik`, `limit(20)`, urut nama. Map ke `id`, `label` (nama), `keterangan` (`NIK {mask} · {alamat}`).

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="ketua rt can search residents without accounts"`
Expected: PASS.

---

### Task 2: Backend CRUD akun dan halaman form

**Files:**
- Create: `app/Http/Requests/KetuaRt/AkunRequest.php`
- Modify: `app/Http/Controllers/KetuaRt/AkunController.php`
- Modify: `routes/web.php`
- Create: `resources/views/ketua-rt/akun/form.blade.php`
- Test: `tests/Feature/AkunManagementTest.php`

**Interfaces:**
- Consumes: `AkunController::cariPenduduk()` dari Task 1.
- Produces: route names `ketua-rt.akun.create`, `.store`, `.edit`, `.update`, `.destroy`.
- Produces: `AkunRequest` dengan `authorize(): bool` dan `rules(): array`.

- [ ] **Step 1: Write failing tests**

Tambahkan test:

```php
test('ketua rt can create an account with hashed password and audit trail', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $penduduk = Penduduk::factory()->create();

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        'nama' => 'Akun Baru',
        'email' => 'Akun.Baru@Example.Test',
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Aktif->value,
        'id_penduduk' => $penduduk->id_penduduk,
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
    ])->assertRedirect(route('ketua-rt.akun.index'));

    $akun = User::query()->where('email', 'akun.baru@example.test')->firstOrFail();
    expect($akun->role_user)->toBe(RoleUser::Warga)
        ->and($akun->id_penduduk)->toBe($penduduk->id_penduduk)
        ->and(Hash::check('Rahasia123!', $akun->getAuthPassword()))->toBeTrue();

    $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'akun.dibuat', 'target_id' => $akun->id_user]);
});

test('account create rejects duplicate email, duplicate resident, and warga without resident', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $penduduk = Penduduk::factory()->create();
    $terpakai = Penduduk::factory()->create();
    User::factory()->create(['id_penduduk' => $terpakai->id_penduduk]);

    $dasar = [
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Aktif->value,
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
    ];

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        ...$dasar,
        'nama' => 'A', 'email' => $ketua->email, 'id_penduduk' => $penduduk->id_penduduk,
    ])->assertSessionHasErrors('email');

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        ...$dasar,
        'nama' => 'B', 'email' => 'b@example.test', 'id_penduduk' => $terpakai->id_penduduk,
    ])->assertSessionHasErrors('id_penduduk');

    $this->actingAs($ketua)->post(route('ketua-rt.akun.store'), [
        ...$dasar,
        'nama' => 'C', 'email' => 'c@example.test', 'id_penduduk' => null,
    ])->assertSessionHasErrors('id_penduduk');
});

test('update bumps session version and cannot demote or deactivate the last active ketua rt', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $warga = User::factory()->create(['id_penduduk' => Penduduk::factory()]);

    $this->actingAs($ketua)->put(route('ketua-rt.akun.update', $warga->id_user), [
        'nama' => 'Nama Baru',
        'email' => $warga->email,
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Nonaktif->value,
        'id_penduduk' => $warga->id_penduduk,
    ])->assertRedirect(route('ketua-rt.akun.index'));

    expect($warga->fresh()->nama)->toBe('Nama Baru')
        ->and($warga->fresh()->status_aktif)->toBe(StatusAkun::Nonaktif)
        ->and($warga->fresh()->session_version)->toBe(1);

    $this->actingAs($ketua)->put(route('ketua-rt.akun.update', $ketua->id_user), [
        'nama' => $ketua->nama,
        'email' => $ketua->email,
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Nonaktif->value,
    ])->assertSessionHasErrors();

    expect($ketua->fresh()->role_user)->toBe(RoleUser::KetuaRT)
        ->and($ketua->fresh()->status_aktif)->toBe(StatusAkun::Aktif);
});

test('secretary account can only change name and email from the account page', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $sekretaris = User::factory()->sekretaris()->create(['id_penduduk' => Penduduk::factory()]);

    $this->actingAs($ketua)->put(route('ketua-rt.akun.update', $sekretaris->id_user), [
        'nama' => 'Sekretaris Baru',
        'email' => $sekretaris->email,
        'role_user' => 'Warga',
        'status_aktif' => StatusAkun::Nonaktif->value,
        'id_penduduk' => null,
    ])->assertRedirect(route('ketua-rt.akun.index'));

    $segar = $sekretaris->fresh();
    expect($segar->nama)->toBe('Sekretaris Baru')
        ->and($segar->role_user)->toBe(RoleUser::Sekretaris)
        ->and($segar->status_aktif)->toBe(StatusAkun::Aktif)
        ->and($segar->id_penduduk)->not->toBeNull();

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $sekretaris->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertSessionHasErrors('akun');
});

test('delete requires the ketua rt password and rejects accounts with own submission history', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $tanpaRiwayat = User::factory()->create(['id_penduduk' => Penduduk::factory()]);
    $denganRiwayat = User::factory()->create(['id_penduduk' => Penduduk::factory()]);
    DB::table('pengajuan_pendataan')->insert([
        'id_user' => $denganRiwayat->id_user,
        'jenis_pengajuan' => 'TambahAnggota',
        'status' => 'Pending',
        'tanggal_pengajuan' => now(),
    ]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $tanpaRiwayat->id_user), [])
        ->assertSessionHasErrors('kata_sandi_saat_ini');
    $this->assertDatabaseHas('users', ['id_user' => $tanpaRiwayat->id_user]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $denganRiwayat->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertSessionHasErrors('akun');
    $this->assertDatabaseHas('users', ['id_user' => $denganRiwayat->id_user]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $ketua->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertSessionHasErrors('akun');
    $this->assertDatabaseHas('users', ['id_user' => $ketua->id_user]);

    $this->actingAs($ketua)->delete(route('ketua-rt.akun.destroy', $tanpaRiwayat->id_user), [
        'kata_sandi_saat_ini' => 'password',
    ])->assertRedirect(route('ketua-rt.akun.index'));
    $this->assertDatabaseMissing('users', ['id_user' => $tanpaRiwayat->id_user]);
    $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'akun.dihapus', 'target_id' => $tanpaRiwayat->id_user]);
});
```

Catatan: impor `Hash`, `DB`, `StatusAkun`, `RoleUser`, `Penduduk`, `User` di berkas test.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="account"`
Expected: FAIL karena route/controller belum ada.

- [ ] **Step 3: Implement FormRequest and controller**

`AkunRequest::prepareForValidation()` menormalkan email menjadi `Str::lower(trim(...))`. Rules create: `nama`, `email` unik, `role_user` in `Warga|KetuaRT`, `status_aktif` in semua `StatusAkun`, `id_penduduk` wajib untuk `Warga`, `password` `Password::defaults()` + `confirmed`. Rules update: sama, `password` nullable, `unique` mengabaikan `id_user`; `id_penduduk` wajib bila role `Warga`. `exists` penduduk memakai `whereNull('deleted_at')`.

Controller:

- `create()` mengembalikan view form dengan `akun = null`, daftar role `[Warga, KetuaRT]`, dan `statusAkun`.
- `store()` membuat user dalam transaksi, mencatat audit `akun.dibuat`.
- `edit()` memuat user; jika role Sekretaris, view hanya menampilkan nama/email.
- `update()` mengunci row. Jika target Sekretaris, validasi hanya `nama`/`email` dan jangan ubah field lain. Untuk akun non-Sekretaris: tolak perubahan role/status/penduduk/kata sandi bila target adalah aktor sendiri. Tolak jika target Ketua RT aktif dan hasil update bukan Ketua RT aktif sementara tidak ada Ketua RT aktif lain. Naikkan `session_version` bila role/status/penduduk/password berubah. Audit `akun.diperbarui`.
- `destroy()` memvalidasi `kata_sandi_saat_ini` lewat `KataSandiService`. Tolak hapus diri sendiri, Ketua RT aktif terakhir, akun Sekretaris, dan akun dengan `pengajuan_pendataan.id_user` atau `pengajuan_layanan.id_pemohon`. Hapus notifikasi milik akun lalu `delete()`, audit `akun.dihapus`.

Tambahkan route create/store/edit/update/destroy dengan middleware `peran:KetuaRT`, dan daftarkan `create` serta `cari-penduduk` sebelum route `{idUser}`.

- [ ] **Step 4: Create the form view**

`resources/views/ketua-rt/akun/form.blade.php` extends `layouts.ketua-rt`. Field: nama, email, role, status, penduduk (Task 4 memasang combobox; sementara input hidden + teks), password + confirmation. Untuk edit akun Sekretaris, tampilkan hanya nama/email + catatan bahwa role/status dikelola di Manajemen Sekretaris. Tampilkan ringkasan error dan nilai `old()`.

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --compact --filter="account"`
Expected: PASS.

---

### Task 3: UI daftar dan detail akun

**Files:**
- Modify: `resources/views/ketua-rt/akun/index.blade.php`
- Modify: `resources/views/ketua-rt/akun/show.blade.php`
- Test: `tests/Feature/AkunManagementTest.php`

**Interfaces:**
- Consumes: route names dari Task 2.

- [ ] **Step 1: Write failing view tests**

```php
test('account index shows create action and role filter for ketua rt', function () {
    $ketua = User::factory()->ketuaRt()->create();

    $this->actingAs($ketua)->get(route('ketua-rt.akun.index'))
        ->assertOk()
        ->assertSee('Tambah Akun')
        ->assertSee(route('ketua-rt.akun.create'))
        ->assertSee('name="role"', false)
        ->assertSee(route('ketua-rt.akun.edit', $ketua->id_user));
});

test('account detail shows edit and password-confirmed delete for non-secretary', function () {
    $ketua = User::factory()->ketuaRt()->create();
    $warga = User::factory()->create(['id_penduduk' => Penduduk::factory()]);
    $sekretaris = User::factory()->sekretaris()->create(['id_penduduk' => Penduduk::factory()]);

    $this->actingAs($ketua)->get(route('ketua-rt.akun.show', $warga->id_user))
        ->assertOk()
        ->assertSee(route('ketua-rt.akun.edit', $warga->id_user))
        ->assertSee('name="kata_sandi_saat_ini"', false)
        ->assertSee('action="'.route('ketua-rt.akun.destroy', $warga->id_user).'"', false);

    $this->actingAs($ketua)->get(route('ketua-rt.akun.show', $sekretaris->id_user))
        ->assertOk()
        ->assertSee('Manajemen Sekretaris')
        ->assertDontSee('action="'.route('ketua-rt.akun.destroy', $sekretaris->id_user).'"', false);
});
```

Tambahkan juga assertion bahwa akun Sekretaris tidak menampilkan tombol hapus.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="account index shows create"`
Expected: FAIL.

- [ ] **Step 3: Implement index and show changes**

Index: tambah tombol **Tambah Akun**, filter role (`Warga`, `KetuaRT`, `Sekretaris`), kolom tindakan berisi **Edit** dan tautan **Hapus** yang mengarah ke `route('ketua-rt.akun.show', $akun->id_user) . '#hapus'` (form hapus tetap di halaman detail). Perbarui copy agar tidak lagi menyebut hanya-baca.

Show: tambah tombol **Edit**, dan untuk Ketua RT tampilkan form hapus dengan input `kata_sandi_saat_ini` + tombol **Hapus akun**. Untuk akun Sekretaris tampilkan catatan bahwa pencabutan dilakukan di Manajemen Sekretaris.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter="account"`
Expected: PASS.

---

### Task 4: Komponen combobox dan pemasangan di form akun

**Files:**
- Create: `resources/js/combobox.js`
- Modify: `resources/js/app.js`
- Modify: `resources/views/ketua-rt/akun/form.blade.php`
- Test: `tests/Feature/AkunManagementTest.php`

**Interfaces:**
- Consumes: endpoint Task 1.
- Produces: elemen `[data-combobox]` dengan atribut `data-url`, input teks `[data-combobox-input]`, hidden `[data-combobox-value]`, list `[data-combobox-list]`, status `[data-combobox-status]`.
- Produces: JS menulis nilai terpilih ke hidden input dan memicu event `change`.

- [ ] **Step 1: Write failing markup test**

```php
test('account form renders combobox for resident search', function () {
    $ketua = User::factory()->ketuaRt()->create();

    $this->actingAs($ketua)->get(route('ketua-rt.akun.create'))
        ->assertOk()
        ->assertSee('data-combobox', false)
        ->assertSee(route('ketua-rt.akun.cari-penduduk'), false)
        ->assertSee('data-combobox-input', false);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="account form renders combobox"`
Expected: FAIL.

- [ ] **Step 3: Implement combobox.js**

Buat `resources/js/combobox.js` tanpa dependency. Perilaku: debounce 250 ms, minimal 2 karakter, `fetch` dengan `Accept: application/json` dan `AbortController`, render maksimal hasil dari server, klik memilih, `ArrowDown`/`ArrowUp`/`Enter`/`Escape`, klik luar menutup, status loading/kosong di `aria-live`. Import di `resources/js/app.js` dengan `import './combobox';`.

- [ ] **Step 4: Wire the form**

Ganti input penduduk sementara dengan markup combobox: input teks untuk pencarian, hidden `id_penduduk` berisi `old('id_penduduk', $akun?->id_penduduk)`, label awal berisi nama penduduk terpilih, list dan status. Tampilkan tombol **Kosongkan** yang mengosongkan hidden dan teks.

- [ ] **Step 5: Run test and build**

Run: `php artisan test --compact --filter="account form renders combobox"`
Expected: PASS.

Run: `npm run build`
Expected: build sukses tanpa error.

---

### Task 5: Endpoint pencarian kandidat Sekretaris

**Files:**
- Modify: `app/Http/Controllers/KetuaRt/SekretarisController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/SekretarisRoleTest.php`

**Interfaces:**
- Produces: `GET /ketua-rt/sekretaris/cari-penduduk?q={string}` → `{"data":[{"id":int,"label":string,"keterangan":string}]}`; `id` adalah `users.id_user`.
- Produces: `SekretarisController::cariPenduduk(Request $request): JsonResponse`.

- [ ] **Step 1: Write failing test**

```php
test('secretary search returns only active warga accounts linked to a penduduk', function () {
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
    $penduduk = Penduduk::factory()->create(['nik' => '3573011234567890']);
    $calon = User::factory()->create([
        'role_user' => RoleUser::Warga,
        'status_aktif' => StatusAkun::Aktif,
        'id_penduduk' => $penduduk->id_penduduk,
        'nama' => 'Calon Sekretaris',
    ]);
    User::factory()->create(['status_aktif' => StatusAkun::MenungguPersetujuan, 'id_penduduk' => Penduduk::factory()]);
    User::factory()->create(['status_aktif' => StatusAkun::Aktif, 'id_penduduk' => null]);
    User::factory()->sekretaris()->create();

    $response = $this->actingAs($ketua)
        ->getJson(route('ketua-rt.sekretaris.cari-penduduk', ['q' => 'Calon']))
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.id'))->toBe($calon->id_user)
        ->and($response->json('data.0.keterangan'))->toContain('3573************')
        ->and($response->json('data.0.keterangan'))->not->toContain('3573011234567890');

    $this->actingAs(User::factory()->create())->getJson(route('ketua-rt.sekretaris.cari-penduduk'))->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="secretary search returns only active"`
Expected: FAIL.

- [ ] **Step 3: Implement endpoint**

Route `GET /ketua-rt/sekretaris/cari-penduduk` dengan middleware `peran:KetuaRT` dan `throttle:30,1`. Controller memvalidasi `q` max 100; jika kurang dari 2 karakter kembalikan array kosong. Query `User` role Warga, status Aktif, `id_penduduk` tidak null, `whereHas('penduduk')`, eager load penduduk + KK/wilayah, cari nama/email akun atau nama/NIK penduduk, `limit(20)`. Map `id => id_user`, `label => penduduk.nama_lengkap`, `keterangan => "NIK {mask} · {email} · {alamat}"`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="secretary search returns only active"`
Expected: PASS.

---

### Task 6: Modal Tambah Sekretaris

**Files:**
- Modify: `resources/views/ketua-rt/sekretaris/index.blade.php`
- Test: `tests/Feature/SekretarisRoleTest.php`

**Interfaces:**
- Consumes: endpoint Task 5 dan route `ketua-rt.sekretaris.store` yang sudah ada.

- [ ] **Step 1: Write failing view test**

```php
test('secretary page has add dialog with resident combobox', function () {
    $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

    $this->actingAs($ketua)->get(route('ketua-rt.sekretaris.index'))
        ->assertOk()
        ->assertSee('Tambah Sekretaris')
        ->assertSee('data-combobox', false)
        ->assertSee(route('ketua-rt.sekretaris.cari-penduduk'), false)
        ->assertSee('name="kata_sandi_saat_ini"', false);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="secretary page has add dialog"`
Expected: FAIL.

- [ ] **Step 3: Implement dialog**

Ganti form `<select>` lama dengan tombol **Tambah Sekretaris** yang membuka `<dialog>`. Di dalam dialog: form POST ke `ketua-rt.sekretaris.store`, combobox pencarian, field kata sandi Ketua RT, tombol Batal dan Tunjuk. Pertahankan form fallback `<noscript>` berisi select lama agar tetap bisa dipakai tanpa JavaScript. Tambahkan `data-auto-open` pada dialog dan JS kecil di `app.js` untuk membuka otomatis bila ada `old('id_user')` atau error validasi.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="secretary page has add dialog"`
Expected: PASS.

---

### Task 7: Perbarui test lama dan verifikasi penuh

**Files:**
- Modify: `tests/Feature/AkunDirectoryTest.php`
- Modify: `docs/superpowers/specs/2026-12-13-manajemen-akun-sekretaris-design.md` bila ada keputusan berubah.

- [ ] **Step 1: Update the read-only test**

Di `AkunDirectoryTest::test_account_detail_is_read_only_and_omits_password_hash`, pertahankan assertion tidak ada hash/password dan teks data, tetapi ganti assertion route `update`/`destroy` tidak ada menjadi assertion route tersebut sekarang ada dan halaman detail menampilkan tombol **Edit** untuk Ketua RT. Jangan hapus test otorisasi dan test satu-akun-satu-penduduk.

- [ ] **Step 2: Run the affected tests**

Run: `php artisan test --compact --filter="AkunDirectory|AkunManagement|Sekretaris"`
Expected: PASS.

- [ ] **Step 3: Run formatter and static analysis**

Run: `vendor/bin/pint --dirty --format agent`
Expected: tidak ada file gagal.

Run: `composer run types:check`
Expected: PASS.

- [ ] **Step 4: Run the full suite and frontend build**

Run: `php artisan test --compact`
Expected: seluruh test PASS.

Run: `npm run build`
Expected: build sukses.

- [ ] **Step 5: Final check**

Pastikan `git status --short` hanya memuat file yang direncanakan (plus perubahan pengguna yang sudah ada sebelumnya), dan tidak ada password/hash di view, JSON, atau log audit baru.
