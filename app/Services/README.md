# Services

Layanan di direktori ini menampung operasi aplikasi yang dipakai oleh controller atau komponen lain. Layanan bukan rute atau UI; alur HTTP yang memakainya dijelaskan pada [Controllers](../Http/Controllers/README.md).

## Layanan yang tersedia

| Layanan | Tanggung jawab |
|---|---|
| `Auth/AutentikasiService` | Memusatkan percobaan login, pembatasan percobaan gagal, dan respons autentikasi. Dipakai oleh `LoginController`. |
| `Auth/KataSandiService` | Memverifikasi kata sandi saat ini dan menangani penggantian kata sandi beserta pencatatan audit. Dipakai oleh `GantiKataSandiController`. |
| `Audit/AuditLogger` | Membuat baris `LogAktivitas`, memilih aktor, dan menyaring nilai sensitif sebelum disimpan. |
| `Nik/NikGuard` | Mengamankan operasi yang memeriksa keunikan NIK dengan advisory lock MySQL dan transaksi. |

## Interaksi dan batas transaksi

- `AutentikasiService` bekerja bersama guard Laravel dan `User`; pembatasan login menggunakan limiter aplikasi.
- `KataSandiService` bekerja pada akun yang sudah terautentikasi, melakukan verifikasi kata sandi, dan menggunakan audit untuk merekam hasil yang relevan tanpa mencatat rahasia.
- `AuditLogger` menulis ke model `LogAktivitas`, tetapi tidak membuka transaksi sendiri. Pemanggil mengendalikan transaksi agar perubahan data dan audit dapat berada pada batas transaksi yang sama bila diperlukan.
- `NikGuard` memakai koneksi MySQL yang sama untuk mengunci dan memeriksa NIK secara konsisten. Ini fondasi untuk mencegah pengajuan bersamaan memakai NIK yang sama.

`NikGuard` dan `AuditLogger` adalah layanan pendukung domain. Keberadaan layanan tersebut tidak berarti semua controller saat ini memanggilnya; lihat pemanggilan aktual pada controller sebelum menambahkan asumsi tentang alur tertentu.

## Yang belum ada

Tidak ditemukan `OcrClient` atau layanan bisnis untuk memanggil OCR. Variabel OCR di konfigurasi belum membentuk alur pemrosesan dokumen.
