# Audit Tahap 0 — Peta Proyek

## Ringkasan

Proyek terdiri dari aplikasi Laravel/Livewire di `pendataan-ocr`, layanan OCR FastAPI di `fast-api`, dan konfigurasi Docker Compose/Dokploy di `rt-ocr-compose`. Route utama sudah memisahkan alur publik, Warga, Ketua RT, dan Sekretaris; tersedia 97 deklarasi route web. Dependency dan modul utama dapat dipetakan, tetapi dua dependency frontend terdaftar tanpa referensi penggunaan yang ditemukan. Acuan awal berbeda pada beberapa versi: kode memakai FastAPI `0.165.0`, bukan `0.138` seperti konteks awal, dan Laravel terkunci pada `13.44.1`.

## Temuan

### [T0-1] Dependency frontend terdaftar tetapi tidak dipakai
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `pendataan-ocr/package.json:9-23`; `pendataan-ocr/package.json:5-7`
- Penyebab: `concurrently` dan optional dependency `@laravel/multiplex` tercantum di manifest. Script hanya berisi `vp build` dan `vp dev`, dan pencarian seluruh proyek tidak menemukan import, konfigurasi, atau pemanggilan kedua paket tersebut di luar manifest/lockfile.
- Contoh kejadian di aplikasi: Instalasi frontend mengunduh dependency tersebut, tetapi perintah `npm run build` dan `npm run dev` tidak memanggilnya secara langsung.
- Dampak: Dependency menambah waktu instalasi, ukuran lockfile, dan permukaan pemeliharaan tanpa fungsi yang terverifikasi. Ini bukan blocker fitur utama.
- Rekomendasi dan alasannya: Setelah verifikasi build di lingkungan pengembang, hapus paket yang memang tidak diperlukan dari `package.json` dan lockfile dengan package manager. Jangan menghapusnya hanya berdasarkan audit statis bila ada konfigurasi eksternal yang belum diperiksa.
- Cara verifikasi: Jalankan pencarian seluruh repository untuk kedua nama paket, periksa konfigurasi Vite Plus, lalu jalankan build frontend sebelum dan sesudah penghapusan.

## Peta proyek

### Struktur repository

| Direktori | Fungsi yang ditemukan | Bukti |
|---|---|---|
| `pendataan-ocr/` | Aplikasi Laravel, Blade, Livewire, database, test, aset frontend | `composer.json`, `package.json`, `app/`, `routes/`, `database/`, `resources/`, `tests/` |
| `fast-api/` | Layanan FastAPI tanpa database untuk OCR KTP/SIM/KTM | `README.md:1-5`, `src/main.py:91-105` |
| `rt-ocr-compose/` | Build image, Compose, Nginx, entrypoint PHP, konfigurasi Dokploy contoh | `compose.yaml:1-167`, `docker/`, `compose.prod.example.yaml:1-12` |

Struktur Laravel utama:

- `app/Http/Controllers`: controller autentikasi, publik, Warga, Ketua RT, dan notifikasi.
- `app/Http/Requests`: validasi request login, OCR, tabel, Penduduk, dan KK.
- `app/Models`: `User`, `Penduduk`, `KartuKeluarga`, `Wilayah`, pengajuan, dokumen, notifikasi, dan log aktivitas.
- `app/Services`: OCR, pengelolaan Penduduk, audit, notifikasi, data table, laporan, berkas, dan normalisasi NIK.
- `app/Enums`: role, status pengajuan, status akun, jenis dokumen, status layanan, status hunian, dan enum domain lain.
- `database/migrations`: tabel inti, pengajuan, dokumen, log, layanan, notifikasi, soft delete, arsip KK, dan role Sekretaris.
- `resources/views`: halaman publik, Warga, Ketua RT, KK, layanan, audit, laporan, akun, dan error.
- `tests`: test Feature dan Unit Laravel.

Struktur FastAPI utama:

- `src/main.py`: app factory, lifespan, health check, dan metadata request.
- `src/auth.py`, `src/config.py`, `src/exceptions.py`, `src/models.py`: autentikasi layanan, konfigurasi, error, dan model dasar.
- `src/ocr/`: router, controller, schema, upload memory-only, limiter, quality check, normalizer, dan service.
- `src/engines/`: registry engine, Paddle, YOLO, preprocessing, adapter, serta pipeline KTP/SIM/KTM.
- `tests/`: test OCR, limiter, normalizer, kualitas, adapter, Paddle, dan preprocessing.

### Versi dependency

| Area | Versi di manifest | Versi terkunci | Bukti |
|---|---|---|---|
| PHP | `^8.3` | Tidak dipetakan sebagai paket Composer | `composer.json:11-13` |
| Laravel | `^13.17` | `v13.44.1` | `composer.json:13`, `composer.lock` |
| Livewire | `^4.1` | `v4.4.10` | `composer.json:16`, `composer.lock` |
| Livewire Blaze | `^1.0` | `v1.0.21` | `composer.json:15`, `composer.lock` |
| Pest | `^4.7` | `v4.7.8` | `composer.json:29`, `composer.lock` |
| Larastan | `^3.9` | `v3.15.0` | `composer.json:21`, `composer.lock` |
| Tailwind CSS | `^4.0.7` | `4.3.5` | `package.json:15`, `package-lock.json` |
| Vite Plus | `1.5.1` | `1.5.1` | `package.json:16-17`, `package-lock.json` |
| DataTables | `^2.3.8` | `2.3.8` | `package.json:12`, `package-lock.json` |
| FastAPI | `0.165.0` | `0.165.0` | `fast-api/requirements/base.txt:1` |
| Uvicorn | `0.54.0` | `0.54.0` | `fast-api/requirements/base.txt:2` |
| YOLO | Ultralytics `8.4.215` | `8.4.215` | `fast-api/requirements/prod.txt:2` |
| PaddleOCR | `3.7.0` | `3.7.0` | `fast-api/requirements/prod.txt:5` |
| PaddlePaddle | `3.3.1` | `3.3.1` | `fast-api/requirements/prod.txt:4` |
| Database runtime | MySQL `8.4.7` pada Compose | image ditentukan Compose | `rt-ocr-compose/compose.yaml:135-143` |
| Redis runtime | Redis `7.4.2-alpine` pada Compose | image ditentukan Compose | `rt-ocr-compose/compose.yaml:152-161` |

Perbedaan dari konteks awal: konteks menyebut FastAPI `0.138`, sedangkan repository menetapkan `0.165.0`. Kode juga memakai MySQL, Redis, dan Docker Compose seperti acuan awal.

### Daftar route dan pembagian modul

`routes/web.php` berisi 97 deklarasi `Route::` yang terbagi sebagai berikut:

- Publik: beranda, OCR ekstrak, wizard pendataan otomatis, pelacakan pengajuan, login, reset kata sandi.
- Autentikasi: logout, profil, ganti kata sandi, notifikasi.
- Warga: dashboard, melihat KK, menambah anggota, layanan administrasi, melihat pengajuan dan dokumen.
- Ketua RT/Sekretaris: dashboard, akun, wilayah, audit aktivitas, data Penduduk, data KK, pengajuan pendataan, layanan administrasi, laporan, dan ekspor CSV.
- Ketua RT saja: pengelolaan Sekretaris, perubahan wilayah, tambah/ubah/hapus Penduduk, tambah KK, arsip KK, perubahan nomor KK, pengelolaan anggota dan kepala keluarga.
- Alur pendataan terautentikasi: membuat pengajuan, melihat status, menyetujui, meminta revisi, dan menolak.

Bukti utama: `routes/web.php:28-256`. Alias middleware didefinisikan di `bootstrap/app.php:29-47`, yaitu `peran`, `akun.aktif`, `sesi.koreksi`, dan `sandi.awal`.

### Role

Role yang benar-benar ada di kode adalah `Warga`, `KetuaRT`, dan `Sekretaris` pada `app/Enums/RoleUser.php:7-18`. Route dashboard Ketua RT menerima `KetuaRT,Sekretaris`, sedangkan pengelolaan Sekretaris, wilayah, Penduduk, KK, dan beberapa operasi perubahan dibatasi lagi ke `KetuaRT` pada `routes/web.php:117-247`.

### Konfigurasi dan deployment

- Laravel memakai konfigurasi database MySQL pada `config/database.php:47-65`.
- Queue default adalah `database`, dengan pilihan Redis juga tersedia pada `config/queue.php:16-74`.
- Compose menjalankan `laravel-app`, `nginx`, `laravel-worker`, `laravel-scheduler`, `fastapi`, `mysql`, dan `redis` pada `rt-ocr-compose/compose.yaml:10-161`.
- FastAPI memiliki satu router OCR `POST /v1/ocr/extract` dengan dependency service key pada `fast-api/src/ocr/router.py:8-20`, serta `GET /health` pada `fast-api/src/main.py:93-100`.
- Compose menghubungkan Laravel ke FastAPI melalui jaringan internal dan memeriksa health service sebelum startup pada `rt-ocr-compose/compose.yaml:29-40`, `83-87`, dan `128-133`.
- Konfigurasi produksi contoh Dokploy hanya menetapkan label Traefik dan beberapa environment non-rahasia pada `compose.prod.example.yaml:1-12`.

### Test dan konfigurasi test

Ditemukan 50 file test Laravel/FastAPI jika dihitung dari pola nama file. Laravel mengatur `APP_ENV=testing`, `DB_CONNECTION=mysql`, dan database `pendataan_rt_test` pada `phpunit.xml:20-39`. Database test terpisah dinyatakan secara eksplisit, tetapi test tidak dijalankan pada tahap ini karena audit ini bersifat pemetaan dan tidak diperlukan untuk menghasilkan peta proyek.

## File duplikat

- Tidak ditemukan duplikasi isi yang bermakna pada `app/`, `fast-api/src/`, atau konfigurasi Docker.
- Ada nama file yang berulang seperti `DashboardController.php`, `README.md`, `adapter.py`, dan `pipeline.py`, tetapi berada pada namespace atau modul berbeda dan tidak terbukti sebagai salinan yang harus digabung.
- Ditemukan file `__pycache__`, `.pytest_cache`, `.ruff_cache`, dan `.venv` pada workspace FastAPI. Pemeriksaan status Git menunjukkan artefak tersebut tidak tercatat sebagai file repository; tidak ada perubahan kode yang dilakukan.

## Dependency yang diperiksa

### Terpakai atau terindikasi terpakai

- Laravel, Livewire, Scramble, Larastan, Pest, Pint, dan tooling Composer terdaftar di `composer.json` serta memiliki konfigurasi atau test terkait.
- Tailwind dan Vite Plus dipakai dari `vite.config.js:1-18` dan directive `@vite` pada view layout.
- DataTables dipakai melalui `resources/js/datatables.js`, yang diimpor dari `resources/js/app.js:1`.
- FastAPI, Uvicorn, Ultralytics, Torch, PaddlePaddle, PaddleOCR, Pillow, OpenCV, dan multipart dipakai oleh source atau konfigurasi layanan OCR yang dipetakan di `fast-api/README.md:7-40` dan requirements.

### Tidak ditemukan pemakaian

- `concurrently`: hanya muncul pada `package.json:11` dan lockfile; tidak dipanggil oleh script atau source.
- `@laravel/multiplex`: hanya muncul sebagai optional dependency pada `package.json:19-23` dan lockfile; tidak ditemukan di source atau konfigurasi proyek.

Status dua item terakhir sudah menjadi temuan `T0-1`. Penghapusan belum dilakukan karena audit dilarang mengubah dependency.

## Daftar yang diperiksa

- Struktur folder Laravel, FastAPI, dan Compose.
- `composer.json`, `composer.lock`, `package.json`, `package-lock.json`.
- `requirements/base.txt`, `requirements/dev.txt`, `requirements/prod.txt`, `pyproject.toml`.
- `routes/web.php`, `routes/console.php`, `bootstrap/app.php`.
- Controller, model, service, enum, middleware, migration, test, view, dan asset frontend yang diperlukan untuk peta modul.
- `config/database.php`, `config/queue.php`, dan konfigurasi deployment Compose/Dokploy.
- Entry point Laravel `public/index.php`, FastAPI `src/main.py`, router OCR, dan command OCR.
- Referensi package melalui pencarian seluruh tree tanpa membuka `.env`.
- Duplikasi nama dan isi file pada area source utama.

## Daftar yang tidak bisa diperiksa

- Isi `.env` dan nilai secret tidak dibuka sesuai aturan audit.
- Dependency vendor/npm yang terinstal tidak dibaca satu per satu; versi dikonfirmasi dari lockfile.
- Runtime route yang dihasilkan Laravel tidak dijalankan; daftar route dipetakan langsung dari `routes/web.php`.
- Test, build, formatter, static analysis, migrate, dan seed tidak dijalankan. Tahap 0 hanya memerlukan peta dan tidak boleh mengubah database atau file.
- Bobot model YOLO dan cache PaddleOCR tidak diaudit karena bukan bagian dari source yang dipetakan dan dapat mengandung data/binary besar.
- Implementasi penuh authorization, relasi database, keamanan, OCR, UI, dan deployment operasional ditunda untuk tahap 1–6.

## Kesimpulan tahap 0

Peta proyek tersedia dan pembagian aplikasi cukup jelas: Laravel menangani web dan persistence, FastAPI menangani OCR, dan Compose menjalankan stack. Role dan modul utama yang disebut pada konteks awal ditemukan, termasuk role Sekretaris. Satu hal yang perlu ditindaklanjuti adalah dua dependency frontend tanpa penggunaan yang ditemukan; selain itu tidak ada blocker yang dapat disimpulkan dari pemeriksaan tahap 0 saja.
