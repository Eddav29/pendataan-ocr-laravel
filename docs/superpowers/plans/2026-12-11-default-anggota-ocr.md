# Default Data Anggota OCR Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menetapkan default data anggota KK dan memastikan pekerjaan/golongan darah ikut dikirim pada pengajuan berbasis OCR.

**Architecture:** UI menampilkan field pekerjaan untuk peran `Anggota`, memilih default pada form, dan controller menerapkan fallback yang sama sebelum menyimpan usulan. Tidak ada perubahan database atau kontrak OCR.

**Tech Stack:** Laravel, Blade, PHP, Pest, Pint.

**Spec:** `docs/superpowers/specs/2026-12-11-default-anggota-ocr-design.md`

## Global Constraints

- Jangan mengubah kontrak JSON OCR atau migration.
- Gunakan data sintetis pada test.
- Default anggota: `Belum Kawin`, `WNI`, `-`.
- Pekerjaan tetap input teks dan disimpan melalui `DataUsulanService`.

## Review Focus

- Anggota tanpa field default dari client tetap tersimpan dengan tiga default → test controller submit.
- Anggota dengan pekerjaan hasil OCR/manual tetap tersimpan → test controller submit.
- Peran Kepala Keluarga tidak menerima default khusus anggota → test UI/controller existing behavior.
- Kategori `Pekerja` tetap dapat mengisi pekerjaan → test existing feature tetap lulus.
- Nilai golongan darah valid tetap dipertahankan dan `-` tidak berubah menjadi null → test submit anggota.

---

### Task 1: Tambah regresi pengajuan anggota

**Files:**
- Modify: `tests/Feature/PendataanDinamisTest.php`

**Interfaces:**
- Consumes: route `pendataan-otomatis.kirim`, factory `Wilayah`, `KartuKeluarga`.
- Produces: bukti bahwa default dan pekerjaan anggota tersimpan di `DataUsulan`.

- [ ] **Step 1: Write the failing test**
  - Tambahkan test pengajuan anggota KK existing tanpa mengirim `status_perkawinan`, `kewarganegaraan`, dan `golongan_darah`, lalu kirim `pekerjaan` sintetis.
  - Assert redirect, jenis pengajuan `TambahAnggota`, serta usulan memiliki `Belum Kawin`, `WNI`, `-`, dan pekerjaan tersebut.
- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/PendataanDinamisTest.php --filter="default anggota"`
  - Expected: FAIL karena validasi saat ini mewajibkan status perkawinan dan default belum diterapkan.

### Task 2: Terapkan fallback backend

**Files:**
- Modify: `app/Http/Controllers/Publik/PendataanOtomatisController.php`

**Interfaces:**
- Consumes: payload tervalidasi dan `role_kk`.
- Produces: data usulan anggota dengan default yang konsisten.

- [ ] **Step 1: Implement fallback minimal**
  - Sebelum validasi atau setelah input dasar dinormalisasi, gunakan fallback `Belum Kawin`, `WNI`, dan `-` hanya bila `status_hunian === 'Tetap'` serta `role_kk === 'Anggota'`.
  - Pertahankan nilai yang dikirim pengguna dan teruskan `pekerjaan` ke `DataUsulanService`.
- [ ] **Step 2: Run regression test**
  - Run: `php artisan test tests/Feature/PendataanDinamisTest.php --filter="default anggota"`
  - Expected: PASS.

### Task 3: Sesuaikan form Blade

**Files:**
- Modify: `resources/views/publik/pendataan-otomatis.blade.php`

**Interfaces:**
- Consumes: `$statusHunian`, `$pilihan`, `$kategoriPenghuni`.
- Produces: field pekerjaan anggota dan option default yang terlihat/terkirim.

- [ ] **Step 1: Implement UI defaults**
  - Pilih `Belum Kawin`, `WNI`, dan `-` saat peran `Anggota`.
  - Tampilkan input `Pekerjaan` untuk `Anggota` dan kategori `Pekerja`, tanpa membuat field ganda.
- [ ] **Step 2: Run feature and style checks**
  - Run: `php artisan test tests/Feature/PendataanDinamisTest.php`
  - Run: `vendor/bin/pint --test app/Http/Controllers/Publik/PendataanOtomatisController.php tests/Feature/PendataanDinamisTest.php`
  - Expected: PASS.

### Task 4: Final verification

- [ ] Run: `php -l app/Http/Controllers/Publik/PendataanOtomatisController.php && php -l tests/Feature/PendataanDinamisTest.php`
- [ ] Run: `php artisan test`
- [ ] Run: `git diff --check` and inspect only requested files plus the new spec/plan.
