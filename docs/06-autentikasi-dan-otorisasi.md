# 6. Autentikasi dan Otorisasi

Tujuan dokumen ini adalah menerangkan bagaimana session login, status akun, role, dan kepemilikan data diperiksa.

## Login dan session

[TERVERIFIKASI] Form login divalidasi melalui `LoginRequest`, kemudian `AutentikasiService::masuk()` menggunakan `Auth::attempt` dengan email, password dan status aktif. Setelah berhasil, controller meregenerasi session; logout invalidates session dan regenerates CSRF token. Rujukan: `app/Http/Controllers/Auth/LoginController.php:17-49`, `app/Services/Auth/AutentikasiService.php:19-79`.

[TERVERIFIKASI] Percobaan login dibatasi berdasar email+IP: lima percobaan sebelum rate limit 60 detik, dengan log keamanan tanpa menyimpan password. Rujukan: `app/Services/Auth/AutentikasiService.php:19-34`, `app/Services/Auth/AutentikasiService.php:57-78`.

## Status akun

Nilai enum ialah `Nonaktif=0`, `Aktif=1`, `MenungguVerifikasiEmail=2`, `MenungguPersetujuan=3`. Rujukan: `app/Enums/StatusAkun.php:5-11`.

[TERVERIFIKASI] `AkunAktif` menolak selain status aktif dan memutus session; Warga juga harus sudah memiliki `id_penduduk`. Rujukan: `app/Http/Middleware/AkunAktif.php:17-45`. Pada approval pendataan awal, pemohon Warga ditautkan ke Penduduk dan statusnya menjadi Aktif (`app/Http/Controllers/PendataanController.php:295-313`).

## Role dan route

[TERVERIFIKASI] Role yang ada hanya `Warga` dan `KetuaRT` (`app/Enums/RoleUser.php:7-18`). Route dashboard Ketua RT dikelompokkan dengan `auth`, `akun.aktif`, `peran:KetuaRT`, dan `sandi.awal`; route Warga memakai pola serupa untuk Warga (`routes/web.php:90-116`). Bootstrap mendaftarkan alias middleware (`bootstrap/app.php:29-36`).

`Peran` memeriksa enum role server-side dan mengembalikan 403 bila role tidak cocok (`app/Http/Middleware/Peran.php:18-53`). Jangan mengandalkan menu yang disembunyikan di Blade sebagai pengganti pemeriksaan route.

## Otorisasi KK Warga

[TERVERIFIKASI] `otorisasiKk()` memberi Ketua RT akses pengelolaan lintas KK aplikasi. Untuk pengguna lain, akses diberikan hanya bila user memiliki Penduduk, record tersebut `KepalaKeluarga`, dan `id_kk` sama dengan KK yang diminta. Method dipanggil untuk show, tambah form, dan store anggota. Rujukan: `app/Http/Controllers/KartuKeluargaController.php:29-31`, `app/Http/Controllers/KartuKeluargaController.php:58-78`, `app/Http/Controllers/KartuKeluargaController.php:250-265`.

Operasi mutasi dan ganti kepala hanya memeriksa role `KetuaRT` pada controller (`app/Http/Controllers/KartuKeluargaController.php:184-247`).

## Pelacakan publik

[TERVERIFIKASI] Status dapat dicari dengan kode pengajuan, tetapi detail usulan dibuka setelah pemohon memberi access token. Sistem menyimpan hash token, memeriksa expiry/revocation, dan memakai `hash_equals`. Rujukan: `app/Http/Controllers/Publik/PelacakanPengajuanController.php:51-83`.

## Password

[TERVERIFIKASI] `User` menyembunyikan `password_hash` dan memakai cast `hashed`; Laravel mengambil kolom itu sebagai password auth melalui `getAuthPasswordName()`. Rujukan: `app/Models/User.php:34-56`. Kata sandi diubah lewat `KataSandiService`, yang memverifikasi password lama dan melakukan update dalam transaksi; audit tidak menyimpan password. Rujukan: `app/Services/Auth/KataSandiService.php:17-49`.

[TIDAK DITEMUKAN] Role Sekretaris dan kontrol akses role tersebut belum ada di enum atau routes yang dibaca. Rujukan: `app/Enums/RoleUser.php:7-18`, `routes/web.php:90-173`.

Selanjutnya: [Modul pendataan](07-modul-pendataan.md).
