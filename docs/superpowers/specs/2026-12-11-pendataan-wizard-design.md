# Desain Wizard Pendataan Otomatis

## Intent

Membuat halaman Pendataan Otomatis lebih mudah diikuti dan tidak monoton dengan pola wizard bertahap, sekaligus memperjelas proses OCR agar warga memahami bahwa sistem sedang bekerja.

## Pendekatan terpilih

Gunakan wizard visual pada halaman yang sama. Stepper di bagian atas menunjukkan tahap alamat, hunian/KK, identitas, dan tinjau/kirim. Konten form existing tetap dirender sesuai state server; perubahan utama berada pada hierarki visual, panel ringkasan, dan status proses.

## Struktur visual

- Header halaman berisi judul, penjelasan singkat, dan tautan kembali.
- Stepper horizontal pada desktop dan dapat menggulir horizontal pada mobile.
- Tahap aktif memakai border primary dan aksen cream.
- Tahap selesai memakai indikator centang dan warna soft blue.
- Panel ringkasan di desktop menampilkan alamat, status hunian, kategori, KK, dan tahap aktif; pada mobile panel berada setelah judul stepper.
- Kartu form tidak semuanya memakai tampilan identik; tahap utama memakai bidang putih, tahap OCR memakai bidang cream/soft blue, dan tahap tinjau memakai aksen biru.
- Semua route, field, CSRF, validasi, dan state session existing dipertahankan.

## Loading OCR yang diperjelas

Saat pengguna menekan tombol OCR setelah konfirmasi, tampilkan modal loading khusus di tengah layar:

1. Modal dibuka dengan judul `Memproses dokumen` dan spinner yang jelas.
2. Modal menampilkan status awal `Mengunggah foto…`.
3. Setelah request berjalan, status berubah menjadi `Membaca dokumen dengan OCR…`.
4. Sebelum field diisi, status berubah menjadi `Menyiapkan hasil untuk diperiksa…`.
5. Selama OCR berjalan, modal tidak dapat ditutup dan tombol OCR tetap disabled agar tidak ada request ganda.
6. Saat berhasil, modal berubah menjadi state sukses dengan pesan `Hasil OCR sudah diisi. Silakan periksa kembali sebelum mengirim.` dan tombol `Mengerti`.
7. Saat gagal, modal berubah menjadi state error dengan pesan ramah dan tombol `Mengerti`; instruksi pengisian manual tetap terlihat pada halaman.
8. Tombol OCR kembali aktif setelah modal sukses/error ditutup atau saat exception.

Modal loading tidak memakai persentase palsu dan tidak mengubah timeout, retry, endpoint, format JSON, atau aturan OCR. Jika service lambat, pengguna selalu melihat status proses yang sedang berjalan.

## Batasan

- Tidak mengubah controller, route, database, kontrak JSON OCR, atau dependency.
- Tidak menyimpan foto tambahan di browser atau server.
- Tidak menampilkan detail teknis, stack trace, atau secret.
- Tetap mendukung pengguna tanpa JavaScript melalui form server-side.
- Menghormati `prefers-reduced-motion`.

## Berkas target

- `resources/views/publik/pendataan-otomatis.blade.php`
- `resources/js/app.js`
- `resources/css/app.css` hanya jika utility kecil untuk stepper benar-benar diperlukan.

## Kriteria selesai

- Pengguna dapat mengenali tahap aktif, tahap selesai, dan tahap berikutnya.
- Ringkasan pilihan tampil konsisten tanpa membocorkan data sensitif.
- Modal loading OCR menampilkan minimal tiga status proses yang jelas dan berubah ke state sukses/error.
- Tidak ada request OCR ganda saat tombol diklik berulang.
- Hasil OCR tetap dapat dikoreksi manual.
- Build frontend dan test tampilan terkait tetap lulus.
