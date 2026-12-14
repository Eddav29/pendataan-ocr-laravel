# Perbaikan T3-1 — TTL file OCR sementara

## Status

**Sebagian**

Cleanup TTL sudah ditambahkan dan test relevan lulus. Full suite Laravel timeout setelah 120 detik tanpa output, sehingga tidak boleh dinyatakan seluruh regresi sudah lulus.

## Penyebab

Foto hasil normalisasi disimpan pada `storage/app/private/identitas/tmp/{token}.jpg`. Cleanup sebelumnya hanya terjadi pada retry OCR, error, kualitas gagal, atau submit eksplisit. Jika pengguna menutup browser di tengah wizard, file dapat tertinggal tanpa batas waktu.

## Perubahan

- `app/Console/Commands/OcrBersihkanSementara.php`
  - menambahkan command `ocr:cleanup-temp`;
  - TTL default 86400 detik (24 jam);
  - hanya memeriksa file di folder `tmp` pada disk `identitas`;
  - menghapus file yang melewati TTL;
  - menolak TTL kosong, nol, atau bukan bilangan positif;
  - hanya menampilkan jumlah file yang dihapus, bukan nama/isi file.
- `routes/console.php`
  - mendaftarkan cleanup harian dengan `Schedule::command('ocr:cleanup-temp')->daily()`.
- `tests/Unit/OcrCleanupTempCommandTest.php`
  - menguji file temporary lama dihapus;
  - menguji file temporary baru tetap ada;
  - menguji dokumen final `dokumen/` tidak disentuh;
  - menguji TTL tidak valid ditolak.

Cleanup langsung saat submit/error/retry tetap dipertahankan.

## Hasil test

| Pemeriksaan | Baseline | Sesudah perubahan |
|---|---|---|
| Test command cleanup | Belum tersedia | 2 passed, 6 assertions |
| Test storage/OCR terkait | Belum dijalankan pada unit ini | 19 passed, 144 assertions |
| Scheduler | Belum ada task cleanup | `schedule:list` menampilkan cleanup harian |
| Full Laravel suite | Timeout setelah 120 detik tanpa output | Timeout setelah 120 detik tanpa output |
| Database test | `phpunit.xml` memakai `pendataan_rt_test` | Test relevan tetap memakai konfigurasi test tersebut |

Perintah yang lulus:

```text
php artisan test tests/Unit/OcrCleanupTempCommandTest.php tests/Unit/PengolahGambarTest.php tests/Feature/OcrEndpointTest.php
# 19 passed

CACHE_STORE=array APP_ENV=testing DB_DATABASE=pendataan_rt_test php artisan schedule:list
# php artisan ocr:cleanup-temp tampil setiap hari pukul 00:00
```

Percobaan awal `schedule:list` tanpa override gagal karena cache/database lokal `127.0.0.1:3306` tidak aktif; tidak ada data aplikasi yang disentuh. Verifikasi ulang memakai cache array dan database test berhasil.

## Checklist cek manual per role/alur

| Aktor/alur | Langkah | Hasil yang diharapkan |
|---|---|---|
| Pemohon/Warga | Unggah foto lalu hentikan wizard sebelum submit | File tetap tersedia sebelum TTL, lalu terhapus setelah command melewati TTL |
| Pemohon/Warga | Berhasil submit pengajuan | File temporary dibersihkan dan dokumen final tetap tersedia |
| Pemohon/Warga | OCR gagal atau kualitas buruk | Cleanup langsung yang sudah ada tetap berjalan |
| Ketua RT/Sekretaris | Membuka dokumen final setelah cleanup | Dokumen final pada `dokumen/` tidak terhapus |
| Operator | Jalankan `php artisan ocr:cleanup-temp --ttl=86400` | Hanya file temporary yang cukup lama dihapus |
| Operator | Jalankan dengan `--ttl=0` atau nilai kosong | Command gagal validasi dan tidak menghapus file |
| Scheduler | Jalankan `php artisan schedule:work` | Cleanup dipanggil sesuai jadwal harian |

Cek manual pada storage deployment belum dijalankan karena membutuhkan container dan data sintetis staging.

## Yang belum teruji dan risiko tersisa

- Scheduler container harus benar-benar berjalan agar task harian dieksekusi.
- Waktu file bergantung metadata filesystem/storage driver; disk `identitas` saat ini adalah local private disk.
- Belum ada metrik/alert jumlah file temporary yang tertinggal.
- Full suite Laravel timeout dan perlu diperiksa terpisah.
- TTL 24 jam adalah default operasional, bukan hasil pengukuran durasi wizard lapangan.

## Cara rollback

1. Hapus `app/Console/Commands/OcrBersihkanSementara.php`.
2. Hapus import `Schedule` dan baris `Schedule::command(...)` dari `routes/console.php`.
3. Hapus `tests/Unit/OcrCleanupTempCommandTest.php`.
4. Tidak perlu migration atau perubahan database.

## Usulan pesan commit

```text
fix(ocr): bersihkan file sementara berdasarkan TTL

- Tambah command cleanup file OCR sementara dengan TTL 24 jam
- Jadwalkan cleanup harian tanpa menyentuh dokumen final
- Tambah test file lama, baru, final, dan TTL tidak valid

Verifikasi: test relevan 19 passed; full suite timeout 120 detik.
```
