# Audit Tahap 5 — Frontend dan Testing

## Ringkasan

Frontend sudah memakai Tailwind/Vite, layout responsif dengan navigasi mobile, validasi server, pesan sukses/gagal, empty state, pagination server-side, escaping pada Blade dan DataTable, serta konfirmasi untuk aksi hapus/arsip. Test Laravel juga mencakup beberapa tampilan, role, masking NIK, CSRF, OCR endpoint, dan mapping hasil OCR; `phpunit.xml` mengarah ke database terpisah `pendataan_rt_test`. Ditemukan risiko UX ketika request DataTable gagal: JavaScript mengubahnya menjadi tabel kosong tanpa membedakan “tidak ada data” dari “server bermasalah”. Tidak ditemukan test JavaScript/frontend atau script test frontend, sehingga interaksi DataTable, drawer, dan OCR browser belum terlindungi otomatis. Drawer mobile juga belum mengunci fokus keyboard walaupun diberi `aria-modal="true"`.

## Temuan

### [T5-1] Kegagalan DataTable ditampilkan sebagai data kosong
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `resources/js/datatables.js:243-263`.
- Penyebab: ketika fetch endpoint JSON gagal, blok `catch` memanggil callback dengan `recordsTotal: 0`, `recordsFiltered: 0`, dan `data: []`. Tidak ada pesan error atau tombol coba lagi.
- Contoh kejadian di aplikasi: koneksi pengguna terputus, sesi kedaluwarsa, atau server mengembalikan 500/503. Tabel Penduduk, KK, Pengajuan, atau Layanan kemudian terlihat seperti benar-benar tidak memiliki data.
- Dampak: pengguna dapat salah menyimpulkan bahwa data hilang atau tidak terdaftar. Masalah operasional juga sulit dibedakan dari kondisi empty state, terutama saat Ketua RT melakukan validasi.
- Rekomendasi dan alasannya: bedakan state `loading`, `empty`, dan `error`; pada error tampilkan pesan “Data gagal dimuat” beserta tombol muat ulang. Jangan mengirim payload kosong sebagai pengganti error tanpa penanda.
- Cara verifikasi: pada browser uji, blokir endpoint DataTable atau kembalikan HTTP 500/503, lalu pastikan tabel menampilkan state error dan tombol retry, bukan “Tidak ada data”.

### [T5-2] Tidak ada test otomatis untuk JavaScript/frontend interaktif
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `package.json:5-7`, `resources/js/app.js`, `resources/js/datatables.js`, serta daftar `tests/` yang hanya berisi test PHP/Pest/PHPUnit.
- Penyebab: `package.json` hanya memiliki script `build` dan `dev`; tidak ada script test JavaScript. Test yang diperiksa berada di `tests/Feature` dan `tests/Unit`, sehingga tidak menjalankan browser atau menguji langsung fetch DataTable, debounce/filter, dialog hapus, drawer mobile, dan autofill OCR di browser.
- Contoh kejadian di aplikasi: perubahan markup, nama `data-*`, format JSON endpoint, atau perilaku DataTables dapat membuat pencarian/filter/OCR tidak bekerja tanpa terdeteksi oleh test PHP yang hanya merender HTML.
- Dampak: regresi frontend dapat masuk ke demo meskipun test backend hijau. State loading/error, keyboard interaction, dan perbedaan browser tidak terbukti.
- Rekomendasi dan alasannya: tambahkan minimal test browser/JavaScript untuk alur kritis—submit OCR sukses/gagal, DataTable error/retry, filter/pagination, konfirmasi hapus, dan navigasi mobile—atau dokumentasikan secara eksplisit bahwa cakupan frontend masih manual.
- Cara verifikasi: jalankan test browser dengan endpoint API yang di-mock, cek state sukses/kosong/error, keyboard, dan request yang dikirim. Gunakan data sintetis.

### [T5-3] Drawer mobile belum memiliki focus trap
- Prioritas: P2
- Jenis: Risiko
- Lokasi: `resources/views/components/layouts/dashboard-shell.blade.php:187-198` dan `resources/js/app.js:270-292`.
- Penyebab: drawer diberi `role="dialog"` dan `aria-modal="true"`, tetapi JavaScript hanya mengatur `hidden`, `aria-expanded`, menutup melalui Escape, dan mengembalikan fokus saat Escape. Tidak ada pemindahan fokus ke dialog saat dibuka, focus trap, atau `inert` pada konten di belakang dialog.
- Contoh kejadian di aplikasi: pengguna keyboard membuka menu “Lainnya”, tetapi fokus tetap berada pada tombol pembuka atau dapat berpindah ke elemen halaman di belakang drawer.
- Dampak: pengguna pembaca layar/keyboard dapat kehilangan konteks, mengaktifkan kontrol latar belakang, atau kesulitan menutup dan menavigasi drawer. `aria-modal` memberi ekspektasi bahwa fokus memang dibatasi.
- Rekomendasi dan alasannya: saat drawer dibuka, pindahkan fokus ke heading/tombol tutup, batasi Tab di dalam dialog, cegah interaksi konten latar, lalu kembalikan fokus ke tombol pembuka saat ditutup. Uji juga Escape dan navigasi tanpa mouse.
- Cara verifikasi: uji hanya dengan keyboard dan screen reader pada viewport mobile; fokus tidak boleh keluar dari drawer sampai drawer ditutup.

## Hal yang sudah baik / tidak menjadi temuan

- `phpunit.xml:28-29` menetapkan `DB_CONNECTION=mysql` dan `DB_DATABASE=pendataan_rt_test`, sehingga target database test dipisahkan dari database aplikasi menurut konfigurasi yang diperiksa.
- `resources/js/app.js:101-137, 182-238` memberi state proses, validasi file/jenis dokumen, pesan error, dan fallback manual pada OCR.
- `resources/js/datatables.js:4-9, 65-89, 130-168` melakukan escaping sebelum nilai API dimasukkan ke HTML.
- Views yang diperiksa memakai `@csrf`, `@error`, role/`aria-live`, empty state, dan `{{ ... }}` untuk output teks.
- Test tampilan memeriksa bahasa Indonesia, viewport, CSRF, role isolation, masking NIK, mobile navigation, dan error view (`tests/Feature/TampilanTest.php:20-217`).
- Test OCR endpoint memeriksa validasi upload non-gambar, cleanup pada beberapa jalur, status manual, mapping, `Cache-Control: no-store`, dan rate limit (`tests/Feature/OcrEndpointTest.php:35-213`).
- Test mapper memeriksa field per jenis dokumen, confidence rendah, tanggal invalid, dan nomor SIM/NIM (`tests/Unit/OcrResultMapperTest.php:15-124`).

## Daftar yang diperiksa

- `package.json`, `composer.json`, `phpunit.xml`, dan `vite.config.js`.
- Layout publik/dashboard, form login/password, pendataan, layanan, KK, pengajuan, tabel, pagination, alert, empty state, dan error page.
- `resources/js/app.js` untuk OCR, submit ganda, drawer/sidebar, dan pesan proses.
- `resources/js/datatables.js` untuk DataTable server-side, search, filter, pagination, responsive, escaping, konfirmasi hapus, dan error handling.
- `resources/css/app.css` untuk breakpoint, safe area mobile, tabel responsive, tombol, dan focus-visible.
- Test tampilan, test OCR endpoint, test mapper, serta konfigurasi target database PHPUnit.
- Keberadaan script build, lint/formatter PHP, type check, dan test yang tercantum dalam Composer/NPM.

## Daftar yang tidak bisa diperiksa

- Test, build, Pint, PHPStan, dan browser automation tidak dijalankan. Audit ini hanya membaca konfigurasi dan kode; tidak ada perubahan file.
- Responsivitas nyata pada perangkat dan browser berbeda tidak dapat dipastikan tanpa pengujian visual/manual.
- Aksesibilitas penuh dengan screen reader, keyboard, zoom, kontras, dan motion preference belum diuji.
- Kinerja bundle Vite, hasil build produksi, dan error console browser belum diperiksa.
- Dependensi yang terpasang di `node_modules`/`vendor` tidak diaudit versinya di luar manifest karena tidak diperlukan untuk temuan tahap ini.
- Tidak dibuka `.env`, secret, atau data pribadi asli.
