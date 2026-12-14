# Sistem Pendataan Warga RT

[TERVERIFIKASI] Aplikasi ini menyediakan halaman web pendataan warga, pengajuan yang ditinjau Ketua RT, pengelolaan data Penduduk dan Kartu Keluarga, serta layanan OCR terpisah untuk menghasilkan saran pengisian dokumen. Pada jalur pengajuan publik, data baru menjadi Penduduk setelah disetujui; selain itu ada jalur pencatatan manual oleh Ketua RT. Rujukan: `routes/web.php:24-47`, `app/Http/Controllers/PendataanController.php:234-343`, `routes/web.php:125-140`.

## Latar belakang dan tujuan

[TERVERIFIKASI] Data yang dikirim pemohon disimpan sebagai usulan sampai ada keputusan petugas, sementara Penduduk resmi memiliki hubungan wajib ke KK. OCR membantu mengurangi pengetikan ulang, namun nilai OCR tetap perlu diperiksa pemohon. Rujukan: `app/Http/Controllers/PendataanController.php:108-150`, `app/Http/Controllers/PendataanController.php:254-313`, `app/Http/Controllers/Publik/OcrController.php:23-30`.

## Fitur yang terimplementasi

- [TERVERIFIKASI] Halaman publik, login/logout, reset dan perubahan kata sandi. `routes/web.php:24-28`, `routes/web.php:49-67`, `app/Http/Controllers/Auth/LoginController.php:17-49`.
- [TERVERIFIKASI] Wizard pendataan publik, pelacakan dengan kode/token, dan revisi pengajuan. `routes/web.php:30-47`, `app/Http/Controllers/Publik/PelacakanPengajuanController.php:29-83`, `app/Http/Controllers/Publik/PelacakanPengajuanController.php:85-187`.
- [TERVERIFIKASI] Ketua RT dapat meninjau pendataan, meminta revisi, menyetujui, atau menolak. `routes/web.php:175-182`, `app/Http/Controllers/PendataanController.php:234-455`.
- [TERVERIFIKASI] Ketua RT dapat menambah/mengubah data Penduduk, melihat daftar KK, memindahkan anggota atau menetapkan kepala KK; endpoint hapus Penduduk ada tetapi service menolaknya. Warga kepala keluarga dapat melihat KK dan mengajukan anggota. `routes/web.php:93-154`, `app/Http/Controllers/KartuKeluargaController.php:29-265`.
- [TERVERIFIKASI] Ada pengajuan layanan administrasi warga, pemrosesan Ketua RT, riwayat, notifikasi dalam aplikasi, laporan ringkas, dan ekspor CSV. `routes/web.php:100-111`, `routes/web.php:155-172`, `app/Services/Notifikasi/NotifikasiService.php:10-38`, `app/Http/Controllers/KetuaRt/LaporanController.php:14-68`.
- [TERVERIFIKASI] OCR mendukung KTP/SIM/KTM. Jika layanan gagal untuk alasan layanan, Laravel dapat mengembalikan mode manual. `routes/web.php:26-28`, `app/Services/Ocr/OcrService.php:38-75`.

## Nilai praktis

[TERVERIFIKASI] Pemisahan data usulan dari data Penduduk memungkinkan pemeriksaan sebelum pembuatan record resmi pada alur pengajuan; approval berjalan dalam transaksi. OCR mengembalikan saran, field yang perlu dicek, dan field kosong, bukan bukti keaslian dokumen. Rujukan: `app/Http/Controllers/PendataanController.php:254-323`, `app/Services/Ocr/OcrResultMapper.php:57-89`, `app/Http/Controllers/Publik/OcrController.php:23-30`.

## Teknologi terverifikasi

- Laravel: PHP `^8.3`, Laravel Framework `^13.17`, Livewire `^4.1` (`composer.json:11-17`).
- Frontend: Tailwind CSS `^4.0.7`, Vite Plus `1.5.1` dengan Vite core alias `1.5.1` (`package.json:9-17`). Build command adalah `npm run build` (`package.json:5-8`).
- Basis data utama: konfigurasi MySQL dan migration dengan constraint MySQL (`config/database.php:47-57`, `database/migrations/2026_11_27_100003_create_penduduk_table.php:35-40`). Test suite mengatur MySQL database `pendataan_rt_test` (`phpunit.xml:20-38`).
- OCR adalah repository terpisah `../fast-api`, menggunakan FastAPI, Uvicorn, Ultralytics, Torch, PaddlePaddle, dan PaddleOCR sesuai `../fast-api/requirements/base.txt:1-7` dan `../fast-api/requirements/prod.txt:1-6`.

## Arsitektur

```mermaid
flowchart LR
    W[Browser Warga / Ketua RT] --> L[Laravel web]
    L --> DB[(MySQL)]
    L --> ST[(Private identity storage)]
    L -->|HTTP multipart + X-Service-Key| F[FastAPI OCR]
    F --> Y[YOLO detector]
    F --> P[Shared Paddle text recognizer]
```

[TERVERIFIKASI] Laravel menyimpan unggahan identitas pada disk privat dan mengirim JPEG multipart ke FastAPI; service OCR memproses dokumen melalui engine berdasarkan jenisnya. Rujukan: `config/filesystems.php:52-57`, `app/Services/Ocr/OcrClient.php:76-88`, `../fast-api/src/engines/registry.py:19-43`.

## Alur ringkas

1. [TERVERIFIKASI] Pemohon membuat pengajuan melalui wizard. Record dibuat pada `pengajuan_pendataan` dan `data_usulan`; akun publik berstatus menunggu persetujuan. `app/Http/Controllers/Publik/PendataanOtomatisController.php:292-329`.
2. [TERVERIFIKASI] Ketua RT menyetujui, meminta revisi, atau menolak. Hanya approval membuat `Penduduk`; bila perlu KK dibuat, dan akun pemohon yang memenuhi syarat dihubungkan serta diaktifkan. `app/Http/Controllers/PendataanController.php:234-343`, `app/Http/Controllers/PendataanController.php:345-455`.
3. [TERVERIFIKASI] Setiap Penduduk wajib punya KK menurut migration terkini; kepala keluarga ditandai melalui `role_kk`. `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:14-40`, `app/Models/KartuKeluarga.php:41-46`.

## Struktur repository

Repository Laravel ini adalah `pendataan-ocr/`; OCR ada pada repository tetangga `fast-api/`, bukan subdirectory Laravel.

| Path | Peran | Rujukan |
|---|---|---|
| `app/Http/Controllers` | Menerima request dan menjalankan alur layar/API | `routes/web.php:5-21` |
| `app/Models` | Model dan relasi Eloquent | `app/Models/Penduduk.php:32-75` |
| `app/Services` | Aturan lintas-controller, OCR, auth, audit, laporan | `app/Services/Ocr/OcrService.php:15-23` |
| `database/migrations` | Definisi struktur dan constraint tabel | `database/migrations/2026_11_27_100003_create_penduduk_table.php:12-40` |
| `resources/views` | Tampilan Blade, termasuk dashboard dan wizard | `app/Http/Controllers/Publik/PendataanOtomatisController.php:44-48` |
| `tests` | Unit dan feature tests Laravel | `phpunit.xml:7-14` |
| `../fast-api/src` | API OCR, validasi upload, pipeline engine | `../fast-api/src/main.py:24-102` |

## Persiapan dan menjalankan lokal

[TERVERIFIKASI] Kebutuhan yang tertulis: PHP `^8.3`, Composer, Node/npm untuk frontend, MySQL untuk koneksi database, dan Python 3.12 untuk FastAPI. `composer.json` menetapkan PHP; `phpunit.xml` menetapkan MySQL untuk test; README FastAPI menyebut Python 3.12. Versi minimum/maximum Node.js tidak ditetapkan dalam `package.json`, jadi gunakan versi yang sesuai dengan Vite Plus 1.5.1 dan verifikasi di lingkungan lokal (`composer.json:11-17`, `phpunit.xml:27-38`, `package.json:5-17`, `../fast-api/README.md:66-70`).

Di root repository Laravel:

```powershell
composer install
npm install
Copy-Item .env.example .env
```

Isi konfigurasi lokal secara aman. Jangan menyalin `.env` ke Git atau dokumentasi. Siapkan database pengembangan yang kosong; jalankan `php artisan key:generate` dan `php artisan migrate --seed` hanya jika memang ingin membuat schema serta data pengembangan di database tersebut. Seeder menambahkan Wilayah, Ketua RT dan Penduduk contoh; jangan arahkan perintah ini ke database berisi data yang ingin dipertahankan (`database/seeders/DatabaseSeeder.php:7-16`). Perintah migrasi/seeder tidak dijalankan saat dokumentasi ini dibuat.

Jalankan Laravel dan frontend pada terminal terpisah:

```powershell
php artisan serve
npm run dev
```

`npm run build` membangun aset produksi (`package.json:5-8`). Test Laravel memakai database MySQL khusus bernama `pendataan_rt_test`; pastikan config koneksinya mengarah ke database test yang aman sebelum menjalankan suite (`phpunit.xml:27-38`).

FastAPI berada di repository `fast-api/` terpisah. README-nya menjelaskan Python 3.12, install requirements, environment key, cache model, dan startup Uvicorn. Model YOLO tidak disimpan dalam Git; PaddleX mengunduh/caches model pengenal ketika disiapkan. Setiap worker memuat modelnya sendiri; perhatikan penggunaan memori dari command dua worker yang dicontohkan README FastAPI (`../fast-api/README.md:43-63`, `../fast-api/README.md:66-112`).

### Pilihan menjalankan lokal

Ada dua cara menjalankan sistem saat pengembangan:

1. **Native**: Laravel, FastAPI, dan Vite dijalankan dari terminal masing-masing. Setiap terminal FastAPI baru harus mengaktifkan `.venv` kembali.
2. **Docker Compose**: gunakan repository `../rt-ocr-compose/`. Jalankan dari direktori tersebut dengan dua file agar konfigurasi lokal terbaca konsisten:

```powershell
docker compose -f compose.yaml -f compose.override.yaml up -d
```

Laravel dibuka melalui `http://127.0.0.1:8081`, sedangkan FastAPI lokal/dev melalui satu port `http://127.0.0.1:8001/docs`. Override lokal menetapkan `ENVIRONMENT=local` hanya untuk mengaktifkan dokumentasi FastAPI; konfigurasi production tidak membuka port FastAPI dan mematikan `/docs`.

Gunakan satu runtime FastAPI pada satu port. Jangan menjalankan FastAPI native bersamaan dengan port Docker `8001`, karena Docker dapat gagal membuka port atau Swagger memakai key dari lingkungan yang berbeda. API key tidak ditulis di README; gunakan environment lokal dan helper generator pada repository Compose.

## Pengujian

- Laravel: `php artisan test`; tes database memakai MySQL `pendataan_rt_test` (`phpunit.xml:7-14`, `phpunit.xml:27-38`).
- Frontend: `npm run build` (`package.json:5-8`).
- FastAPI: `python -m pytest -q`, `python -m ruff check src tests scripts`, dan `python -m ruff format --check src tests scripts` (`../fast-api/README.md:182-188`).

Perintah-perintah tersebut adalah instruksi dari konfigurasi/repository; tidak dijalankan sebagai bagian penyusunan dokumentasi.

## Status pengembangan dan keterbatasan

- [TERVERIFIKASI] Modul yang tersedia: pengajuan pendataan dan layanan, pengelolaan dasar Penduduk/KK, notifikasi, ekspor penduduk/laporan, dan OCR.
- [TIDAK DITEMUKAN] Halaman manajemen wilayah CRUD, halaman direktori akun, audit-log read-only/export, role Sekretaris, dan archive lifecycle KK tidak tampak pada rute yang diaudit (`routes/web.php:24-182`).
- [TERVERIFIKASI] README FastAPI mencatat evaluasi OCR belum membuktikan akurasi: sampel SIM hanya menghasilkan satu field dan belum tersedia evaluasi ground-truth lapangan (`../fast-api/README.md:219-244`).
- [TERVERIFIKASI] Timeout default masih 25 detik di Laravel dan FastAPI. Keinginan pemilik 30 detik belum tercermin pada default config (`config/ocr.php:5-11`, `../fast-api/src/ocr/config.py:11-20`).

## Konteks akademik

[ASUMSI - PERLU KONFIRMASI] Repository ini dipakai sebagai proyek skripsi berdasarkan keterangan pemilik; README sumber menyebut aplikasi pendataan warga RT (`README.md:1-5`). Rincian institusi, pembimbing, dan judul formal belum ditemukan di source yang ditinjau.

Dokumentasi teknis lengkap dimulai dari [indeks docs](docs/README.md).
