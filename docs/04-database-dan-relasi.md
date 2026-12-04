# 4. Database dan Relasi

Tujuan dokumen ini adalah menjelaskan tabel berdasarkan migrations, bukan menebak skema dari nama model.

## Peta relasi utama

```mermaid
erDiagram
    WILAYAH ||--o{ KARTU_KELUARGA : memuat
    KARTU_KELUARGA ||--o{ PENDUDUK : memiliki
    USERS o|--o| PENDUDUK : terhubung
    USERS ||--o{ PENGAJUAN_PENDATAAN : membuat
    PENGAJUAN_PENDATAAN ||--|| DATA_USULAN : menyimpan
    PENGAJUAN_PENDATAAN ||--o{ DOKUMEN_IDENTITAS : melampirkan
    PENGAJUAN_PENDATAAN ||--o{ REVISI_PENGAJUAN : mencatat
    USERS ||--o{ LOG_AKTIVITAS : bertindak
    LAYANAN_ADMINISTRASI ||--o{ PENGAJUAN_LAYANAN : menerima
    USERS ||--o{ PENGAJUAN_LAYANAN : mengajukan
    PENGAJUAN_LAYANAN ||--o{ DOKUMEN_LAYANAN : melampirkan
    PENGAJUAN_LAYANAN ||--o{ RIWAYAT_PENGAJUAN_LAYANAN : memiliki
```

[TERVERIFIKASI] Setiap `PENDUDUK` wajib merujuk satu `KARTU_KELUARGA`, tetapi KK dapat sementara belum memiliki anggota. Migration final membuang `penduduk.id_wilayah` sehingga konteks wilayah Penduduk berasal dari KK. Diagram merangkum FK migrations, bukan semua kolom. Rujukan: `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:11-20`, `database/migrations/2026_11_27_100003_create_penduduk_table.php:12-34`, `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:14-40`.

## Tabel identitas dan rumah tangga

| Tabel | Kolom penting dan relasi | Perilaku penghapusan |
|---|---|---|
| `wilayah` | `id_wilayah`, `nama_jalan`, `nomor_rumah`, `blok`, `rt`, `rw`; kombinasi alamat unique. Satu wilayah punya banyak KK. | FK KK memakai `restrictOnDelete`. `database/migrations/2026_11_27_100001_create_wilayah_table.php:11-21`, `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:18-20`. |
| `kartu_keluarga` | `id_kk`, `nomor_kk` nullable dan unique, `id_wilayah`, `deleted_at`. | Soft delete tidak menghapus row/unique index, sehingga nomor KK yang terisi tetap tertahan dan tidak bisa dipakai ulang selama row masih ada; FK wilayah restrict. `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:11-20`. |
| `penduduk` | `id_penduduk`, `nik` unique, biodata, `role_kk`, `id_kk` yang kini not-null, serta field dokumen/identitas tambahan. | Soft deletes; FK KK restrict. `database/migrations/2026_11_27_100003_create_penduduk_table.php:12-40`, `database/migrations/2026_12_01_150000_adjust_dynamic_registration_fields.php:22-48`, `database/migrations/2026_12_01_160000_add_golongan_sim_fields.php:10-18`, `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:35-40`. |
| `users` | `id_user`, `email` unique, `password_hash`, `role_user`, integer `status_aktif`, nullable unique `id_penduduk`. | Saat Penduduk dihapus secara fisik, FK `nullOnDelete`; status role dan angka dibatasi check constraint. `database/migrations/2026_11_27_100004_create_users_table.php:12-26`. |

[TERVERIFIKASI] `role_kk` adalah sumber identifikasi kepala KK; relasi `kepalaKeluarga()` mencari baris `Penduduk` dengan role itu, bukan kolom kepala terpisah. Rujukan: `app/Models/KartuKeluarga.php:41-46`.


## Tabel pengajuan pendataan

| Tabel | Fungsi/skema penting | Rujukan |
|---|---|---|
| `pengajuan_pendataan` | Status, jenis, timestamps keputusan, pemohon/validator, target KK/Penduduk, `nik_aktif`; unique NIK aktif dan check nilai enum. | `database/migrations/2026_11_27_100005_create_pengajuan_pendataan_table.php:12-42` |
| `data_usulan` | Satu record per pengajuan (`id_pengajuan` primary/FK); data calon Penduduk, KK/wilayah tujuan dan field identity. | `database/migrations/2026_11_27_100006_create_data_usulan_table.php:12-38`, `database/migrations/2026_12_01_150000_adjust_dynamic_registration_fields.php:31-38`, `database/migrations/2026_12_01_160000_add_golongan_sim_fields.php:16-18` |
| `dokumen_identitas` | Jenis dokumen, nomor, private file path, waktu upload; FK cascade ke pengajuan. | `database/migrations/2026_11_27_100007_create_dokumen_identitas_table.php:12-24` |
| `revisi_pengajuan` | Catatan, snapshot data sebelum/sesudah dan waktu; FK pengajuan cascade, validator null on delete. | `database/migrations/2026_11_30_003053_create_revisi_pengajuan_table.php:14-27` |

[TERVERIFIKASI] `pengajuan_pendataan` memiliki status `Pending`, `Revisi`, `Disetujui`, `Ditolak`; `data_usulan` tetap merupakan usulan hingga approval membentuk `penduduk`. Rujukan: `database/migrations/2026_11_27_100005_create_pengajuan_pendataan_table.php:38-42`, `app/Http/Controllers/PendataanController.php:254-313`.

## Tabel layanan, notifikasi dan audit

| Tabel | Fungsi | Rujukan |
|---|---|---|
| `layanan_administrasi` | Jenis layanan dengan kode, nama, persyaratan, `aktif`. | `database/migrations/2026_12_01_100001_create_administrasi_layanan_tables.php:14-22` |
| `pengajuan_layanan` | Pengajuan warga, status dan JSON `data_pengajuan`; relasi pemohon, Penduduk, validator, layanan. | `database/migrations/2026_12_01_100001_create_administrasi_layanan_tables.php:24-47` |
| `dokumen_layanan` | Metadata dokumen input/output, FK cascade ke pengajuan layanan. | `database/migrations/2026_12_01_100001_create_administrasi_layanan_tables.php:49-62` |
| `riwayat_pengajuan_layanan` | Status/catatan pada waktu tertentu, terkait user opsional. | `database/migrations/2026_12_01_100001_create_administrasi_layanan_tables.php:64-78` |
| `notifications` | UUID, polymorphic `notifiable`, payload data, `read_at`. | `database/migrations/2026_12_01_120000_create_notifications_table.php:13-20` |
| `log_aktivitas` | Aktor, kategori/aksi, target, IP, nilai lama/baru JSON. | `database/migrations/2026_11_27_100008_create_log_aktivitas_table.php:12-32` |

## Contoh perjalanan field

[TERVERIFIKASI] Pada wizard, field `nama_lengkap`, `nik`, jenis hunian, dan KK divalidasi dalam `PendataanOtomatisController::kirim()`. Controller membuat User/pengajuan dan menyimpan biodata pada `data_usulan`; setelah approval, `PendataanController::approve()` memindahkan nilai terpilih menjadi record `Penduduk`. Rujukan: `app/Http/Controllers/Publik/PendataanOtomatisController.php:150-190`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:292-329`, `app/Http/Controllers/PendataanController.php:254-293`.

Contoh identitas pada contoh skenario harus sintetis; jangan gunakan NIK nyata.

Selanjutnya: [Alur bisnis](05-alur-bisnis.md).
