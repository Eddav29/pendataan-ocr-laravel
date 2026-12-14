# Perbaikan T4-4/T6-1/T6-4 — Kapasitas worker dan resource deployment

## Status

**Sebagian**

Dokumentasi worker sudah disamakan dengan Dockerfile/Compose yang nyata: deployment saat ini memakai satu worker. Resource limit, restart policy, dan peak RAM/CPU belum diubah atau dibuktikan karena membutuhkan pengukuran staging saat model berjalan.

## Perubahan

- `fast-api/README.md`
  - contoh Windows dan Linux diubah dari `--workers 2` menjadi `--workers 1`;
  - dokumentasi hasil RSS dijelaskan sebagai pengukuran satu worker, bukan peak inferensi;
  - tidak ada perubahan pada Dockerfile atau Compose.

## Verifikasi

- Baseline suite FastAPI dengan test syntax-error lama dikecualikan: **68 passed**.
- Sesudah perubahan dokumentasi tidak ada kode runtime yang berubah; suite terkait tidak dijalankan ulang karena perubahan hanya README.
- Full `pytest` tetap terblokir oleh syntax error pre-existing pada `tests/ocr/test_private_smoke.py:4` (`from  import smoke_test`).
- `docker version`: tersedia, server Docker `29.10.1`.
- FastAPI berhasil dijalankan dengan credential sintetis dan healthcheck menjadi `healthy`.
- `docker stats --no-stream rt-ocr-fastapi-1` setelah startup:
  - RAM: **692,7 MiB / 7,452 GiB**;
  - CPU idle saat pengukuran: **0,26%**;
  - container tidak memiliki memory/CPU limit (`memory_limit=0`, `nano_cpus=0`).
- Satu proses worker berjalan sesuai Dockerfile.
- Setelah pengukuran, container FastAPI dihentikan kembali.
- Pengukuran peak saat inferensi KTP/SIM/KTM dan request bersamaan belum dilakukan.
- Metadata sebelum pengukuran:
  - FastAPI: exit `143`, `OOMKilled=false`.
  - MySQL: exit `137`, `OOMKilled=false`.

Exit `137` berarti proses menerima SIGKILL, tetapi `OOMKilled=false` membuat penyebab OOM belum dapat dipastikan hanya dari metadata tersebut.

## Cara mengukur RAM/CPU saat FastAPI berjalan

Jalankan dari `rt-ocr-compose`:

```powershell
docker compose up -d fastapi

docker stats --no-stream rt-ocr-fastapi-1
```

Untuk pengukuran selama startup dan inferensi:

```powershell
docker stats rt-ocr-fastapi-1
```

Di terminal lain, cek readiness:

```powershell
Invoke-WebRequest http://127.0.0.1:8000/health
```

Catatan: Compose utama tidak mempublikasikan port FastAPI ke host. Gunakan service Laravel/Nginx yang memang dikonfigurasi, atau konfigurasi debug lokal yang sudah tersedia; jangan menambahkan port production hanya untuk pengukuran.

Catat minimal:

- RAM saat container mulai;
- RAM setelah healthcheck ready;
- RAM setelah satu OCR KTP, SIM, dan KTM;
- peak RAM saat request bersamaan;
- CPU dan waktu startup;
- status container setelah timeout atau request paralel.

## Yang belum teruji dan risiko tersisa

- Pengukuran baru mencakup startup/idle, bukan peak inferensi.
- Tidak ada `restart`, resource limit CPU/memori, atau alarm pada Compose.
- RAM startup baru terukur sekitar 692,7 MiB pada host ini; angka tidak boleh dijadikan limit produksi tanpa peak test.
- Kapasitas satu worker dan efek `503/504` pada beban paralel belum diukur.
- Exit `137` MySQL perlu dikorelasikan dengan log Docker/host sebelum disebut OOM.
- Perubahan hanya dokumentasi; T4-4 dan T6-4 belum selesai.

## Cara rollback

Kembalikan tiga contoh `--workers 1` di `fast-api/README.md` menjadi `--workers 2` dan hapus penjelasan satu worker. Tidak ada migration, dependency, route, atau data yang diubah.

## Usulan pesan commit

```text
fix(deployment): samakan dokumentasi dengan satu worker FastAPI

- Gunakan satu worker pada contoh menjalankan layanan
- Jelaskan batasan pengukuran RSS satu worker

Verifikasi: pytest --ignore=tests/ocr/test_private_smoke.py lulus (68 passed).
```
