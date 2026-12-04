# 1. Pengenalan Sistem

Tujuan dokumen ini adalah mengenalkan lingkup fitur dan istilah inti sebelum mengikuti detail komponen.

## Masalah yang ditangani

[TERVERIFIKASI] Aplikasi mengelola alur pengajuan dan validasi data warga di lingkungan RT, dengan data usulan terpisah dari data Penduduk resmi sampai disetujui. Source README menjelaskan fungsi umum tersebut, sementara pemisahan tabel terlihat pada alur simpan usulan dan approval. Rujukan: `README.md:1-5`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:301-329`, `app/Http/Controllers/PendataanController.php:254-313`.

## Peran dan modul

[TERVERIFIKASI] Enum role aplikasi hanya memiliki `Warga` dan `KetuaRT`. Alur pengajuan layanan dan KK membatasi tindakan lewat group middleware serta pemeriksaan tambahan di controller. Rujukan: `app/Enums/RoleUser.php:7-18`, `routes/web.php:93-173`, `app/Http/Controllers/KartuKeluargaController.php:250-265`.

Modul yang dapat ditelusuri adalah autentikasi, pendataan/pengajuan, KK, OCR, layanan administrasi, notifikasi, laporan, dan pengelolaan Penduduk. Rujukan: `routes/web.php:24-182`, `app/Http/Controllers/KetuaRt/DashboardController.php:33-115`.

## Prinsip memahami hasil OCR

[TERVERIFIKASI] OCR mengembalikan `saran`, `periksa_kembali`, `kosong`, dan status ekstraksi. API Laravel memberi `Cache-Control: no-store`; hasil menjadi masukan formulir dan tidak dibuat otomatis menjadi Penduduk. Rujukan: `app/Http/Controllers/Publik/OcrController.php:23-61`, `app/Services/Ocr/OcrResultMapper.php:57-89`, `app/Http/Controllers/PendataanController.php:269-293`.

## Yang belum menjadi fitur aplikasi

[TIDAK DITEMUKAN] Dalam rute yang ditinjau tidak ada modul CRUD Wilayah, direktori/manajemen akun oleh Ketua RT, role Sekretaris, halaman log aktivitas, atau archive KK. `LogAktivitas` dan `AuditLogger` tersedia sebagai komponen pencatatan, tetapi keberadaan model/logger bukan bukti adanya halaman audit. Rujukan rute: `routes/web.php:24-182`; model: `app/Models/LogAktivitas.php:9-36`; logger: `app/Services/Audit/AuditLogger.php:14-42`.

## Ringkasan sederhana

Pengguna mengirim usulan, Ketua RT memeriksanya, dan hanya approval yang membentuk data resmi. Relasi KK menentukan rumah tangga Penduduk; OCR hanya membantu mengisi form. Penjelasan tiap alur ada di [alur bisnis](05-alur-bisnis.md).

Selanjutnya: [Arsitektur dan komunikasi](02-arsitektur-sistem.md).
