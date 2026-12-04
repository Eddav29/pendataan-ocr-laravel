# 11. Keamanan dan Keterbatasan

Tujuan dokumen ini adalah merangkum kontrol yang terlihat pada implementasi dan hal-hal yang belum dapat dinyatakan aman hanya dari source.

## Akses dan sesi

[TERVERIFIKASI] Routes berbasis role memakai middleware server-side; KK Warga dicek berdasarkan relasi kepala dan KK; detail pengajuan layanan serta download dibatasi ke pemilik. Rujukan: `routes/web.php:90-173`, `app/Http/Controllers/KartuKeluargaController.php:250-265`, `app/Http/Controllers/Warga/LayananAdministrasiController.php:154-165`, `app/Http/Controllers/Warga/LayananAdministrasiController.php:249-263`.

## Penyimpanan file pribadi

[TERVERIFIKASI] Disk `identitas` berakar di `storage/app/private/identitas`, sedangkan symlink publik hanya menunjuk `storage/app/public`. File dokumen didownload melalui controller yang melakukan pemeriksaan role/ownership. Rujukan: `config/filesystems.php:52-57`, `config/filesystems.php:85-87`, `app/Http/Controllers/Warga/LayananAdministrasiController.php:249-263`.

## Data sensitif dan log

[TERVERIFIKASI] `AuditLogger` membuang kunci yang memuat password/token dan mem-mask pola NIK 16 digit; `OcrClient` menulis request id, jenis/status/durasi dan metadata galat, bukan nilai OCR. Rujukan: `app/Services/Audit/AuditLogger.php:49-85`, `app/Services/Ocr/OcrClient.php:185-191`, `app/Services/Ocr/OcrClient.php:338-352`.

Batas sanitasi harus dipahami: filter audit yang terlihat secara eksplisit mengenali password/token dan NIK; itu tidak membuktikan semua data arbitrary aman untuk dikirim ke logger. Controller harus terus menghindari pengiriman payload dokumen mentah.

## Batas upload dan OCR

[TERVERIFIKASI] Laravel memeriksa MIME hasil finfo, pixel limit, dimensi minimum dan maximum file setelah encoding. FastAPI membatasi request streaming, memeriksa multipart dan image dimensions. Rujukan: `app/Services/Berkas/PengolahGambar.php:14-90`, `../fast-api/src/ocr/upload.py:37-88`, `../fast-api/src/ocr/dependencies.py:16-46`.

## Integritas data

[TERVERIFIKASI] Approval dan operasi layanan memakai transaction/row lock; unique NIK terpasang di skema dan advisory locks ada untuk NIK/dokumen. Penguncian KK digunakan saat perpindahan serta pergantian kepala. Rujukan: `app/Http/Controllers/PendataanController.php:238-323`, `app/Services/Nik/NikGuard.php:43-79`, `app/Services/Nik/DokumenIdentitasGuard.php:40-74`, `app/Http/Controllers/KartuKeluargaController.php:204-219`, `app/Http/Controllers/KartuKeluargaController.php:232-245`.


## Yang belum dapat dibuktikan dari repository

- [TIDAK DITEMUKAN] Pengaturan runtime produksi seperti `APP_DEBUG`, TLS, cookie secure, firewall, reverse proxy trust, backup/encryption, storage permission aktual, dan rotasi log tidak dapat dipastikan dari source yang dibaca. Jangan menganggap konfigurasi produksi telah benar.
- [TIDAK DITEMUKAN] Route halaman audit untuk menampilkan/mengekspor `LogAktivitas` tidak tampak di `routes/web.php:24-182`.
- [TERVERIFIKASI] Tidak ditemukan modul role Sekretaris di enum `app/Enums/RoleUser.php:7-18`.
- [TERVERIFIKASI] FastAPI `/docs` dan OpenAPI dinyalakan pada environment `local`/`staging`, sedangkan production mematikannya (`../fast-api/src/main.py:47-68`). Nilai environment runtime tidak diperiksa.
- [TERVERIFIKASI] Model FastAPI perlu bobot YOLO yang tidak di-commit dan cache PaddleX; README FastAPI menyebut `model/` di-ignore dan download model memerlukan persiapan. Rujukan: `../fast-api/README.md:43-63`, `../fast-api/README.md:198-209`.

## Kesimpulan

Source menunjukkan sejumlah kontrol spesifik, tetapi ini bukan sertifikasi OWASP atau verifikasi deployment. Nilai konfigurasi runtime dan operasional harus diperiksa pada lingkungan yang tepat tanpa menyalin rahasia ke dokumentasi.

Selanjutnya: [Panduan membaca source code](12-panduan-membaca-source-code.md).
