# Audit Tahap 1 — Fungsi dan Arsitektur

## Ringkasan

Aplikasi memisahkan alur web ke controller publik, Warga, Ketua RT, dan autentikasi; aturan lintas proses sebagian sudah dipindahkan ke service seperti OCR, notifikasi, audit, dan pengelolaan Penduduk. Alur pengajuan memisahkan `DataUsulan` dari `Penduduk`, dan approval membuat data Penduduk dalam transaksi. Ditemukan dua implementasi pembuatan pengajuan yang berulang dengan field validasi dan field simpan yang berbeda. Ditemukan juga route hapus Penduduk yang tersedia tetapi service selalu menolaknya. Kewenangan Sekretaris mencakup validasi pengajuan dan perlu dikonfirmasi terhadap PRD/TDD.

## Temuan

### [T1-1] Pembuatan pengajuan diduplikasi dengan kontrak field yang berbeda
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `pendataan-ocr/app/Http/Controllers/PendataanController.php:55-223`; `pendataan-ocr/app/Http/Controllers/Publik/PendataanOtomatisController.php:142-446`
- Penyebab: Kedua controller membuat `PengajuanPendataan` dan `DataUsulan` sendiri-sendiri. Jalur `/pendataan` memvalidasi dan menyimpan sekumpulan field pada `PendataanController.php:65-159`, sedangkan jalur publik membuat akun, token pelacakan, dan data usulan pada `PendataanOtomatisController.php:150-351`.
- Contoh kejadian di aplikasi: Data yang dikirim melalui jalur publik dapat menyimpan `golongan_sim`, `alamat_ktp_sumber`, `rt`, `rw`, dan wilayah terurai, sedangkan jalur `/pendataan` tidak memiliki field validasi yang sama. Dua pemohon dengan dokumen SIM dapat menghasilkan data Penduduk dengan kelengkapan berbeda hanya karena memakai entry point berbeda.
- Dampak: Perubahan aturan bisnis atau penambahan field harus dilakukan di dua tempat. Implementasi dapat kembali tidak konsisten, terutama pada OCR, dokumen identitas, dan data alamat.
- Rekomendasi dan alasannya: Pertahankan controller sebagai penerima request, lalu pindahkan pembuatan draft/pengajuan dan pemetaan data usulan ke satu service atau objek input bersama. Bedakan hanya hal yang memang khusus jalur publik, seperti pembuatan akun dan token.
- Cara verifikasi: Buat dua request sintetis dengan field dokumen dan alamat yang sama melalui kedua route, bandingkan kolom `data_usulan` dan status pengajuan, lalu jalankan test terhadap service bersama.

### [T1-2] Route hapus Penduduk selalu gagal secara desain
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `pendataan-ocr/routes/web.php:187-190`; `pendataan-ocr/app/Http/Controllers/KetuaRt/DashboardController.php:252-259`; `pendataan-ocr/app/Services/Penduduk/PendudukManagementService.php:51-54`
- Penyebab: Route `DELETE /ketua-rt/penduduk/{penduduk}` dan controller-nya tersedia, tetapi `PendudukManagementService::delete()` tidak pernah menghapus data; method tersebut selalu melempar `ValidationException` dengan pesan bahwa Penduduk yang masih terhubung ke KK tidak dapat dihapus.
- Contoh kejadian di aplikasi: Ketua RT menekan tombol hapus Penduduk dari dashboard, request masuk ke controller, lalu selalu kembali sebagai error validasi meskipun alasan penghapusan valid.
- Dampak: Fitur hapus yang tampak tersedia tidak dapat selesai. Data salah input tidak memiliki alur koreksi/hapus yang jelas; pengguna hanya dapat mengubah data atau mengarsipkan KK bila syaratnya terpenuhi.
- Rekomendasi dan alasannya: Pilih satu kontrak yang jelas: hapus/arsipkan Penduduk dengan aturan dan audit, atau hilangkan tombol/route hapus dan dokumentasikan bahwa Penduduk tidak dapat dihapus. Jangan menampilkan aksi yang selalu gagal.
- Cara verifikasi: Periksa test `PendudukCrudTest` dan tambahkan skenario sintetis untuk request DELETE; hasil yang diharapkan harus sama dengan keputusan bisnis yang disetujui.

### [T1-3] Kewenangan Sekretaris untuk memvalidasi pengajuan belum dibatasi
- Prioritas: P1
- Jenis: Belum Diverifikasi
- Lokasi: `pendataan-ocr/routes/web.php:117-120`, `249-256`; `pendataan-ocr/app/Http/Controllers/PendataanController.php:280-395`, `452-503`; `pendataan-ocr/app/Http/Middleware/Peran.php:46-47`
- Penyebab: Route approval, revisi, dan penolakan pendataan memakai middleware `auth`, `akun.aktif`, dan `sandi.awal`, tetapi tidak memakai pembatas `peran:KetuaRT`. Controller justru menerima `KetuaRT` dan `Sekretaris` pada `PendataanController.php:282`, `394`, dan `454`.
- Contoh kejadian di aplikasi: Akun Sekretaris aktif dapat memanggil endpoint setujui, minta revisi, atau tolak pengajuan pendataan, sehingga dapat mengubah status dan membuat Penduduk resmi.
- Dampak: Bila definisi Sekretaris pada PRD/TDD adalah akses terbatas baca atau administrasi tertentu, ia mendapat kewenangan yang lebih besar dari rancangan. Ini memengaruhi pemisahan tugas dan bukti audit akademik.
- Rekomendasi dan alasannya: Konfirmasi matriks role dari PRD/TDD. Jika Sekretaris tidak boleh memvalidasi Penduduk, batasi route/controller ke `KetuaRT`; jika memang boleh, dokumentasikan kewenangan itu dan pertahankan test role khusus.
- Cara verifikasi: Cocokkan dengan PRD/TDD, kemudian uji request sintetis sebagai Sekretaris untuk endpoint approve/revisi/tolak dan pastikan hasilnya sesuai matriks akses.

### [T1-4] Controller utama mencampur orkestrasi HTTP dan aturan domain yang besar
- Prioritas: P2
- Jenis: Saran
- Lokasi: `pendataan-ocr/app/Http/Controllers/PendataanController.php:280-390`; `pendataan-ocr/app/Http/Controllers/Publik/PendataanOtomatisController.php:274-394`; `pendataan-ocr/app/Http/Controllers/KartuKeluargaController.php:144-204`, `280-484`
- Penyebab: Controller tidak hanya memvalidasi request dan memilih view, tetapi juga mengunci row database, membuat KK/Penduduk, mengubah status, menyimpan dokumen, mengirim audit, dan menghubungkan akun.
- Contoh kejadian di aplikasi: Perubahan pada aturan approval harus dibaca bersama pembuatan KK, pembuatan Penduduk, aktivasi akun, status pengajuan, audit, dan notifikasi dalam method `approve()` yang panjang.
- Dampak: Perubahan sulit diuji secara terisolasi dan lebih mudah menyebabkan perbedaan perilaku antara jalur publik, jalur akun, dan operasi KK. Ini adalah risiko pemeliharaan, bukan bukti kegagalan runtime.
- Rekomendasi dan alasannya: Setelah kontrak bisnis disepakati, ekstrak satu service use-case untuk approval dan satu use-case untuk operasi anggota KK. Controller cukup menangani request, redirect, dan penyajian error.
- Cara verifikasi: Ukur test yang diperlukan untuk approval/operasi KK tanpa HTTP; pastikan aturan yang dipindahkan tetap memakai transaksi, audit, dan notifikasi yang sama.

## Peta fungsi dan arsitektur

### Login dan profil

- Login ditangani `LoginController`, `LoginRequest`, dan `AutentikasiService`.
- `AutentikasiService::masuk()` memeriksa rate limit, status akun aktif, password, role, dan hubungan Warga dengan Penduduk pada `app/Services/Auth/AutentikasiService.php:19-79`.
- Login berhasil meregenerasi session dan menyimpan `session_version` pada `app/Http/Controllers/Auth/LoginController.php:22-40`.
- Logout menghapus autentikasi, menginvalidasi session, dan meregenerasi CSRF token pada `LoginController.php:42-50`.
- Profil dan ganti kata sandi dipisahkan ke controller/request autentikasi. Layout dipilih berdasarkan role pada `ProfilController.php:17-37`.
- Kata sandi awal memaksa alur perubahan kata sandi melalui middleware `sandi.awal`; detail lanjutan ditunda ke tahap keamanan.

### Pendataan dan pengajuan

- Jalur publik memakai wizard berbasis session: pilih alamat, status hunian, kategori, KK, konfirmasi, lalu kirim pada `PendataanOtomatisController.php:35-140`.
- Jalur publik membuat akun Warga berstatus menunggu persetujuan, pengajuan berstatus `Pending`, token pelacakan hash, dan `DataUsulan` dalam transaksi pada `PendataanOtomatisController.php:283-351`.
- Jalur akun memakai `/pendataan`, membuat pengajuan dan `DataUsulan` tanpa membuat akun baru pada `PendataanController.php:55-223`.
- Pengajuan yang belum disetujui tetap berada pada `PengajuanPendataan`/`DataUsulan`; pembuatan `Penduduk` terjadi pada approval di `PendataanController.php:301-340`.
- Status yang terlihat di alur pendataan adalah `Pending`, `Revisi`, `Ditolak`, dan `Disetujui`. Perubahan dilakukan pada `approve`, `requestRevision`, dan `reject`.

### Validasi Ketua RT dan Penduduk

- Dashboard Ketua RT menyediakan ringkasan, validasi pengajuan, daftar Penduduk, KK, dan layanan administrasi pada `KetuaRt/DashboardController.php:36-115`.
- Approval mengunci pengajuan, menolak approval oleh pemohon sendiri, mencegah pengajuan yang sudah memiliki Penduduk, memeriksa NIK, membuat KK bila perlu, membuat Penduduk, memperbarui akun pemohon, lalu mengubah status pada `PendataanController.php:280-370`.
- Pengelolaan Penduduk manual memakai `PendudukManagementService` untuk validasi KK dan satu kepala keluarga pada `Services/Penduduk/PendudukManagementService.php:15-109`.
- Penduduk dapat dibuat dan diubah; route hapus ada tetapi service menolaknya, dicatat sebagai `T1-2`.

### Kartu Keluarga dan kepala keluarga

- Ketua RT dapat membuat KK, melihat KK aktif/arsip, mengubah nomor KK, mengarsipkan KK, menambah anggota melalui pengajuan, memindahkan anggota, dan menetapkan kepala keluarga.
- Warga kepala keluarga dapat melihat KK dan mengirim pengajuan anggota melalui `KartuKeluargaController.php:237-388`.
- Operasi arsip KK memeriksa anggota aktif dan pengajuan yang masih berjalan sebelum soft delete pada `KartuKeluargaController.php:162-203`.
- Penetapan kepala keluarga mengunci KK dan seluruh anggota, mengubah semua anggota menjadi anggota biasa, lalu menetapkan satu orang sebagai kepala pada `KartuKeluargaController.php:453-481`.

### Wilayah

- Ketua RT dapat mencari, menambah, mengubah, dan mengarsipkan wilayah pada `KetuaRt/WilayahController.php:27-177`.
- Scope wilayah dibatasi ke RT/RW dari konfigurasi melalui `queryRtIni()`, `termasukRtIni()`, `rtIni()`, dan `rwIni()` pada `WilayahController.php:237-258`.
- Penghapusan ditolak bila ada KK aktif atau pengajuan berjalan pada `WilayahController.php:91-153`.
- Normalisasi alamat dan pemeriksaan duplikasi dilakukan dalam controller pada `WilayahController.php:196-235`.

### Dokumen dan OCR

- OCR web dipisahkan ke `OcrController` dan `OcrService`; endpoint menghasilkan saran yang harus diperiksa pemohon pada `Publik/OcrController.php:20-61`.
- Jalur pendataan menyimpan salinan dokumen privat bila ada token/sesi OCR atau file upload pada `PendataanOtomatisController.php:353-390`.
- Dokumen identitas hanya dapat diunduh melalui route Ketua RT/Sekretaris yang mencocokkan dokumen dengan pengajuan pada `PendataanController.php:253-277`.
- Dokumen layanan disimpan dan diunduh melalui controller Warga/Ketua RT dengan relasi pengajuan pada `Warga/LayananAdministrasiController.php:249-263` dan `KetuaRt/LayananAdministrasiController.php:327-351`.
- Validasi teknis file dan file signature belum diaudit pada tahap ini; itu masuk tahap 3 dan 4.

### Notifikasi

- `NotifikasiService` mengirim notifikasi in-app kepada pemohon dan seluruh akun Ketua RT/Sekretaris aktif pada `Services/Notifikasi/NotifikasiService.php:14-39`.
- Deduplicasi hanya memeriksa maksimal 100 notifikasi belum dibaca dengan pasangan `jenis` dan `tautan` pada `NotifikasiService.php:16-29`.
- Warga dapat melihat riwayat layanan, mengirim pengajuan, mengirim revisi, dan menerima notifikasi pada `Warga/LayananAdministrasiController.php:28-247`.
- Ketua RT/Sekretaris dapat memproses, meminta revisi, menolak, menyelesaikan layanan, dan mengunggah dokumen keluaran pada `KetuaRt/LayananAdministrasiController.php:28-351`.

### Laporan, ekspor, pencarian, dan filter

- Dashboard memakai query server-side untuk Penduduk, KK, pengajuan pendataan, dan layanan pada `KetuaRt/DashboardController.php:118-208`.
- Laporan ringkas dan CSV dipisahkan ke `LaporanController` dan `LaporanRtService` pada `KetuaRt/LaporanController.php:14-68`.
- Akun, wilayah, layanan, dan dashboard memiliki pencarian/filter serta pagination pada controller masing-masing.
- Ekspor Penduduk menggunakan `ExportService` dan NIK dimasker pada `KetuaRt/DashboardController.php:261-292`.
- Audit aktivitas memiliki halaman dan ekspor tersendiri melalui route `ketua-rt.audit.*`.

### Arsip dan hapus

- Wilayah dan KK memiliki soft delete/arsip dengan metadata dan guard pemakaian.
- Penduduk tidak memiliki penghapusan efektif; route delete berhenti pada exception di service, dicatat sebagai `T1-2`.
- Jalur revisi pengajuan memperbarui `DataUsulan`, membuat `RevisiPengajuan`, dan mengembalikan status menjadi `Pending` pada `PelacakanPengajuanController.php:85-187`.

## Pemisahan tanggung jawab

### Yang sudah terpisah

- Controller menangani HTTP dan view secara umum.
- Request class menangani sebagian validasi tabel, autentikasi, OCR, dan manajemen Penduduk.
- Service tersedia untuk autentikasi, kata sandi, OCR, audit, notifikasi, laporan, query data table, pengelolaan Penduduk, dan berkas.
- Model menyimpan relasi Eloquent dan cast domain.
- Middleware menangani role, akun aktif, kata sandi awal, sesi koreksi, dan security header.

### Yang masih bercampur

- Use-case approval pendataan dan operasi KK masih berada di controller besar.
- Validasi/mapping pengajuan berada di dua controller dengan kontrak berbeda, dicatat sebagai `T1-1`.
- Normalisasi dan pemeriksaan unik wilayah berada di `WilayahController`, bukan service bersama; ini belum terbukti menyebabkan bug.
- Pembatasan role Sekretaris dilakukan sebagian di route dan sebagian lagi dengan `abort_unless()` di controller. Matriks akses sebaiknya memiliki satu sumber aturan yang diuji.

## Daftar yang diperiksa

- Controller autentikasi, publik, pendataan, KK, Warga, Ketua RT, notifikasi, wilayah, akun, sekretaris, laporan, dan OCR.
- Middleware role dan sesi koreksi.
- Service autentikasi, notifikasi, dan pengelolaan Penduduk.
- Route web dan pembagian middleware.
- Alur pengajuan dari wizard/request sampai approval, revisi, penolakan, dan notifikasi.
- Alur KK, kepala keluarga, anggota, wilayah, dokumen, layanan, laporan, pencarian, dan ekspor.
- Kontrak field pada dua jalur pembuatan pengajuan.
- README tahap 0 sebagai konteks struktur dan modul, tanpa menganggap klaim dokumentasi sebagai bukti tunggal.

## Daftar yang tidak bisa diperiksa

- PRD dan TDD formal tidak ditemukan pada path yang dibuka dalam tahap ini; kewenangan tepat Sekretaris karena itu masih `Belum Diverifikasi`.
- Policy Laravel khusus tidak ditemukan pada peta file yang diperiksa; authorization yang terlihat berasal dari middleware, route, dan `abort_unless()` controller.
- Relasi lengkap, constraint migration, index, race condition, dan transisi database ditunda ke tahap 2.
- IDOR, CSRF, XSS, file signature, security header, log, dan endpoint OCR secara mendalam ditunda ke tahap 3–4.
- Tampilan visual, aksesibilitas, loading state, dan test frontend ditunda ke tahap 5.
- Test tidak dijalankan. `phpunit.xml` memang menunjuk database terpisah `pendataan_rt_test`, tetapi tahap 1 dapat diselesaikan dari pembacaan kode dan tidak memerlukan eksekusi.

## Kesimpulan tahap 1

Arsitektur domain utama sudah terlihat dan prinsip penting bahwa pengajuan belum menjadi Penduduk sudah diterapkan pada jalur approval. Perbaikan pertama adalah menyatukan use-case pengajuan agar dua entry point tidak terus berbeda. Berikutnya, putuskan kontrak hapus Penduduk dan konfirmasi apakah Sekretaris boleh melakukan validasi status. Verdict tahap ini: **CONDITIONAL GO** sampai tiga hal tersebut diklarifikasi atau diperbaiki.
