# 8. Modul Kartu Keluarga

Tujuan dokumen ini adalah menjelaskan hubungan KK dan Penduduk, akses Warga, serta operasi Ketua RT.

## Model dan relasi

[TERVERIFIKASI] `KartuKeluarga` mempunyai `id_kk`, `nomor_kk`, `id_wilayah`, soft deletes; `anggota()` adalah `hasMany(Penduduk)`, `kepalaKeluarga()` adalah `hasOne` tersaring `role_kk=KepalaKeluarga`. Model Penduduk memakai FK `id_kk`; migration final mewajibkannya. Rujukan: `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:11-20`, `app/Models/KartuKeluarga.php:15-46`, `app/Models/Penduduk.php:65-75`, `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:35-40`.

`role_kk` merupakan sumber kebenaran identifikasi kepala keluarga. Skema yang diaudit tidak memiliki `kepala_keluarga_id` redundan. Rujukan: `database/migrations/2026_11_27_100003_create_penduduk_table.php:20-24`, `app/Models/KartuKeluarga.php:41-46`.

## Melihat KK dan mendaftarkan anggota

[TERVERIFIKASI] Warga hanya dapat melihat/mengajukan anggota pada KK yang ia kelola sebagai Kepala Keluarga. `show`, `createAnggota`, dan `storeAnggota` menjalankan `otorisasiKk()`. Form member mengharuskan `role_kk=Anggota`, memakai `NikGuard`, membuat pengajuan `TambahAnggota` + `DataUsulan`, dan menunggu keputusan; Penduduk belum langsung dibuat. Rujukan: `app/Http/Controllers/KartuKeluargaController.php:29-55`, `app/Http/Controllers/KartuKeluargaController.php:58-78`, `app/Http/Controllers/KartuKeluargaController.php:79-155`, `app/Http/Controllers/KartuKeluargaController.php:250-265`.

## Operasi Ketua RT

[TERVERIFIKASI] Endpoint khusus Ketua RT tersedia untuk mengeluarkan/memindahkan anggota dan menetapkan kepala. `keluarkanAnggota()` memanggil `pindahkanAnggota()`, sehingga pada implementasi ini “keluarkan” berarti pindah ke KK tujuan (termasuk KK baru), bukan menghapus record Penduduk. Operasi menolak kepala KK, memvalidasi sumber/tujuan dan menjalankan transaction serta lock untuk KK/Penduduk saat transfer. Rujukan: `routes/web.php:149-154`, `app/Http/Controllers/KartuKeluargaController.php:179-222`.

[TERVERIFIKASI] Pergantian kepala mengunci KK dan baris anggota, mengatur role anggota pada KK menjadi `Anggota`, lalu memberi role `KepalaKeluarga` kepada Penduduk pilihan dalam satu transaction. Rujukan: `app/Http/Controllers/KartuKeluargaController.php:224-247`.

[TERVERIFIKASI] Validasi manual pembuatan Penduduk oleh Ketua RT memastikan KK valid dan memeriksa agar KK tidak punya kepala lain. `role_kk` tidak diduplikasi ke relasi kepala tersendiri. Rujukan: `app/Services/Penduduk/PendudukManagementService.php:15-23`, `app/Services/Penduduk/PendudukManagementService.php:56-85`.

## Soft delete dan batasan lifecycle

[TERVERIFIKASI] Migration `kartu_keluarga` punya `deleted_at` dan model memakai `SoftDeletes`. `nomor_kk` memiliki unique index; soft delete tidak menghapus row, sehingga nomor yang sudah tersimpan tetap tidak tersedia untuk KK lain. `Penduduk::kartuKeluarga()` menggunakan `withTrashed()` agar relasi ke KK terhapus masih dapat dibaca. Rujukan: `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:11-16`, `app/Models/KartuKeluarga.php:16-20`, `app/Models/Penduduk.php:71-75`.

[TIDAK DITEMUKAN] Route untuk archive/reactivate KK, standalone creation/edit KK number, atau alasan archive tidak ada dalam daftar routes yang diaudit. Tidak ada klaim bahwa KK kosong otomatis dihapus. Rujukan: `routes/web.php:117-173`.

## Tes yang membuktikan perilaku

Tes memverifikasi akses kepala hanya ke KK sendiri, Warga ditolak endpoint mutasi Ketua RT, perpindahan anggota mempertahankan Penduduk, kepala tidak dapat dipindah biasa, dan permintaan anggota baru tetap menjadi pengajuan Pending. Rujukan: `tests/Feature/WorkflowValidasiTest.php:131-151`, `tests/Feature/WorkflowValidasiTest.php:178-201`, `tests/Feature/WorkflowValidasiTest.php:203-271`, `tests/Feature/WorkflowValidasiTest.php:273-301`.

Selanjutnya: [Layanan, notifikasi, dan laporan](09-modul-layanan-notifikasi-laporan.md).
