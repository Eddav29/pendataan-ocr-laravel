# Controllers

Controller menerima request HTTP, memilih layanan atau model yang diperlukan, lalu mengembalikan view, redirect, atau respons yang sesuai. Rute dan middleware yang mengarah ke controller dijelaskan di [routes/README.md](../../../routes/README.md).

## Alur utama

### Login dan kata sandi

1. Rute tamu mengarahkan halaman masuk dan lupa kata sandi ke controller di `Auth/`.
2. `LoginController` memvalidasi kredensial, lalu mendelegasikan autentikasi ke `AutentikasiService`; setelah berhasil, sesi diperbarui. Logout hanya menerima POST dan mengakhiri sesi.
3. `LupaKataSandiController` meminta broker Laravel mengirim notifikasi reset. `AturUlangKataSandiController` menerima token dan kata sandi baru, lalu broker menyimpan perubahan.
4. `GantiKataSandiController` menghubungkan request ganti kata sandi dengan `KataSandiService`.

Form Request khusus login/reset/ganti kata sandi digunakan untuk validasi input. Tampilan terkait berada di `resources/views/publik/` dan `resources/views/akun/`.

### Pengajuan pendataan

`PendataanController` mengelola tiga tahap:

1. `create()` menyiapkan data pilihan seperti wilayah dan kartu keluarga untuk form.
2. `store()` memvalidasi data pengajuan, lalu menyimpan `PengajuanPendataan` beserta `DataUsulan` dalam transaksi.
3. `status()` menampilkan status pengajuan kepada pemiliknya; `approve()` menjalankan alur persetujuan Ketua RT dan membuat atau memperbarui data resmi sesuai jenis pengajuan.

Data utama dibaca/ditulis melalui model Eloquent. Form dan halaman status berada di `resources/views/pendataan/`. Persetujuan dibatasi oleh pemeriksaan akses pada alur controller; rute pengajuan juga mensyaratkan autentikasi dan kata sandi awal sudah ditangani.

### Halaman dashboard dan publik

- `Publik/BerandaController` menampilkan halaman beranda.
- `Warga/DashboardController` dan `KetuaRt/DashboardController` menampilkan dashboard sementara per peran.
- `Controller.php` adalah kelas dasar controller aplikasi.

## Peta berkas

| Berkas | Tanggung jawab |
|---|---|
| `Auth/LoginController.php` | Form login, proses masuk, dan logout. |
| `Auth/LupaKataSandiController.php` | Form dan permintaan reset kata sandi. |
| `Auth/AturUlangKataSandiController.php` | Form dan pengiriman token reset kata sandi. |
| `Auth/GantiKataSandiController.php` | Form dan proses ganti kata sandi akun. |
| `PendataanController.php` | Form pengajuan, penyimpanan usulan, pemeriksaan status, dan persetujuan. |
| `Publik/BerandaController.php` | Halaman publik utama. |
| `Warga/DashboardController.php` | Dashboard warga sementara. |
| `KetuaRt/DashboardController.php` | Dashboard Ketua RT sementara. |

## Batas tanggung jawab

Controller mengatur alur HTTP; autentikasi dan kata sandi ditangani lebih lanjut oleh [services](../../Services/README.md). Skema dan relasi data berada di [models](../../Models/README.md). Konfigurasi OCR tersedia, tetapi belum ada controller atau alur OCR.
