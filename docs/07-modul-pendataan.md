# 7. Modul Pendataan

Tujuan dokumen ini adalah menelusuri dua jalur input data Penduduk: pengajuan bertahap dan pencatatan manual Ketua RT.

## Pengajuan PendataanController

[TERVERIFIKASI] `/pendataan` adalah alur untuk user terautentikasi yang belum terhubung dengan Penduduk. `store()` menolak user bila `id_penduduk` tidak null sebelum menerima data. Route memakai `auth` dan `sandi.awal`; tidak ada middleware `peran:Warga` pada group tersebut, sehingga source tidak membatasi endpoint ini hanya pada enum role Warga. Rujukan: `routes/web.php:175-182`, `app/Http/Controllers/PendataanController.php:51-60`.

Form memvalidasi wilayah, pilihan KK dan biodata, menentukan jenis pengajuan, lalu di dalam transaksi membuat `PengajuanPendataan` dan `DataUsulan`. Identitas dijaga lewat `NikGuard` untuk KTP atau `DokumenIdentitasGuard` untuk SIM/KTM. Rujukan: `app/Http/Controllers/PendataanController.php:61-152`, `app/Http/Controllers/PendataanController.php:154-193`.

## Pengajuan otomatis publik

[TERVERIFIKASI] Wizard publik bertahap memilih alamat, status hunian, kategori dan KK melalui endpoint POST. `kirim()` mengulang validasi input sisi server, menolak pilihan wizard yang tidak konsisten, memetakan identitas, lalu menulis akun serta usulan. Rujukan: `routes/web.php:30-40`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:56-140`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:149-252`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:292-329`.

Jenis pengajuan dipilih berdasarkan pilihan KK: `TambahAnggota` untuk KK existing, `TambahKK` untuk KK baru bagi penghuni tetap, dan `PendataanAwal` untuk kondisi lainnya. Pembuatan Penduduk formal terjadi pada approval, bukan saat pengajuan. Rujukan: `app/Http/Controllers/Publik/PendataanOtomatisController.php:244-252`, `app/Http/Controllers/PendataanController.php:254-313`.

## Tabel data dan field dokumen

`data_usulan` menyimpan snapshot/usulan; `Penduduk` menyimpan data resmi. Migration menambah field `nim`, `nomor_sim`, alamat, kampus, pekerjaan dan kategori pada tabel terkait. Rujukan: `database/migrations/2026_11_27_100006_create_data_usulan_table.php:12-33`, `database/migrations/2026_12_01_150000_adjust_dynamic_registration_fields.php:22-38`, `database/migrations/2026_12_01_160000_add_golongan_sim_fields.php:13-18`.

[TERVERIFIKASI] Penduduk mempunyai FK KK wajib setelah migration final. Controller approval mengisi `id_kk` dari KK tujuan atau KK baru (`database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:35-40`, `app/Http/Controllers/PendataanController.php:260-293`).

## Duplikasi identitas

`NikGuard` menggunakan key unik NIK dan memeriksa Penduduk serta pengajuan Pending/Revisi. `DokumenIdentitasGuard` menormalkan SIM/KTM, memetakan source field (`nomor_sim`, `nim`, `nik`) dan memeriksa Penduduk serta pengajuan berstatus Pending, Revisi, atau Disetujui. Rujukan: `app/Services/Nik/NikGuard.php:27-40`, `app/Services/Nik/NikGuard.php:82-116`, `app/Services/Nik/DokumenIdentitasGuard.php:23-37`, `app/Services/Nik/DokumenIdentitasGuard.php:81-125`.

## Pencatatan manual Ketua RT

[TERVERIFIKASI] Dashboard Ketua RT punya route tambah/edit/hapus Penduduk. `PendudukManagementService` menolak KK yang tidak valid, mengunci KK saat memeriksa keunikan kepala, dan method delete selalu melempar validation error karena Penduduk wajib terhubung ke KK; route hapus tidak melakukan soft delete. Rujukan: `routes/web.php:125-140`, `app/Http/Controllers/KetuaRt/DashboardController.php:204-252`, `app/Services/Penduduk/PendudukManagementService.php:15-85`.

## Tes yang mendukung penjelasan

`WorkflowValidasiTest` menguji bahwa pengajuan ditolak tidak membuat Penduduk, approval berulang tidak menggandakan record, pengguna yang sudah tertaut tidak bisa mengirim pendataan diri, dan anggota KK diajukan tanpa dibuat sebagai Penduduk langsung. Rujukan: `tests/Feature/WorkflowValidasiTest.php:96-129`, `tests/Feature/WorkflowValidasiTest.php:153-176`, `tests/Feature/WorkflowValidasiTest.php:273-301`.

Selanjutnya: [Modul Kartu Keluarga](08-modul-kartu-keluarga.md).
