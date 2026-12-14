# Perbaikan T6-3 — Backup dan restore database/dokumen

## Status

**Sebagian**

Script, test sintetis, dan uji integrasi pada Compose disposable dengan database/storage sintetis sudah lulus. Status belum dinaikkan menjadi Selesai karena retensi, salinan off-host, jadwal operator, dan uji pada staging deployment yang sebenarnya belum dibuktikan.

## Temuan dan penyebab

Temuan `T6-3` menyatakan repository hanya memiliki named volume `mysql_data` dan `laravel_storage`, tanpa prosedur backup/restore, retensi, verifikasi, atau pemulihan dokumen privat. Named volume menjaga data tetap ada saat container dibuat ulang, tetapi tidak melindungi dari kerusakan host/volume.

## Solusi

Ditambahkan dua script POSIX shell tanpa dependency aplikasi baru:

- `rt-ocr-compose/scripts/backup_data.sh`
  - mengambil dump database aplikasi yang dikonfigurasi pada `MYSQL_DATABASE` dengan `--single-transaction`, routines, triggers, dan `--no-tablespaces`;
  - menghapus instruksi `SET GLOBAL INNODB_STATS_AUTO_RECALC` yang membutuhkan privilege admin dan tidak diperlukan untuk pemulihan data aplikasi;
  - mengarsipkan `/var/www/html/storage/app/private` dari container Laravel;
  - mengenkripsi kedua artefak dengan `openssl` AES-256-CBC, PBKDF2, dan salt;
  - menyimpan hasil pada direktori UTC bertimestamp agar backup lama tidak tertimpa;
  - menggunakan staging dan pemindahan artefak setelah enkripsi selesai;
  - menolak `BACKUP_DIR` atau `BACKUP_KEY_FILE` yang kosong/tidak dapat dibaca.
- `rt-ocr-compose/scripts/restore_data.sh`
  - hanya berjalan dengan `CONFIRM_RESTORE=YES`;
  - mendekripsi dump dan arsip ke file sementara dengan permission privat;
  - mengimpor database dan storage sebagai langkah terpisah sehingga kegagalan salah satu langkah tidak tertutup oleh status pipeline;
  - tidak menjalankan migration, seed, atau mengubah kontrak aplikasi.

Runbook penggunaan berada di `rt-ocr-compose/scripts/README-backup.md`.

## Pemakaian kode yang terdampak

Backup/restore tidak dipanggil oleh route, view, JavaScript, job Laravel, atau layanan FastAPI. Script hanya berinteraksi dengan service Compose `mysql` dan `laravel-app`, sehingga alur web, database schema, dan kontrak OCR tidak berubah.

## Hasil test

| Pemeriksaan | Baseline | Sesudah perubahan |
|---|---|---|
| Test relevan backup/restore sintetis | Belum tersedia | Lulus: `sh scripts/test_backup_restore.sh` |
| Syntax script shell | Belum tersedia | Lulus: `sh -n scripts/backup_data.sh scripts/restore_data.sh scripts/test_backup_restore.sh` |
| Uji integrasi Compose disposable | Belum tersedia | Lulus: backup terenkripsi, tabel sintetis dan file sintetis dihapus, lalu keduanya pulih setelah restore |
| Full Laravel suite | Timeout setelah 120 detik, tanpa output | Tidak dijalankan ulang; tidak relevan untuk menguji script operasional backup/restore |
| Database test | `phpunit.xml` mengarah ke `pendataan_rt_test` | Tidak digunakan; uji memakai database disposable sintetis |

Test sintetis memakai data dan key palsu, fake `docker`, serta direktori sementara. Tidak ada database atau dokumen warga yang dibuka.

## Checklist cek manual per role

| Aktor | Langkah | Hasil yang diharapkan |
|---|---|---|
| Operator deployment | Jalankan backup dengan `BACKUP_DIR` eksternal dan key file terpisah | Dua file `.enc`, manifest, permission privat, dan direktori timestamp dibuat |
| Operator deployment | Jalankan backup kedua kali | Backup pertama tetap ada dan tidak tertimpa |
| Operator deployment | Hapus/isolasi volume pada staging lalu restore dengan `CONFIRM_RESTORE=YES` | Database dan storage privat pulih, lalu verifikasi jumlah data, FK, file, dan permission |
| Warga/Ketua RT/Sekretaris | Akses web selama backup | Alur web dan authorization tetap memakai route yang sama; tidak ada route baru |
| Layanan OCR | Jalankan OCR selama backup | Kontrak dan endpoint OCR tidak berubah; backup hanya mengambil database/storage |

Checklist produksi belum dijalankan karena membutuhkan environment staging, Docker aktif, backup key, dan data sintetis.

## Yang belum teruji dan risiko tersisa

- Full suite Laravel timeout sehingga tidak ada bukti seluruh regresi telah diperiksa.
- Backup/restore pada MySQL dan storage Docker produksi/staging sebenarnya belum dijalankan; yang sudah dijalankan adalah Compose disposable dengan data sintetis.
- Retensi, replikasi off-host, monitoring kegagalan, dan jadwal operator masih menjadi tanggung jawab deployment; runbook tidak membuat scheduler otomatis.
- `openssl`, `tar`, dan Docker Compose harus tersedia pada host operasional.
- Restore menimpa data tujuan dan harus dilakukan pada instance yang dihentikan/terisolasi.
- Branch tetap `master` dan workspace sudah memiliki perubahan sebelumnya yang tidak terkait; perubahan tersebut tidak disentuh.

## Cara rollback

Rollback kode: hapus `backup_data.sh`, `restore_data.sh`, `test_backup_restore.sh`, dan `README-backup.md` dari branch perubahan. Tidak ada migration atau perubahan database yang perlu di-rollback. Backup yang sudah dibuat tidak perlu dihapus saat rollback; simpan atau hapus mengikuti kebijakan retensi operator.

## Usulan pesan commit

```text
fix(deployment): tambahkan backup terenkripsi database dan storage

- Tambah backup MySQL dan storage privat dengan output bertimestamp
- Tambah restore eksplisit dengan konfirmasi dan runbook operasional
- Tambah test sintetis tanpa database atau data warga

Verifikasi: `sh scripts/test_backup_restore.sh`, lint shell, dan uji integrasi Compose disposable dengan data sintetis lulus; full Laravel suite tidak dijalankan ulang karena tidak relevan untuk script ini.
```
