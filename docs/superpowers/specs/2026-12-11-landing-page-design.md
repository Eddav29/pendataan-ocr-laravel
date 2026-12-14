# Desain Landing Page Pendataan Warga

## Intent

Membuat landing page lebih mudah dipahami warga segala usia, tetap sederhana, terpercaya, dan konsisten dengan tema aplikasi: putih sebagai dasar, biru sebagai warna utama, dan cream sebagai aksen hangat.

## Goals

- Memperjelas satu tindakan utama: memulai pendataan.
- Menampilkan proses dalam urutan visual yang mudah dipindai.
- Mempertahankan fitur lacak pengajuan tanpa login.
- Memperkuat keterbacaan dan aksesibilitas pada desktop maupun mobile.
- Memakai komponen dan utility Tailwind yang sudah tersedia.

## Non-goals

- Tidak mengubah route, controller, validasi, alur OCR, atau aturan bisnis.
- Tidak menambah dependency, gambar eksternal, font eksternal, atau JavaScript baru.
- Tidak mengubah halaman login, dashboard, pendataan, dan pelacakan selain tautan yang sudah ada.

## Pendekatan

1. **Modern layanan publik** — dipilih. Memakai grid yang rapi, hero dua kolom, panel cream untuk ringkasan tiga langkah, dan CTA biru yang jelas. Paling sesuai untuk layanan warga serta tidak membutuhkan aset tambahan.
2. **Ramah warga dengan ilustrasi** — tidak dipilih. Lebih hangat, tetapi membutuhkan aset visual baru dan menambah kompleksitas pemeliharaan.
3. **Poles minimal tampilan sekarang** — tidak dipilih. Risiko rendah, tetapi hierarki visual dan fokus halaman tidak berubah cukup banyak.

## Keputusan visual

- Warna utama tetap `#0B4677`, warna hover/deep tetap `#12385A`.
- Cream tetap `#F5EBD8`; soft blue tetap digunakan sebagai bidang pendukung seperlunya.
- Latar utama putih dengan border tipis dan ruang kosong yang cukup.
- Heading besar tetapi tidak berlebihan; isi minimal 16px dengan line-height lega.
- Tombol dan tautan interaktif memiliki tinggi minimum 44px serta focus ring yang terlihat.
- Ikon tetap menggunakan komponen SVG yang sudah ada, bukan emoji.
- Tidak menambahkan animasi baru; aturan reduced-motion yang sudah ada tetap berlaku.

## Struktur halaman

1. Header dengan identitas RT dan navigasi yang sudah ada.
2. Hero dua kolom: pesan utama dan dua CTA di kiri; ringkasan tiga langkah di kanan.
3. Bagian alur empat tahap dengan nomor yang mudah dipindai.
4. Bagian pelacakan pengajuan dengan input dan tombol yang tetap memakai route existing.
5. Bagian manfaat singkat untuk warga dan pengurus RT.
6. Footer dan navigasi bawah mobile tetap dipertahankan.

## Batas implementasi

Perubahan utama berada di `resources/views/publik/beranda.blade.php`. `resources/views/layouts/publik.blade.php` hanya diubah bila diperlukan untuk konsistensi landing page dan tidak mengubah perilaku navigasi.

## Kriteria selesai

- Landing page tetap dapat dibuka tanpa error.
- Semua route dan formulir existing tetap digunakan.
- Tampilan responsif pada mobile, tablet, dan desktop.
- Tidak ada teks teknis OCR, stack trace, atau informasi sensitif di landing page.
- `npm run build` berhasil dan asset hasil build tersedia.
- Test terkait landing page/routing yang tersedia tetap lulus.
