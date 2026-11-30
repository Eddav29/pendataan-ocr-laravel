# Pendataan Warga RT 07

Aplikasi Laravel untuk alur pengajuan dan validasi data warga pada lingkungan RT. Implementasi mencakup halaman publik, autentikasi, integrasi OCR untuk menyarankan isian, pengajuan pendataan, pemeriksaan status, dan persetujuan oleh Ketua RT.

Endpoint OCR adalah rute web publik berbasis sesi dan CSRF, bukan API bearer publik. Tahap OCR hanya menormalisasi dan menyimpan foto sementara serta mengembalikan saran; belum menulis data OCR atau berkas final ke basis data.

## Fitur saat ini

- Halaman beranda publik dan proses masuk/keluar.
- Permintaan dan pengaturan ulang kata sandi, serta penggantian kata sandi akun.
- Alur pengajuan pendataan, tampilan status pengajuan, dan persetujuan Ketua RT.
- Ekstraksi OCR KTP/SIM/KTM dengan pemrosesan gambar lokal dan mode isian manual saat layanan tidak tersedia.
- Pembatasan akses menggunakan autentikasi, status akun, peran, serta middleware kata sandi awal.
- Model domain untuk wilayah, kartu keluarga, penduduk, pengajuan, usulan, dokumen, pengguna, dan log aktivitas.
- Utilitas layanan untuk autentikasi, kata sandi, audit, serta pencegahan duplikasi NIK.

Dashboard saat ini bersifat awal/sementara. Lihat [rute aplikasi](routes/README.md) untuk batas akses dan [Controllers](app/Http/Controllers/README.md) untuk alurnya.

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- MySQL
- Blade untuk halaman dan komponen UI
- Tailwind CSS 4 dan Vite Plus untuk aset frontend
- Scramble (dependensi pengembangan) untuk dokumentasi rute API pada lingkungan lokal dan testing

## Persiapan dan instalasi

Pastikan PHP, Composer, Node.js/npm, dan MySQL tersedia. Buat database MySQL kosong dan akun yang memiliki izin untuk membuat/mengubah tabel.

1. Pasang dependensi:

   ```powershell
   composer install
   npm install
   ```

2. Salin `.env.example` menjadi `.env` (PowerShell):

   ```powershell
   Copy-Item .env.example .env
   ```

   Pada shell Unix, gunakan `cp .env.example .env`.

3. Sesuaikan `.env` untuk koneksi database, lalu isi `ADMIN_PASSWORD_AWAL` dengan kata sandi awal yang aman. Seeder Ketua RT membutuhkan konfigurasi ini; jangan memakai atau menyimpan kata sandi produksi di repositori. Pastikan database yang disebut oleh `DB_DATABASE` sudah dibuat.

4. Buat application key, migrasikan skema, dan jalankan seeder:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

   Seeder wilayah berisi data sementara untuk pengembangan. Tinjau dan ganti data tersebut sebelum penggunaan nyata.

5. Siapkan aset:

   ```powershell
   npm run build
   ```

## Konfigurasi penting

Konfigurasi aplikasi dibaca dari `.env` melalui berkas `config/`; jangan membaca nilai lingkungan langsung dari kode aplikasi.

- Database menggunakan MySQL. Pengujian juga menggunakan MySQL dan nama database tes `pendataan_rt_test` yang ditentukan di `phpunit.xml`; siapkan database tes terpisah sebelum menjalankan suite.
- Session default menggunakan file dengan masa berlaku 120 menit. Untuk produksi HTTPS, atur `SESSION_SECURE_COOKIE=true`.
- Queue default menggunakan database. Jalankan worker agar notifikasi reset kata sandi yang diantrikan dapat diproses.
- Mail default diarahkan ke log; sesuaikan konfigurasi mail jika ingin mengirim email sungguhan.
- `OCR_SERVICE_URL` dan `OCR_SERVICE_KEY` menghubungkan Laravel ke layanan FastAPI OCR. Atur juga `OCR_TIMEOUT` (30 detik per percobaan), `OCR_RETRIES` (1), dan `OCR_RETRY_DELAY_MS` (1000) sesuai lingkungan.
- Dokumen identitas menggunakan disk privat; jangan menambahkan disk tersebut ke tautan publik.
- Agar foto unggahan hingga 5 MB dapat diterima, atur PHP `upload_max_filesize` minimal `6M`, `post_max_size` minimal `8M`, `memory_limit` minimal `256M`, dan `max_execution_time` minimal `90`.

Jangan membagikan atau mengomit `.env`, kredensial database, kunci OCR, maupun kata sandi awal.

## Menjalankan aplikasi

Jalankan server Laravel:

```powershell
php artisan serve
```

Untuk pengembangan frontend, jalankan di terminal terpisah:

```powershell
npm run dev
```

Karena queue menggunakan driver database secara default, jalankan worker di terminal lain jika ingin memproses notifikasi:

```powershell
php artisan queue:work
```

## Pengujian dan pemeriksaan

```powershell
php artisan test
vendor\bin\pint --test
npm run build
```

Suite pengujian memakai MySQL (`pendataan_rt_test`), bukan SQLite. Sesuaikan kredensial MySQL lingkungan lokal agar pengujian dapat terhubung ke database tersebut.

## Dokumentasi API

Endpoint JSON aplikasi bersifat internal, menggunakan sesi login dan perlindungan CSRF, serta bukan API publik. Dokumentasi OpenAPI lokal dibuat dengan Scramble; jangan menambahkan autentikasi Bearer atau JWT.

- Validasi input menggunakan Form Request.
- Respons memakai `JsonResource`, `ResourceCollection`, atau bentuk respons yang dinyatakan jelas.
- Ringkasan operasi berbahasa Indonesia dan mencantumkan kode requirement.
- Dokumentasikan respons galat yang tidak dapat disimpulkan otomatis.
- Gunakan tag `OCR`, `DataTables`, atau `Keamanan` sesuai kelompok endpoint.
- Jangan memasukkan data pribadi nyata ke contoh; NIK ditampilkan dalam bentuk masking atau memakai nilai rekaan.

Dokumentasi API tersedia di `/docs/api` dan `/docs/api.json` hanya pada lingkungan lokal dan pengujian. Operasi `POST /ocr/ekstrak` didokumentasikan dengan autentikasi sesi dan token CSRF.

## Struktur direktori

```text
app/
  Enums/                 Enum domain
  Http/Controllers/      Penerima request dan penghubung ke layanan/model
  Http/Middleware/       Pemeriksaan autentikasi, peran, status akun, dan sesi
  Http/Requests/         Validasi request yang memakai Form Request
  Models/                Model Eloquent dan relasi domain
  Notifications/         Notifikasi, termasuk reset kata sandi
  Services/              Layanan autentikasi, kata sandi, audit, NIK, gambar, dan OCR
config/                  Konfigurasi aplikasi
database/
  factories/             Factory untuk data pengujian
  migrations/            Definisi skema
  seeders/               Data awal/pengembangan
resources/
  css/ js/               Aset frontend
  views/                 Halaman, layout, dan komponen Blade
routes/                  Rute web dan console
tests/                   Tes unit dan feature
```

## Panduan komponen

- [Controllers](app/Http/Controllers/README.md) — request, validasi, dan alur fitur.
- [Models](app/Models/README.md) — tabel domain, relasi Eloquent, dan casts.
- [Services](app/Services/README.md) — operasi autentikasi, kata sandi, audit, dan penguncian NIK.
- [Routes](routes/README.md) — URI, nama rute, middleware, dan controller tujuan.
- [Resources](resources/README.md) — tampilan Blade, komponen, dan aset frontend.
