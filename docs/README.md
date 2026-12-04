# Indeks Dokumentasi Teknis

Tujuan dokumen ini adalah memberi jalur baca bertahap untuk memahami perilaku aplikasi dari source aktual. Klaim memakai label `[TERVERIFIKASI]`, `[TIDAK DITEMUKAN]`, atau `[ASUMSI - PERLU KONFIRMASI]` dan dirujuk ke path serta rentang baris kode.

## Urutan baca

1. [Pengenalan sistem](01-pengenalan-sistem.md)
2. [Arsitektur dan komunikasi](02-arsitektur-sistem.md)
3. [Struktur project](03-struktur-project.md)
4. [Database dan relasi](04-database-dan-relasi.md)
5. [Alur bisnis](05-alur-bisnis.md)
6. [Autentikasi dan otorisasi](06-autentikasi-dan-otorisasi.md)
7. [Pendataan Penduduk](07-modul-pendataan.md)
8. [Kartu Keluarga](08-modul-kartu-keluarga.md)
9. [Layanan, notifikasi, dan laporan](09-modul-layanan-notifikasi-laporan.md)
10. [OCR](10-modul-ocr.md)
11. [Keamanan dan keterbatasan](11-keamanan-dan-keterbatasan.md)
12. [Panduan membaca source code](12-panduan-membaca-source-code.md)
13. [Glosarium](glossary.md)

Dokumen rencana manajemen administratif sebelumnya dipertahankan dan bukan deskripsi fitur yang sudah aktif: [ADMIN_MANAGEMENT_IMPLEMENTATION_PLAN.md](ADMIN_MANAGEMENT_IMPLEMENTATION_PLAN.md).

## Cara memakai rujukan

Format rujukan `path/ke/file.php:baris-awal-akhir` menunjuk lokasi implementasi yang menjadi dasar penjelasan. Migration menjadi sumber skema; bila konfigurasi atau README menyampaikan hal berbeda, perbedaan ditandai, bukan diasumsikan sudah selaras.

Selanjutnya: [Pengenalan sistem](01-pengenalan-sistem.md).
