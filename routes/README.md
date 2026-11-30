# Routes

Rute web didefinisikan di `web.php`. Rute menunjuk ke controller dan menetapkan middleware untuk autentikasi, status akun, peran, kata sandi awal, serta pembatasan request. Daftar runtime dapat diperiksa dengan `php artisan route:list --except-vendor`.

## Kelompok rute web

| URI | Metode | Nama rute | Akses dan tujuan |
|---|---|---|---|
| `/` | GET | `beranda` | Publik; `Publik\BerandaController`. |
| `/ocr/ekstrak` | POST | `ocr.ekstrak` | Publik dengan sesi dan CSRF; `Publik\OcrController`, memakai `throttle:ocr`. |
| `/masuk` | GET, POST | `login`, `login.proses` | Tamu; `LoginController`. POST memakai `throttle:login`. |
| `/lupa-kata-sandi` | GET, POST | `password.request`, `password.email` | Tamu; `LupaKataSandiController`. POST memakai `throttle:lupa-kata-sandi`. |
| `/atur-ulang-kata-sandi/{token}` | GET | `password.reset` | Tamu; form reset melalui `AturUlangKataSandiController`. |
| `/atur-ulang-kata-sandi` | POST | `password.update` | Tamu; pengiriman token reset dan kata sandi baru. |
| `/keluar` | POST | `logout` | Pengguna terautentikasi; `LoginController`. |
| `/akun/kata-sandi` | GET, PUT | `akun.kata-sandi`, `akun.kata-sandi.perbarui` | `auth` dan `akun.aktif`; PUT juga `throttle:reauth`. |
| `/warga/dashboard` | GET | `warga.dashboard` | `auth`, `akun.aktif`, `peran:Warga`, `sandi.awal`. Dashboard sementara. |
| `/ketua-rt/dashboard` | GET | `ketua-rt.dashboard` | `auth`, `akun.aktif`, `peran:KetuaRT`, `sandi.awal`. Dashboard sementara. |
| `/pendataan` | GET, POST | `pendataan.create`, `pendataan.store` | `auth` dan `sandi.awal`; `PendataanController`. |
| `/pendataan/{pengajuan:id_pengajuan}/status` | GET | `pendataan.status` | `auth` dan `sandi.awal`; status pengajuan. |
| `/pendataan/{pengajuan:id_pengajuan}/setujui` | POST | `pendataan.approve` | `auth` dan `sandi.awal`; `PendataanController` memproses persetujuan. |

`routes/console.php` hanya mendaftarkan perintah console bawaan `inspire`; tidak ada jadwal aplikasi yang didefinisikan di sana.

## Cara membaca alur akses

- Middleware `guest` membatasi halaman autentikasi kepada pengunjung yang belum login.
- Perubahan kata sandi mensyaratkan login dan akun aktif. Middleware `sandi.awal` tidak diterapkan ke grup penggantian kata sandi agar pengguna dapat menyelesaikan kewajiban mengganti kata sandi awal.
- Dashboard membatasi peran secara eksplisit. Rute pendataan menggunakan autentikasi dan `sandi.awal`; otorisasi operasi persetujuan diperiksa pada alur controller.
- Rute logout hanya menerima POST.
- OCR tersedia untuk tamu maupun pengguna login. Foto dinormalisasi dan disimpan sementara di disk privat; kegagalan layanan mengembalikan mode manual.

Rute penggantian kata sandi akun dan dashboard diberi anotasi `[PROPOSED]` pada `web.php`; tanda tersebut dipertahankan dari komentar sumber untuk membedakannya sebagai rute usulan.

## Dokumentasi API

Scramble menyediakan `/docs/api` dan `/docs/api.json` hanya untuk lingkungan lokal dan testing. Endpoint `POST /ocr/ekstrak` didokumentasikan dengan skema multipart dan CSRF. Konvensi endpoint JSON internal tetap tercatat di [README utama](../README.md).
