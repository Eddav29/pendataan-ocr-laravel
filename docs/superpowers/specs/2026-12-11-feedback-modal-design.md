# Desain Feedback Modal dan Loading Form

## Intent

Menyamakan pengalaman validasi, konfirmasi, notifikasi, dan loading pada halaman Lacak Pengajuan, Pendataan Otomatis, dan Login agar lebih mudah dipahami warga tanpa menambah dependency.

## Pendekatan terpilih

Gunakan modal ringan buatan sendiri berbasis Tailwind dan JavaScript pada `resources/js/app.js`. Modal dipakai ulang melalui atribut data pada halaman, sehingga tidak memasang SweetAlert2 atau library eksternal.

## Perilaku

- Konfirmasi OCR menggantikan `window.confirm()` dengan modal yang menjelaskan jenis dokumen terpilih.
- Submit form memakai loading overlay/modal dan menonaktifkan tombol untuk mencegah klik ganda.
- Error validasi server ditampilkan sebagai notifikasi modal setelah halaman dimuat, tanpa menghapus ringkasan error inline.
- Pesan sukses session ditampilkan sebagai notifikasi modal setelah halaman dimuat.
- Request OCR menampilkan loading pada tombol/status, lalu menampilkan sukses atau error melalui modal dan tetap mengisi hasil OCR ke form seperti sekarang.
- Modal dapat ditutup dengan tombol yang jelas, tombol Escape, dan tetap memiliki focus state.
- Jika JavaScript gagal dimuat, form server-side tetap berfungsi normal dan validasi backend tetap menjadi sumber kebenaran.

## Visual

- Latar putih, teks gelap, primary biru `#0B4677`, hover/deep `#12385A`, cream `#F5EBD8`.
- Overlay gelap transparan secukupnya, tanpa blur berat.
- Ikon memakai komponen SVG atau simbol visual existing, bukan emoji.
- Tombol minimal 44px, kontras jelas, dan menghormati `prefers-reduced-motion`.

## Batasan

- Tidak mengubah route, controller, request validation, session key, aturan bisnis, atau kontrak JSON OCR.
- Tidak menambah package npm maupun CDN.
- Tidak mengubah halaman dashboard/internal pada tahap ini.
- Pesan sensitif dari backend tidak boleh ditambah; modal hanya menampilkan pesan validasi yang memang sudah dikirim aplikasi.

## Berkas target

- `resources/js/app.js`
- `resources/views/layouts/publik.blade.php`
- `resources/views/publik/lacak.blade.php`
- `resources/views/publik/pendataan-otomatis.blade.php`
- `resources/views/publik/masuk.blade.php`

## Kriteria selesai

- Modal konfirmasi OCR tidak lagi memakai `window.confirm()`.
- Submit valid pada tiga halaman menampilkan loading dan mencegah klik ganda.
- Error validasi dan pesan sukses tetap terlihat tanpa JavaScript melalui alert inline.
- Build frontend berhasil.
- Test route/tampilan existing tetap lulus.
