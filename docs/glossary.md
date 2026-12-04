# Glosarium

Tujuan dokumen ini adalah menyamakan arti istilah domain yang dipakai kode dan dokumentasi.

| Istilah | Arti pada aplikasi | Rujukan |
|---|---|---|
| `Penduduk` | Data warga resmi yang tersimpan dalam tabel/model `penduduk`, memiliki `id_kk` wajib setelah migration final. | `app/Models/Penduduk.php:32-75`, `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:35-40` |
| `PengajuanPendataan` | Catatan proses pengajuan dan status; bukan record Penduduk itu sendiri. | `app/Models/PengajuanPendataan.php:26-55`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:301-329` |
| `DataUsulan` | Data calon Penduduk yang diajukan dan dipakai saat keputusan. | `app/Models/DataUsulan.php:13-45` |
| `KartuKeluarga` / KK | Kelompok rumah tangga; setiap Penduduk punya FK `id_kk`; anggota disimpan sebagai Penduduk. | `app/Models/KartuKeluarga.php:21-46`, migration final `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:35-40` |
| `role_kk` | Atribut pada Penduduk untuk menandai `KepalaKeluarga` atau `Anggota`. | `database/migrations/2026_11_27_100003_create_penduduk_table.php:20-21`, `app/Models/KartuKeluarga.php:41-46` |
| `Wilayah` | Data alamat/ringkasan lokasi yang memiliki banyak KK; bukan relasi langsung final dari Penduduk. | `app/Models/Wilayah.php:15-26`, migration final `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:35-40` |
| `OCR` | Layanan untuk menghasilkan saran field identitas dari foto; bukan validasi keaslian. | `app/Http/Controllers/Publik/OcrController.php:23-30`, `../fast-api/src/ocr/service.py:42-74` |
| `Advisory lock` | Kunci DB per NIK/nomor dokumen untuk membatasi proses bersamaan dengan business key sama. | `app/Services/Nik/NikGuard.php:43-79`, `app/Services/Nik/DokumenIdentitasGuard.php:40-74` |
| `Private disk identitas` | Disk lokal privat untuk gambar identitas dan dokumen layanan. | `config/filesystems.php:52-57` |
| `Audit log` | Record peristiwa dengan aktor/aksi/target dan nilai perubahan yang disanitasi. | `app/Services/Audit/AuditLogger.php:20-42`, `app/Models/LogAktivitas.php:9-30` |
| `Soft delete` | Penghapusan logis melalui `deleted_at`, tersedia pada KK dan Penduduk. | `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:11-16`, `database/migrations/2026_11_27_100003_create_penduduk_table.php:24-27`, `app/Models/KartuKeluarga.php:16-20` |

Selanjutnya: [Indeks dokumentasi](README.md).
