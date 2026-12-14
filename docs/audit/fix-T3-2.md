# Perbaikan T3-2 — CSV injection pada ekspor Penduduk

## Status
**Selesai**.

## Penyebab
`app/Services/DataTable/ExportService.php` sebelumnya mengirim nilai dari database langsung ke `fputcsv()`. Nilai string yang diawali `=`, `+`, `-`, atau `@` dapat dianggap formula ketika CSV dibuka pada aplikasi spreadsheet.

## Solusi
Sanitasi dipusatkan pada `ExportService::csvCell()` dan diterapkan pada semua nilai header serta semua nilai baris:

- nilai yang diawali karakter formula, termasuk setelah whitespace kontrol, diberi awalan apostrof;
- nilai lain tetap dipertahankan;
- route, kolom ekspor, masking NIK, dan kontrak aplikasi tidak diubah.

## File diubah

- `app/Services/DataTable/ExportService.php`
  - tambah sanitasi terpusat untuk sel CSV;
  - terapkan sanitasi ke header dan baris data.
- `tests/Feature/PendudukDataTableTest.php`
  - tambah regresi dengan nama sintetis `=HYPERLINK(...)`.
- `docs/audit/fix-T3-2.md`
- `docs/audit/daftar-perbaikan.md`

## Hasil test

Test dijalankan menggunakan database test terpisah `pendataan_rt_test` melalui port Docker `3307`:

```text
DB_HOST=127.0.0.1 DB_PORT=3307 php artisan test tests/Feature/PendudukDataTableTest.php tests/Feature/NotifikasiLaporanTest.php
8 passed, 36 assertions
```

Test regresi sengaja dijalankan sebelum perbaikan dan gagal karena formula masih keluar tanpa apostrof. Setelah perbaikan, test yang sama lulus.

Lint:

```text
php -l app/Services/DataTable/ExportService.php
php -l tests/Feature/PendudukDataTableTest.php
```

Keduanya lulus. `git diff --check` juga lulus.

## Perilaku yang harus tetap sama

- Hanya Ketua RT yang dapat mengakses ekspor sesuai middleware/route yang sudah ada.
- Kolom dan urutan CSV tetap sama.
- NIK tetap dimasking.
- Nilai biasa tetap dapat dibaca sebagai teks CSV.
- Tidak ada perubahan pada JSON OCR, route, database schema, atau aturan bisnis.

## Checklist manual

1. Buat Penduduk sintetis dengan nama diawali `=`, `+`, `-`, dan `@`.
2. Buka ekspor Penduduk sebagai teks biasa.
3. Pastikan sel formula diawali apostrof.
4. Buka CSV dengan spreadsheet dan pastikan nilai tampil sebagai teks, bukan formula.
5. Pastikan NIK tetap termasking.
6. Ulangi sebagai Warga dan pastikan tetap ditolak oleh authorization yang sudah ada.

## Risiko tersisa

- Perlindungan ini berlaku pada ekspor yang menggunakan `ExportService`. Ekspor audit memiliki sanitizer lokalnya sendiri dan tidak diubah karena sudah memiliki perlindungan serupa.
- Pemeriksaan manual pada aplikasi spreadsheet tertentu belum dijalankan oleh agent; bukti otomatis memeriksa isi CSV sebagai teks.

## Rollback

Kembalikan perubahan pada `app/Services/DataTable/ExportService.php` dan `tests/Feature/PendudukDataTableTest.php`, lalu hapus laporan ini dan baris T3-2 dari `docs/audit/daftar-perbaikan.md`. Tidak ada perubahan migration atau dependency.

## Usulan pesan commit

`fix(export): netralkan formula pada sel CSV`

- Sanitasi nilai formula pada seluruh ekspor melalui `ExportService`.
- Tambahkan test regresi CSV injection dengan data sintetis.

Verifikasi: 8 test lulus, 36 assertions.
