# Feedback Modal dan Loading Form Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan feedback modal bergaya SweetAlert ringan, loading, dan pencegahan klik ganda pada halaman Lacak Pengajuan, Pendataan Otomatis, dan Login tanpa dependency baru.

**Architecture:** Satu modal global diletakkan di layout publik dan dikendalikan oleh `resources/js/app.js` melalui atribut data. Halaman hanya menyediakan data pesan/jenis tindakan; backend, route, validasi, dan kontrak OCR tetap tidak berubah.

**Tech Stack:** Laravel Blade, Tailwind CSS v4, vanilla JavaScript pada Vite, PHPUnit/Pest feature tests.

**Spec:** `docs/superpowers/specs/2026-12-11-feedback-modal-design.md`

## Global Constraints

- Tidak menambah package npm maupun CDN.
- Tidak mengubah route, controller, request validation, session key, aturan bisnis, atau kontrak JSON OCR.
- Jika JavaScript gagal dimuat, form server-side dan alert inline tetap berfungsi.
- Warna primary `#0B4677`, deep `#12385A`, cream `#F5EBD8`.
- Tombol minimal 44px dan modal dapat ditutup dengan tombol jelas serta Escape.

## Review Focus

- Form valid tidak boleh terkirim dua kali — test/inspeksi atribut `data-cegah-ganda` dan handler submit.
- Form invalid native/backend tetap menampilkan error inline — test route tampilan existing.
- Konfirmasi OCR tidak boleh mengirim request sebelum pengguna menyetujui — inspeksi handler OCR.
- Modal tidak boleh menampilkan data pribadi tambahan — inspeksi payload pesan dari session/errors.
- Halaman tetap dapat dipakai tanpa JavaScript — pastikan markup form dan alert server tetap ada.

---

### Task 1: Modal global dan handler feedback

**Files:**
- Modify: `resources/views/layouts/publik.blade.php`
- Modify: `resources/js/app.js`
- Test: `tests/Feature/TampilanTest.php` bila assertion markup diperlukan

**Interfaces:**
- Consumes: `data-teks-memproses`, `data-cegah-ganda`, atribut modal data, session `status`/`error`, dan error inline dari Blade.
- Produces: modal global dengan API DOM internal untuk `konfirmasi`, `sukses`, `galat`, dan `memproses`.

- [ ] **Step 1: Jalankan baseline test tampilan**

Run:
```sh
docker exec rt-ocr-laravel-app-1 php artisan test --filter TampilanTest --without-tty
```

Expected: catat hasil baseline; jangan mengubah test untuk menghilangkan kegagalan.

- [ ] **Step 2: Tambahkan markup modal global di layout**

Tambahkan satu modal tersembunyi sebelum `</body>` dengan judul, pesan, tombol utama, tombol batal opsional, dan `role="dialog"`/`aria-modal="true"`. Gunakan warna tema dan focus ring existing. Modal tidak boleh bergantung pada database atau request tambahan.

- [ ] **Step 3: Tambahkan handler vanilla JavaScript**

Tambahkan fungsi internal di `resources/js/app.js` untuk:
- membuka/menutup modal;
- memproses tombol Escape;
- menyimpan elemen fokus sebelumnya;
- menampilkan loading tanpa mengubah perilaku submit;
- mencegah submit ganda pada `data-cegah-ganda`;
- mengganti `window.confirm()` pada dua flow OCR dengan modal async/berbasis callback;
- membaca flash/error yang ditandai oleh Blade.

Pertahankan fallback jika elemen modal tidak ada atau JavaScript gagal.

- [ ] **Step 4: Jalankan build frontend**

Run:
```sh
npm run build
```

Expected: build selesai tanpa error dan manifest diperbarui.

### Task 2: Integrasi halaman publik

**Files:**
- Modify: `resources/views/publik/lacak.blade.php`
- Modify: `resources/views/publik/pendataan-otomatis.blade.php`
- Modify: `resources/views/publik/masuk.blade.php`
- Modify: `resources/js/app.js`
- Test: `tests/Feature/TampilanTest.php`

**Interfaces:**
- Consumes: modal global dari Task 1 dan route/form existing.
- Produces: feedback konsisten pada Lacak, Pendataan Otomatis, dan Login.

- [ ] **Step 1: Tandai pesan server yang sudah ada**

Tambahkan atribut data pada container error/sukses yang sudah ada agar JavaScript dapat menampilkannya sebagai modal, tanpa menghapus tampilan inline.

- [ ] **Step 2: Tandai form dan tombol loading**

Pastikan tombol submit pada tiga halaman memakai `data-cegah-ganda` dan label awal tetap tersedia melalui `data-teks-awal` atau mekanisme existing. Jangan mengubah `method`, `action`, `@csrf`, nama field, atau route.

- [ ] **Step 3: Ganti konfirmasi OCR**

Ubah dua flow OCR di `resources/js/app.js` dari `window.confirm()` ke modal global. Tombol batal harus menghentikan request `/ocr/ekstrak`; tombol setuju harus mempertahankan FormData, header CSRF, dan perilaku pengisian hasil OCR.

- [ ] **Step 4: Tambahkan status loading yang ramah**

Gunakan label loading Bahasa Indonesia dan indikator visual sederhana pada tombol yang diproses. Pastikan tombol kembali aktif pada `finally`, respons error, atau navigasi halaman.

- [ ] **Step 5: Jalankan test tampilan**

Run:
```sh
docker exec rt-ocr-laravel-app-1 php artisan test --filter TampilanTest --without-tty
```

Expected: tidak ada kegagalan baru dibandingkan baseline.

- [ ] **Step 6: Jalankan pemeriksaan route dan asset**

Run:
```sh
curl.exe -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8081/
npm run build
```

Expected: homepage HTTP 200 dan build frontend berhasil.

- [ ] **Step 7: Periksa diff**

Run:
```sh
git diff --check
git diff -- resources/js/app.js resources/views/layouts/publik.blade.php resources/views/publik/lacak.blade.php resources/views/publik/pendataan-otomatis.blade.php resources/views/publik/masuk.blade.php
```

Expected: hanya perubahan feedback UI/loading; tidak ada perubahan backend, route, dependency, atau kontrak OCR.
