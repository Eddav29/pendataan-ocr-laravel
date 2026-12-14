# Audit Tahap 3 — Keamanan

## Ringkasan

Aplikasi sudah memiliki beberapa kontrol penting: middleware autentikasi dan peran, regenerasi sesi saat login, invalidasi sesi saat logout/perubahan akses, rate limit, CSRF pada form web, disk privat untuk dokumen, dan validasi signature gambar pada pipeline OCR. Ditemukan risiko privasi karena file OCR sementara disimpan ke disk dan tidak memiliki mekanisme pembersihan berkala ketika pengguna meninggalkan wizard. Ditemukan juga risiko CSV injection pada ekspor data Penduduk karena nilai nama langsung ditulis ke CSV tanpa netralisasi formula. Pewarisan akses Sekretaris perlu dipastikan terhadap PRD/TDD karena middleware secara eksplisit mengizinkan Sekretaris melewati rute berperan Warga, sementara beberapa aksi pendataan juga mengizinkan Sekretaris.

## Temuan

### [T3-1] File OCR sementara dapat tertinggal tanpa batas waktu
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `app/Services/Berkas/PengolahGambar.php:96-114`, `app/Services/Ocr/OcrService.php:25-104`, `routes/console.php:6-8`.
- Penyebab: gambar yang sudah dinormalisasi disimpan ke `storage/app/private/identitas/tmp/{token}.jpg`. Penghapusan hanya terjadi saat OCR berikutnya mengganti file, saat submit berhasil memanggil `lupakan()`, atau saat beberapa jalur error memanggil `hapusSementara()`. Tidak ada job/command pembersihan file `tmp` pada `routes/console.php`, dan pencarian pemakaian `tmp/` tidak menemukan pembersihan berkala.
- Contoh kejadian di aplikasi: pengguna mengunggah foto identitas, OCR selesai atau masuk mode manual, lalu menutup browser sebelum mengirim pengajuan. File foto tetap berada di disk privat karena tidak ada request berikutnya yang memanggil penghapusan token tersebut.
- Dampak: gambar identitas asli dapat menumpuk dan tersimpan lebih lama dari kebutuhan. Jika akses server atau backup bocor, lebih banyak dokumen pribadi ikut terekspos; storage juga dapat terus bertambah.
- Rekomendasi dan alasannya: simpan waktu kedaluwarsa bersama token atau gunakan pola nama yang memiliki umur maksimum, lalu hapus file `tmp` yang melewati TTL melalui scheduler/job. Tetap hapus file saat submit/error seperti sekarang. Mekanisme ini membatasi masa simpan tanpa mengubah fungsi OCR.
- Cara verifikasi: pada lingkungan uji dengan data sintetis, unggah gambar, catat file `tmp`, hentikan alur sebelum submit, jalankan proses cleanup dengan waktu simulasi melewati TTL, lalu pastikan file terhapus. Jangan memakai gambar identitas asli.

### [T3-2] Ekspor data Penduduk rentan CSV injection
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `app/Http/Controllers/KetuaRt/DashboardController.php:261-292` dan `app/Services/DataTable/ExportService.php:22-38`.
- Penyebab: nama Penduduk dan nilai lain dari database ditulis langsung melalui `fputcsv()`. `ExportService::csv()` tidak memiliki perlindungan seperti `AuditAktivitasController::csvCell()` yang menambahkan awalan apostrof pada nilai yang diawali `=`, `+`, `-`, atau `@`.
- Contoh kejadian di aplikasi: bila nama Penduduk berisi nilai sintetis seperti `=HYPERLINK(...)`, nilai tersebut masuk ke kolom CSV. Ketika file dibuka dengan aplikasi spreadsheet yang menafsirkan formula, isi dapat diperlakukan sebagai formula, bukan teks biasa.
- Dampak: formula dapat menjalankan aksi yang tidak diharapkan saat file dibuka, misalnya membuat tautan aktif atau memicu perilaku spreadsheet. Risiko lebih besar karena file berisi data Penduduk dan dapat dibagikan di luar aplikasi.
- Rekomendasi dan alasannya: gunakan satu fungsi sanitasi sel CSV untuk semua ekspor, minimal menambahkan apostrof pada nilai yang diawali karakter formula. Terapkan pada setiap nilai string, bukan hanya nama, agar perlindungan konsisten.
- Cara verifikasi: buat Penduduk sintetis dengan nama yang diawali `=`, ekspor CSV, buka file sebagai teks, dan pastikan nilai diawali apostrof serta tidak dieksekusi sebagai formula oleh spreadsheet.

### [T3-3] Batas akses Sekretaris belum terbukti sesuai akses terbatas
- Prioritas: P1
- Jenis: Belum Diverifikasi
- Lokasi: `app/Http/Middleware/Peran.php:46-47`, `routes/web.php:97-115`, `routes/web.php:120-167`, `routes/web.php:249-256`, `app/Http/Controllers/PendataanController.php:282`, `app/Http/Controllers/PendataanController.php:394-455`.
- Penyebab: middleware `Peran` secara khusus menganggap `Sekretaris` cocok ketika rute meminta peran `Warga`. Selain itu, rute `/pendataan/{id}/setujui`, `/revisi`, dan `/tolak` hanya berada di grup `auth,sandi.awal`, sedangkan controller memberi izin kepada `KetuaRT` dan `Sekretaris`. Dengan demikian, Sekretaris secara kode dapat mengakses area Warga tertentu dan memvalidasi pengajuan.
- Contoh kejadian di aplikasi: akun Sekretaris dapat mencoba rute Warga karena pengecualian pada middleware, dan dapat mengirim aksi setujui/revisi/tolak karena pengecekan controller memasukkan `RoleUser::Sekretaris`.
- Dampak: bila akses Sekretaris seharusnya hanya membaca atau mengelola layanan tertentu, akun tersebut dapat melihat atau mengubah data pribadi/pengajuan melebihi kewenangan. Ini juga dapat melemahkan pemisahan tugas validasi Ketua RT.
- Rekomendasi dan alasannya: cocokkan matriks izin ini dengan PRD/TDD. Jika Sekretaris memang akses terbatas, ganti pewarisan `Sekretaris -> Warga` dengan rute yang eksplisit dan batasi aksi validasi hanya pada peran yang disetujui. Jangan mengandalkan penyembunyian tombol di Blade sebagai kontrol keamanan.
- Cara verifikasi: buat matriks endpoint per role dari PRD/TDD, lalu uji request langsung untuk setiap endpoint menggunakan sesi Warga, Ketua RT, dan Sekretaris. Temuan ini tetap `Belum Diverifikasi` sampai aturan akademik/produk menetapkan kewenangan Sekretaris.

### [T3-4] Kebijakan Content Security Policy belum diterapkan
- Prioritas: P3
- Jenis: Saran
- Lokasi: `app/Http/Middleware/SecurityHeaders.php:13-23` dan pendaftaran globalnya di `bootstrap/app.php:29-36`.
- Penyebab: middleware memasang `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan HSTS pada koneksi aman, tetapi belum memasang `Content-Security-Policy`.
- Contoh kejadian di aplikasi: jika suatu saat ada XSS tersimpan atau dependency JavaScript disusupi, browser belum mendapat kebijakan CSP untuk membatasi sumber script, koneksi, atau frame.
- Dampak: CSP yang belum ada mengurangi lapisan pertahanan browser. Ini bukan bukti bahwa XSS saat ini dapat dieksekusi; tampilan Blade yang diperiksa memakai escaping `{{ ... }}` pada nilai pengguna.
- Rekomendasi dan alasannya: tambahkan CSP secara bertahap setelah inventarisasi asset/script yang benar-benar dipakai, mulai dari mode laporan jika diperlukan. Hindari kebijakan generik yang mematahkan aplikasi.
- Cara verifikasi: uji response produksi melalui browser/security scanner dan pastikan header CSP mencakup `default-src`, `script-src`, `style-src`, `img-src`, `connect-src`, `frame-ancestors`, dan `object-src` sesuai asset yang sah.

## Daftar yang diperiksa

- Route web, middleware `auth`, `akun.aktif`, `peran`, `sandi.awal`, `sesi.koreksi`, dan proteksi akses berbasis pemilik data.
- Controller pendataan, KK, layanan administrasi, pengajuan publik, OCR, login, ekspor, dan unduh dokumen.
- Form Request dan validasi input untuk login, password, OCR, Penduduk, tabel, dan unggahan.
- Proteksi IDOR pada status pengajuan, dokumen identitas, dokumen layanan, KK Warga, dan pengajuan layanan Warga.
- CSRF melalui form Blade dan middleware web Laravel; form yang diperiksa memuat `@csrf`.
- Upload: ukuran, MIME/signature gambar, dimensi/piksel, ekstensi nama file, disk privat, dan nama file acak.
- Session/password: regenerasi sesi login, invalidasi logout, `session_version`, password hash, password reset, dan rate limit.
- Rate limiter login, lupa password, re-auth, OCR, dan pendataan publik.
- Header keamanan dan konfigurasi cookie sesi tanpa membuka `.env`.
- Logging/audit: masking NIK, penyaringan metadata, dan pencegahan password/token masuk audit.
- XSS pada Blade: nilai yang ditemukan dirender dengan `{{ ... }}`; tidak ada bukti temuan XSS dari berkas yang diperiksa.
- SQL injection: query yang diperiksa menggunakan Eloquent/query builder dan parameter binding; tidak ditemukan input langsung ke SQL mentah pada area yang diperiksa.
- File identitas dan dokumen layanan diakses melalui route yang memeriksa role/pemilik dan disk `identitas` yang disetel private.

## Daftar yang tidak bisa diperiksa

- Isi `.env`, konfigurasi reverse proxy, TLS terminator, WAF, dan header yang benar-benar keluar di server produksi tidak diperiksa karena secret dan lingkungan produksi tidak boleh dibuka.
- Hak akses Sekretaris belum dapat dinyatakan benar atau salah tanpa PRD/TDD atau matriks kewenangan final; karena itu T3-3 berstatus `Belum Diverifikasi`.
- Tidak dilakukan penetration test, pengujian browser, pembukaan CSV dengan spreadsheet, atau upload file uji; cara verifikasi disediakan tanpa menjalankannya.
- Tidak diperiksa permission filesystem, backup, volume, dan akses operator terhadap `storage/app/private`; area deployment akan diaudit pada tahap 6.
- Tidak dijalankan test atau aplikasi. Database, secret, dan data pribadi asli tidak dibuka.
