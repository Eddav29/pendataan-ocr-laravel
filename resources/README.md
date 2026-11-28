# Resources

Direktori ini berisi sumber tampilan dan aset frontend. Controller memilih view Blade dan mengirim data; template merender data serta komponen UI. Aset CSS/JavaScript diproses melalui Vite Plus.

## Tampilan Blade

- `views/layouts/` — kerangka untuk halaman publik, warga, Ketua RT, dan halaman galat.
- `views/publik/` — beranda, login, permintaan reset, dan form atur ulang kata sandi.
- `views/akun/` — form ganti kata sandi akun.
- `views/warga/` dan `views/ketua-rt/` — dashboard sementara berdasarkan peran.
- `views/pendataan/` — form pengajuan dan tampilan statusnya.
- `views/components/form/` — komponen input form, termasuk label dan atribut aksesibilitas.
- `views/components/ui/` — komponen alert.
- `views/errors/` — halaman galat mandiri untuk 403, 404, 429, 500, dan 503.
- `views/welcome.blade.php` — view sambutan bawaan yang masih ada; rute `/` saat ini menggunakan halaman beranda publik.

Alur umumnya: rute memilih controller, controller menyiapkan data dan memilih view, lalu layout membungkus halaman dengan komponen bersama. Halaman pendataan menerima pilihan/data dari `PendataanController`; validasi dan penyimpanan tetap dilakukan server-side.

## Aset frontend

- `css/app.css` mengimpor Tailwind CSS 4 dan menjadi entry point stylesheet yang diproses build.
- `js/app.js` memuat perilaku frontend sederhana untuk mencegah pengiriman form berulang dan memulihkan tombol setelah halaman dipulihkan browser.
- `resources` dihubungkan ke konfigurasi Vite melalui `vite.config.js`; perintah build/dev tercantum pada [README utama](../README.md).

## Batasan UI

Halaman galat menggunakan layout khusus agar tidak bergantung pada layout terautentikasi. Tampilan tidak mengakses database; controller/model bertanggung jawab menyediakan data sebelum view dirender. Tidak ada framework JavaScript frontend terpisah yang digunakan oleh alur halaman ini.
