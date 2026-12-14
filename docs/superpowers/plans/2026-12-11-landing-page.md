# Landing Page Pendataan Warga Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Meningkatkan keterbacaan dan hierarki visual landing page pendataan warga untuk semua usia dengan tema putih, biru, dan cream tanpa mengubah perilaku aplikasi.

**Architecture:** Pertahankan layout publik, route, form, dan komponen ikon yang sudah ada. Fokuskan perubahan pada markup Tailwind di halaman beranda: hero dua kolom yang lebih tegas, alur empat tahap yang lebih mudah dipindai, dan panel pelacakan yang tetap memakai route existing.

**Tech Stack:** Laravel Blade, Tailwind CSS v4 melalui Vite, komponen SVG Blade yang sudah ada, PHPUnit/Pest feature tests.

**Spec:** `docs/superpowers/specs/2026-12-11-landing-page-design.md`

## Global Constraints

- Tidak mengubah route, controller, validasi, alur OCR, database, atau aturan bisnis.
- Tidak menambah dependency, gambar eksternal, font eksternal, atau JavaScript baru.
- Warna utama tetap `#0B4677`, hover/deep tetap `#12385A`, cream tetap `#F5EBD8`.
- Tombol dan tautan interaktif memiliki tinggi minimum 44px serta focus ring yang terlihat.
- Landing page harus responsif dan tetap menyediakan navigasi bawah mobile.

## Review Focus

- Tautan CTA harus tetap mengarah ke route pendataan dan pelacakan yang benar — diverifikasi oleh `TampilanTest`.
- Form pelacakan tidak boleh kehilangan method, CSRF, action, atau field kode — diverifikasi dengan pencarian markup dan test tampilan.
- Navigasi bawah mobile harus tetap memiliki label dan tautan existing — diverifikasi oleh `TampilanTest`.
- Halaman harus tetap dapat dibuka pengguna tamu maupun pengguna login — diverifikasi oleh test existing.
- Asset Tailwind harus tetap dibangun tanpa Vite dev server — diverifikasi oleh `npm run build` dan pemeriksaan HTML asset.

---

### Task 1: Redesain landing page publik

**Files:**
- Modify: `resources/views/publik/beranda.blade.php`
- Test: `tests/Feature/TampilanTest.php` (hanya bila assertion yang ada tidak cukup untuk markup baru)

**Interfaces:**
- Consumes: route `beranda`, `pendataan-otomatis.create`, `lacak.index`, `lacak.cari`, `login`; komponen `x-ui.ikon`.
- Produces: landing page dengan section hero, alur, pelacakan, manfaat, footer, dan navigasi mobile pada route `beranda`.

- [ ] **Step 1: Jalankan baseline test landing page**

Run:
```sh
docker exec rt-ocr-laravel-app-1 php artisan test --filter TampilanTest --without-tty
```

Expected: hasil baseline tercatat; kegagalan yang sudah ada dipisahkan dari perubahan UI.

- [ ] **Step 2: Ubah markup landing page sesuai spec**

Pertahankan semua route dan nama field existing. Susun ulang tampilan menjadi:
1. hero dua kolom dengan judul, penjelasan, CTA utama `Pendataan Otomatis`, CTA sekunder `Lacak Pengajuan`, dan panel cream ringkasan tiga langkah;
2. alur empat tahap dengan nomor besar, jarak lega, dan warna aksen bergantian;
3. panel pelacakan dengan form existing;
4. manfaat singkat dengan hierarki yang konsisten.

Gunakan utility Tailwind yang sudah dipakai proyek, tanpa inline JavaScript, gambar baru, atau dependency baru. Pertahankan focus-visible state, `text-balance`/`text-pretty` bila sesuai, dan ukuran sentuh minimum 44px.

- [ ] **Step 3: Perbarui assertion hanya bila kontrak markup memang berubah**

Pastikan `TampilanTest` tetap memeriksa:
- response `200` dan `<html lang="id">`;
- tautan login, pendataan otomatis, dan lacak pengajuan;
- navigasi bawah mobile;
- akses halaman oleh pengguna terautentikasi.

Jangan menghapus assertion untuk membuat test lulus.

- [ ] **Step 4: Jalankan test tampilan**

Run:
```sh
docker exec rt-ocr-laravel-app-1 php artisan test --filter TampilanTest --without-tty
```

Expected: tidak ada kegagalan baru dibandingkan baseline.

- [ ] **Step 5: Build asset frontend**

Run:
```sh
npm run build
```

Expected: build Vite selesai tanpa error dan menghasilkan `public/build/manifest.json`.

- [ ] **Step 6: Verifikasi smoke test halaman**

Run:
```sh
curl.exe -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8081/
curl.exe -s http://127.0.0.1:8081/ | grep -E "/build/assets/.*\\.(css|js)"
```

Expected: homepage HTTP 200, asset mengarah ke `/build/assets/`, dan tidak mengarah ke port Vite `5173`.

- [ ] **Step 7: Periksa diff secara manual**

Run:
```sh
git diff -- resources/views/publik/beranda.blade.php tests/Feature/TampilanTest.php
```

Expected: hanya perubahan visual landing page dan assertion yang benar-benar diperlukan; tidak ada perubahan route, logika bisnis, atau dependency.
