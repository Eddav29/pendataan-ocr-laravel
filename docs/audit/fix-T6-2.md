# Perbaikan T6-2 — Credential database Compose tidak konsisten

## Status

**Selesai**

Temuan diperbaiki dengan menghapus fallback password database dan menjadikan credential wajib berasal dari environment eksternal. Tidak ada secret yang ditulis ke repository.

## Penyebab

`laravel-app` memiliki fallback password non-kosong, sedangkan worker, scheduler, dan MySQL memakai fallback kosong. Saat environment tidak lengkap, service dapat memakai credential berbeda dan gagal tersambung secara tidak seragam.

## Perubahan

File yang diubah:

- `rt-ocr-compose/compose.yaml`
  - `DB_PASSWORD` pada `laravel-app`, `laravel-worker`, dan `laravel-scheduler` sekarang wajib diisi;
  - `MYSQL_PASSWORD` memakai `DB_PASSWORD` wajib yang sama;
  - `MYSQL_ROOT_PASSWORD` juga wajib diisi;
  - fallback credential dihapus.

File yang tidak diubah:

- Laravel application code, route, database schema, test database, dan kontrak OCR.
- Script backup T6-3 tetap memakai credential yang tersedia di container MySQL.

## Hasil test

| Pemeriksaan | Hasil |
|---|---|
| Compose dengan `DB_PASSWORD` dan `MYSQL_ROOT_PASSWORD` sintetis | Lulus: `docker compose config -q` |
| Compose dengan `DB_PASSWORD` kosong | Ditolak dengan pesan variable wajib |
| Compose dengan `MYSQL_ROOT_PASSWORD` kosong | Ditolak dengan pesan variable wajib |
| Database/production dijalankan | Tidak dijalankan |
| Secret atau `.env` dibuka | Tidak |

Perintah validasi yang lulus:

```text
DB_PASSWORD=synthetic-db-password MYSQL_ROOT_PASSWORD=synthetic-root-password docker compose config -q
```

Perintah validasi credential kosong gagal sesuai harapan dan menghasilkan error konfigurasi, bukan startup service:

```text
DB_PASSWORD= docker compose config -q
```

## Checklist cek manual per service/role

| Area | Langkah | Hasil yang diharapkan |
|---|---|---|
| Operator deployment | Isi `DB_PASSWORD` dan `MYSQL_ROOT_PASSWORD` melalui secret manager/environment | `docker compose config -q` lulus dan semua service menerima credential yang sama |
| Operator deployment | Jalankan tanpa `DB_PASSWORD` | Compose berhenti sebelum container dibuat |
| Operator deployment | Jalankan tanpa `MYSQL_ROOT_PASSWORD` | Compose berhenti sebelum container dibuat |
| Laravel web | Setelah credential valid, akses login/beranda | Web dapat tersambung ke MySQL |
| Laravel worker | Setelah credential valid, jalankan worker | Worker dapat tersambung ke MySQL/queue |
| Laravel scheduler | Setelah credential valid, jalankan scheduler | Scheduler tidak gagal karena credential database |
| Warga/Ketua RT/Sekretaris | Gunakan aplikasi setelah deployment valid | Tidak ada perubahan authorization atau perilaku aplikasi |
| FastAPI/OCR | Jalankan OCR | Tidak terpengaruh; FastAPI tidak memakai database aplikasi |

Cek manual service nyata belum dijalankan agar tidak menyentuh database atau environment pengguna.

## Yang belum teruji dan risiko tersisa

- Nilai secret environment production tidak diperiksa.
- Koneksi nyata web/worker/scheduler ke MySQL belum diuji.
- Kebijakan secret manager, rotasi password, dan permission operator belum diverifikasi.
- `DB_USERNAME` dan `DB_DATABASE` masih memiliki fallback non-rahasia; temuan ini hanya memperbaiki ketidakkonsistenan credential password.
- Workspace tetap memiliki perubahan lama yang tidak terkait dan tidak disentuh.

## Cara rollback

Kembalikan tiga ekspresi `DB_PASSWORD` dan dua ekspresi MySQL di `rt-ocr-compose/compose.yaml` ke versi sebelumnya. Rollback hanya konfigurasi Compose; tidak ada migration atau data yang perlu dipulihkan.

## Usulan pesan commit

```text
fix(deployment): wajibkan credential database dari environment

- Hapus fallback password database pada seluruh service
- Samakan password Laravel dan MySQL melalui DB_PASSWORD
- Wajibkan MYSQL_ROOT_PASSWORD sebelum Compose berjalan

Verifikasi: docker compose config -q dengan placeholder sintetis lulus.
```
