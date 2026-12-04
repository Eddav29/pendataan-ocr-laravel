# 9. Layanan, Notifikasi, dan Laporan

Tujuan dokumen ini adalah menerangkan layanan administrasi yang terpisah dari pendataan warga.

## Pengajuan layanan oleh Warga

[TERVERIFIKASI] Warga melihat layanan aktif, mengisi kebutuhan/keterangan dan dokumen pendukung. Controller memastikan user punya Penduduk, membuat `PengajuanLayanan` status `Pending`, menyimpan metadata file pada disk `identitas`, dan menulis `RiwayatPengajuanLayanan`. Setelah transaction, notifikasi dikirim ke pemohon dan Ketua RT. Rujukan: `app/Http/Controllers/Warga/LayananAdministrasiController.php:28-49`, `app/Http/Controllers/Warga/LayananAdministrasiController.php:51-151`.

Dokumen jenis jpg/jpeg/png/pdf dibatasi 5 MB per file pada input pengajuan. Rujukan: `app/Http/Controllers/Warga/LayananAdministrasiController.php:59-63`.

## Pemrosesan Ketua RT

[TERVERIFIKASI] Ketua RT dapat mengubah status ke `Diproses`, meminta `Revisi`, menolak, menyelesaikan dan menyimpan dokumen keluaran. Masing-masing tindakan melakukan lock row, cek status yang diperbolehkan, transaksi, riwayat, audit, lalu notifikasi. Rujukan: `app/Http/Controllers/KetuaRt/LayananAdministrasiController.php:78-125`, `app/Http/Controllers/KetuaRt/LayananAdministrasiController.php:128-184`, `app/Http/Controllers/KetuaRt/LayananAdministrasiController.php:186-244`, `app/Http/Controllers/KetuaRt/LayananAdministrasiController.php:246-320`.

Warga hanya dapat melihat pengajuan miliknya; download keluaran menuntut pemilik, dokumen yang sama dengan pengajuan, jenis keluaran, dan status selesai. Ketua RT juga memiliki akses download dokumen setelah pemeriksaan role dan keterkaitan ID. Rujukan: `app/Http/Controllers/Warga/LayananAdministrasiController.php:154-165`, `app/Http/Controllers/Warga/LayananAdministrasiController.php:249-263`, `app/Http/Controllers/KetuaRt/LayananAdministrasiController.php:322-335`.

## Notifikasi aplikasi

[TERVERIFIKASI] `NotifikasiService` menyimpan notifikasi lewat mekanisme notification Laravel, menghindari pengiriman duplikat yang belum dibaca dalam jendela maksimum 100 notifikasi, dan dapat mengirim ke akun Ketua RT aktif. Rujukan: `app/Services/Notifikasi/NotifikasiService.php:10-38`.

Penerima melihat notifikasi miliknya sendiri; route berada di group `auth` dan controller mengakses relasi notifikasi dari user yang sedang login. Rujukan: `routes/web.php:69-73`, `app/Http/Controllers/NotifikasiController.php:13-46`.

## Laporan

[TERVERIFIKASI] `LaporanRtService::ringkas()` menghasilkan total Penduduk/KK, jumlah anggota, status pengajuan pada periode, tren harian dan rekap per wilayah. Controller menampilkan laporan serta mengekspor ringkasan ke CSV. Rujukan: `app/Services/Laporan/LaporanRtService.php:19-90`, `app/Http/Controllers/KetuaRt/LaporanController.php:14-68`, `routes/web.php:169-172`.

## Audit logging

[TERVERIFIKASI] `AuditLogger` menulis kategori, aksi, aktor, target dan perubahan lama/baru. Sanitasi membuang kunci password/token dan mem-mask nilai NIK yang terdeteksi dalam bentuk 16 digit. Keputusan pendataan dan layanan menggunakannya. Rujukan: `app/Services/Audit/AuditLogger.php:20-42`, `app/Services/Audit/AuditLogger.php:49-85`, `app/Http/Controllers/PendataanController.php:315-323`, `app/Http/Controllers/KetuaRt/LayananAdministrasiController.php:107-115`.

[TIDAK DITEMUKAN] Halaman pencarian/ekspor audit log tidak ditemukan di `routes/web.php:24-182`; fungsi logging saja bukan fitur penelusuran audit oleh pengguna.

Selanjutnya: [Modul OCR](10-modul-ocr.md).
