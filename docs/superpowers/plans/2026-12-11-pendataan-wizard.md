# Wizard Pendataan Otomatis Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Membuat halaman Pendataan Otomatis lebih terarah dengan wizard visual dan modal loading OCR yang jelas tanpa mengubah alur bisnis.

**Architecture:** Pertahankan conditional Blade dan semua form existing. Tambahkan stepper/panel ringkasan berbasis state yang sudah tersedia, lalu gunakan modal global yang sudah ada di layout publik melalui API `window.rtFeedback` untuk status OCR.

**Tech Stack:** Laravel Blade, Tailwind CSS v4, vanilla JavaScript/Vite, PHPUnit/Pest.

**Spec:** `docs/superpowers/specs/2026-12-11-pendataan-wizard-design.md`

## Global Constraints

- Tidak mengubah controller, route, database, kontrak JSON OCR, atau dependency.
- Tidak menyimpan foto tambahan di browser atau server.
- Tidak memakai persentase loading palsu.
- Hasil OCR tetap dapat dikoreksi manual.
- Semua form existing tetap memakai CSRF, nama field, action, dan method yang sama.

## Review Focus

- State awal tanpa alamat harus tetap menampilkan tahap alamat — test tampilan existing.
- State dengan status hunian/KK berbeda tidak boleh salah menandai tahap — inspeksi conditional Blade.
- Modal OCR harus tertutup/berubah pada sukses, error, dan exception — inspeksi `finally` serta build JS.
- Klik OCR berulang tidak boleh membuat request ganda — verifikasi disabled dan `aria-busy`.
- Mobile tidak boleh mengalami overflow horizontal selain stepper yang memang dapat digulir — inspeksi utility responsive.

---

### Task 1: Wizard visual dan ringkasan state

**Files:**
- Modify: `resources/views/publik/pendataan-otomatis.blade.php`
- Test: `tests/Feature/TampilanTest.php` bila assertion baru diperlukan

**Interfaces:**
- Consumes: `$alamatDipilih`, `$statusHunian`, `$kategoriPenghuni`, `$pilihan`, `$kkDipilih`, dan conditional state existing.
- Produces: stepper dengan penanda aktif/selesai dan panel ringkasan pilihan tanpa mengubah form/action.

- [ ] **Step 1: Jalankan baseline test tampilan**

Run:
```sh
docker exec rt-ocr-laravel-app-1 php artisan test --filter TampilanTest
```

Expected: baseline tercatat dan tidak ada test yang dihapus.

- [ ] **Step 2: Tambahkan perhitungan state visual Blade**

Buat variabel lokal presentasional untuk tahap aktif dan status selesai berdasarkan state existing. Jangan membuat query atau mengubah session.

- [ ] **Step 3: Ganti daftar tahap datar dengan stepper responsif**

Pertahankan label tahap yang mudah dipahami. Gunakan indikator nomor/centang, warna primary untuk tahap aktif, cream/soft blue untuk tahap selesai, dan `overflow-x-auto` pada mobile.

- [ ] **Step 4: Tambahkan panel ringkasan**

Tampilkan hanya pilihan non-sensitif: alamat singkat, status hunian, kategori, tujuan KK, dan tahap aktif. Sembunyikan baris yang belum tersedia. Letakkan panel sebagai kolom samping desktop dan blok biasa pada mobile.

- [ ] **Step 5: Bedakan visual kartu per tahap**

Gunakan variasi ringan border/latar cream/soft blue untuk tahap OCR dan tinjau, tetapi tetap menjaga kontras dan tidak mengubah isi field.

- [ ] **Step 6: Jalankan test tampilan**

Run:
```sh
docker exec rt-ocr-laravel-app-1 php artisan test --filter TampilanTest
```

Expected: tidak ada kegagalan baru.

### Task 2: Modal loading OCR

**Files:**
- Modify: `resources/js/app.js`
- Modify: `resources/views/publik/pendataan-otomatis.blade.php`

**Interfaces:**
- Consumes: `window.rtFeedback.confirm/show`, tombol `#tombol-ocr`, `#tombol-ocr-anggota`, dan status existing.
- Produces: modal OCR dengan status unggah, baca, siapkan hasil, sukses, dan error.

- [ ] **Step 1: Tambahkan helper modal status OCR**

Gunakan API modal global yang sudah ada. Status loading memakai `window.rtFeedback.show` dengan tombol modal tersembunyi/nonaktif selama request; state akhir memakai tombol `Mengerti`.

- [ ] **Step 2: Ubah flow OCR utama**

Sebelum fetch tampilkan `Mengunggah foto…`, lalu update modal menjadi `Membaca dokumen dengan OCR…` dan `Menyiapkan hasil untuk diperiksa…` sesuai lifecycle request. Jangan mengubah FormData, endpoint, header CSRF, atau parsing payload.

- [ ] **Step 3: Ubah flow OCR tambah anggota**

Terapkan status modal yang sama pada flow `#tombol-ocr-anggota`. Pastikan field hasil tetap diisi dan tombol kembali aktif pada semua jalur.

- [ ] **Step 4: Tambahkan pesan hasil**

Sukses: `Hasil OCR sudah diisi. Silakan periksa kembali sebelum mengirim.`. Error: gunakan pesan ramah yang sudah ada atau pesan validasi foto tanpa stack trace/detail teknis.

- [ ] **Step 5: Jalankan pemeriksaan JavaScript dan build**

Run:
```sh
node --check resources/js/app.js
npm run build
```

Expected: tidak ada syntax error dan build selesai.

- [ ] **Step 6: Jalankan test tampilan**

Run:
```sh
docker exec rt-ocr-laravel-app-1 php artisan test --filter TampilanTest
```

Expected: tidak ada kegagalan baru.

- [ ] **Step 7: Verifikasi smoke test**

Run:
```sh
curl.exe -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8081/pendataan-otomatis
```

Expected: HTTP 200 dan asset memakai `/build/assets/`, bukan Vite dev server.
