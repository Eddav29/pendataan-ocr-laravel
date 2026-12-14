# Perbaikan T1-1 — Kontrak DataUsulan terduplikasi

## Status
**Sebagian**. Duplikasi pemetaan `DataUsulan` sudah dipusatkan pada service bersama dan test unit lulus. Test fitur pengajuan belum dapat dijalankan karena koneksi MySQL ke database test `pendataan_rt_test` pada `127.0.0.1:3306` ditolak. Tidak ada commit atau push.

## Penyebab
Dua entry point membuat `DataUsulan` langsung dengan pemetaan kolom yang berbeda:

- `app/Http/Controllers/PendataanController.php`
- `app/Http/Controllers/Publik/PendataanOtomatisController.php`

Perbedaan nama input dan nama kolom membuat penambahan atau perubahan field berisiko hanya diterapkan pada salah satu alur.

## Solusi
Pemetaan input ke kolom `data_usulan` dan pembuatan record dipusatkan pada:

- `app/Services/Pendataan/DataUsulanService.php`

Kedua controller sekarang hanya menyiapkan data dari alur masing-masing, lalu memanggil `DataUsulanService::simpan()`. Perbedaan yang memang khusus alur tetap dipertahankan: pembuatan akun dan token pada alur publik, serta guard, transaksi, route, dan notifikasi yang sudah ada. Import model yang menjadi yatim setelah ekstraksi dihapus dari kedua controller.

## File diubah

- `app/Services/Pendataan/DataUsulanService.php` — service pemetaan dan penyimpanan bersama.
- `app/Http/Controllers/PendataanController.php` — memakai service bersama.
- `app/Http/Controllers/Publik/PendataanOtomatisController.php` — memakai service bersama.
- `tests/Unit/DataUsulanServiceTest.php` — test pemetaan field sintetis.
- `docs/audit/fix-T1-1.md` — laporan ini.
- `docs/audit/daftar-perbaikan.md` — status perbaikan.

## Perilaku yang harus tetap sama

- Kedua route tetap menggunakan validasi, guard NIK/dokumen, transaksi, status pengajuan, akun, token, notifikasi, dan redirect masing-masing.
- Pengajuan tetap disimpan sebagai `PengajuanPendataan` dan `DataUsulan`, bukan langsung sebagai `Penduduk`.
- Kontrak JSON OCR dan route aplikasi tidak diubah.
- Data identitas pada test hanya sintetis.

## Hasil test

| Pemeriksaan | Hasil |
|---|---|
| Test awal service sebelum implementasi | Gagal sesuai harapan: class `DataUsulanService` belum ada |
| `php artisan test tests/Unit/DataUsulanServiceTest.php` | **Lulus**, 1 test, 6 assertions |
| `php artisan test tests/Feature/PendataanDinamisTest.php` | **Tidak dapat dijalankan**: koneksi ke `pendataan_rt_test` ditolak oleh MySQL pada `127.0.0.1:3306` |
| `php artisan test tests/Feature/PendataanDinamisTest.php tests/Feature/Database/SkemaTest.php` | **Tidak dapat dijalankan**: koneksi MySQL test ditolak; tidak ada migrasi/seed yang dijalankan |
| Full Laravel suite | Tidak dinyatakan lulus; sebelumnya timeout tanpa output |

## Checklist cek manual per alur

1. Jalur akun: kirim form pendataan dengan data sintetis → pengajuan berstatus `Pending`, satu `DataUsulan` dibuat, lalu redirect ke status pengajuan.
2. Jalur publik/wizard: selesaikan wizard dengan data sintetis → akun Warga, pengajuan, token pelacakan, dan satu `DataUsulan` dibuat.
3. Dokumen SIM/KTM: gunakan nomor sintetis sesuai kategori → guard nomor dokumen tetap berjalan dan pemetaan field tetap tersimpan.
4. KK existing: pilih KK pada wilayah yang sama → `kk_tujuan` tetap menunjuk KK tersebut.
5. KK baru: pilih buat KK baru → nomor KK usulan tetap mengikuti perilaku alur publik.
6. OCR tidak tersedia: kirim alur publik tanpa hasil OCR tetapi dengan file valid → perilaku penyimpanan file dan pengajuan tetap seperti sebelumnya.

Hasil manual di atas belum dijalankan oleh agent pada sesi ini karena database test tidak tersedia.

## Yang belum teruji dan risiko tersisa

- Test feature yang membuat pengajuan belum teruji sampai MySQL test tersedia.
- Kesetaraan end-to-end antara dua route belum dapat dibuktikan dengan perbandingan record database.
- Full Laravel suite belum lulus/terbukti karena timeout dan koneksi test tidak tersedia.
- Service juga dipakai oleh alur lain yang membuat `DataUsulan` secara langsung, misalnya controller KK; penyatuan itu berada di luar T1-1 dan tidak diubah.

## Cara rollback

Kembalikan perubahan pada lima file implementasi/test di atas, lalu hapus file laporan ini dan baris T1-1 pada `docs/audit/daftar-perbaikan.md`. Tidak ada migration atau perubahan dependency sehingga tidak ada rollback database.

## Usulan pesan commit

`refactor(pendataan): satukan pemetaan data usulan`

- Pusatkan pemetaan `DataUsulan` pada service bersama untuk dua alur pengajuan.
- Pertahankan perbedaan akun, token, guard, transaksi, dan notifikasi tiap alur.

Verifikasi: `php artisan test tests/Unit/DataUsulanServiceTest.php` lulus; test feature menunggu MySQL database test.
