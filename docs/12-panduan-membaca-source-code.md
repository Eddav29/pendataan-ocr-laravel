# 12. Panduan Membaca Source Code

Tujuan dokumen ini adalah memberi rute belajar bertahap dari request sampai perubahan database.

## Tahap 1 — Kenali route

- **Tujuan:** cari URI, method, middleware, nama route, controller.
- **Baca:** `routes/web.php:24-47`, lalu group auth/role `routes/web.php:49-182`.
- **Pahami:** route bukan aturan UI; ia menentukan pintu request dan middleware yang dijalankan.
- **Latihan:** middleware mana yang melindungi POST `/pendataan/{pengajuan}/setujui`?

## Tahap 2 — Ikuti controller

- **Tujuan:** lihat urutan proses saat route dipanggil.
- **Baca:** `app/Http/Controllers/Publik/OcrController.php:36-62`, `app/Http/Controllers/PendataanController.php:51-212`.
- **Pahami:** controller mengambil request, menjalankan validasi/service/database, lalu memilih response.
- **Latihan:** kenapa `PendataanController::store()` menolak user yang sudah punya `id_penduduk`?

## Tahap 3 — Pahami validasi

- **Tujuan:** lihat batas input sebelum masuk ke aturan bisnis.
- **Baca:** `app/Http/Requests/Publik/EkstrakOcrRequest.php:11-36`, lalu validasi `PendataanOtomatisController::kirim()` di `app/Http/Controllers/Publik/PendataanOtomatisController.php:149-190`.
- **Pahami:** request harus divalidasi ulang server-side meski form/browser sudah punya pilihan.
- **Latihan:** aturan apa yang memastikan `jenis_dokumen` cuma enum?

## Tahap 4 — Pahami Model dan relasi

- **Tujuan:** lihat cara object terhubung ke tabel.
- **Baca:** `app/Models/Penduduk.php:32-75`, `app/Models/KartuKeluarga.php:15-46`, lalu migrations `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:11-20` dan `database/migrations/2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:14-40`.
- **Pahami:** migration adalah dasar struktur DB; Eloquent relation menyederhanakan query.
- **Latihan:** dari mana kode menentukan Kepala Keluarga?

## Tahap 5 — Telusuri service

- **Tujuan:** pahami aturan yang dipakai lintas controller.
- **Baca:** `app/Services/Nik/NikGuard.php:43-116`, `app/Services/Ocr/OcrService.php:25-115`, `app/Services/Ocr/OcrClient.php:42-193`.
- **Pahami:** service mengumpulkan langkah bisnis agar controller tidak mengerjakan detail satu per satu.
- **Latihan:** apa respons sistem jika FastAPI tidak tersedia?

## Tahap 6 — Pahami auth/otorisasi

- **Tujuan:** pastikan aktor dan kepemilikan diperiksa server-side.
- **Baca:** `app/Services/Auth/AutentikasiService.php:19-79`, `app/Http/Middleware/AkunAktif.php:17-45`, `app/Http/Middleware/Peran.php:18-53`, `app/Http/Controllers/KartuKeluargaController.php:250-265`.
- **Pahami:** login, status akun, role, dan izin terhadap objek adalah pemeriksaan berbeda.
- **Latihan:** kondisi apa yang membuat Warga boleh melihat KK?

## Tahap 7 — Pelajari integrasi OCR

- **Tujuan:** ikuti data dari browser Laravel ke API ML.
- **Baca:** `app/Services/Berkas/PengolahGambar.php:14-115`, `app/Services/Ocr/OcrResultMapper.php:17-123`, `../fast-api/src/main.py:24-102`, `../fast-api/src/engines/registry.py:19-65`, `../fast-api/src/engines/yolo.py:132-169`.
- **Pahami:** service OCR memverifikasi dan mengembalikan saran; inference dilakukan di repo lain.
- **Latihan:** kenapa hasil OCR tidak langsung menjadi Penduduk?

## Tahap 8 — Baca transaction dan tes

- **Tujuan:** lihat cara sistem menjaga alur multi-record dan cara regresi dibuktikan.
- **Baca:** `app/Http/Controllers/PendataanController.php:234-343`, `tests/Feature/WorkflowValidasiTest.php:96-129`, `tests/Feature/WorkflowValidasiTest.php:203-301`.
- **Pahami:** test feature mengirim request aplikasi dan memeriksa status/record sesudahnya.
- **Latihan:** tes mana memastikan approval ganda tidak membuat Penduduk duplikat?

## Tahap 9 — Kenali layanan dan reporting

- **Tujuan:** ikuti proses selain pendataan warga.
- **Baca:** `app/Http/Controllers/Warga/LayananAdministrasiController.php:51-151`, `app/Http/Controllers/KetuaRt/LayananAdministrasiController.php:78-125`, `app/Services/Notifikasi/NotifikasiService.php:10-38`, `app/Services/Laporan/LaporanRtService.php:19-90`.
- **Pahami:** layanan administrasi punya status, dokumen dan riwayatnya sendiri.
- **Latihan:** kapan Warga dapat mengunduh dokumen layanan?

Selanjutnya: [Glosarium](glossary.md).
