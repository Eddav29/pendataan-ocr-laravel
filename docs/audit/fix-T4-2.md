# Eksperimen T4-2 — Konfigurasi model recognizer OCR

## Status

**Sebagian**

Perubahan reversible sudah dibuat agar model recognizer PaddleOCR dapat dipilih melalui environment tanpa mengubah default. Kesetaraan hasil dengan notebook SIM/KTM belum terbukti karena notebook, bobot, dan konfigurasi lengkapnya tidak tersedia di repository. Jangan menyatakan T4-2 selesai sebelum smoke test pada model nyata dan dataset yang sama dilakukan.

## Perubahan

- `fast-api/src/engines/paddle.py`
  - membaca `PADDLE_REC_MODEL`;
  - tetap memakai `PP-OCRv6_medium_rec` jika environment kosong;
  - model tidak didukung menyebabkan startup gagal melalui error handling yang sudah ada.
- `fast-api/tests/engines/test_paddle.py`
  - menambahkan test override environment;
  - mempertahankan test default dan shared reader.
- `fast-api/README.md`
  - mendokumentasikan default dan override model untuk eksperimen local/staging.

Tidak ada perubahan kontrak JSON OCR, mapping Laravel, route, dependency, atau database.

## Hasil test

| Pemeriksaan | Hasil |
|---|---|
| Baseline suite tanpa file test rusak | 67 passed |
| Test `tests/engines/test_paddle.py` sesudah perubahan | 6 passed |
| Suite tanpa `tests/ocr/test_private_smoke.py` sesudah perubahan | 68 passed |
| Ruff check file terkait | Lulus |
| Ruff format check file terkait | Lulus |
| Full `pytest` | Gagal collection karena `tests/ocr/test_private_smoke.py:4` memiliki `from  import smoke_test` |
| Perbandingan model nyata dengan notebook | Belum dilakukan |

## Cara mencoba secara lokal

Dari folder `fast-api`, gunakan model yang benar-benar didukung oleh PaddleOCR yang terpasang. Contoh berikut hanya format penggunaan; nama model harus dikonfirmasi dari konfigurasi/model notebook yang sah:

PowerShell:

```powershell
$env:PADDLE_REC_MODEL = "<nama-model-yang-didukung>"
$env:OMP_NUM_THREADS = "2"
python -m uvicorn src.main:app --host 127.0.0.1 --port 8001 --workers 1
```

Kemudian jalankan smoke test dengan sampel SIM berizin lokal:

```powershell
python -m scripts.smoke_test --engine-only
```

Hapus override setelah eksperimen agar kembali ke default:

```powershell
Remove-Item Env:PADDLE_REC_MODEL
```

`PP-OCRv5` dan `PP-OCRv4` pada README adalah deskripsi pipeline notebook, bukan nama model recognizer yang sudah diverifikasi kompatibel dengan API `TextRecognition` versi saat ini. Jangan menebak nama model pada staging/produksi.

## Perilaku yang harus tetap sama

- Default tetap `PP-OCRv6_medium_rec`.
- Semua engine masih memakai satu shared reader pada satu worker.
- `fields` dan `missing_fields` tetap mengikuti kontrak yang ada.
- Nilai yang tidak terbaca tidak ditebak.
- Laravel tetap menerima OCR sebagai saran yang dapat dikoreksi.
- Error startup tetap disanitasi dan readiness dapat gagal secara aman.

## Yang belum teruji dan risiko tersisa

- Model override belum dijalankan dengan bobot/cache PaddleOCR nyata.
- Belum diketahui nama model recognizer yang tepat untuk menyamai notebook SIM atau KTM.
- Satu shared reader berarti override ini memilih satu model untuk KTP, SIM, dan KTM sekaligus; ini belum menyelesaikan perbedaan pipeline per dokumen secara penuh.
- Mengubah model dapat mengubah RAM, waktu startup, waktu inferensi, dan hasil field.
- Full suite terblokir oleh syntax error pre-existing pada `tests/ocr/test_private_smoke.py`.
- Workspace tetap kotor dan branch tetap `master`; perubahan lain tidak disentuh.

## Cara rollback

Hapus test tambahan dan kembalikan `paddle.py` ke `model_name=REC_MODEL`. Hapus paragraf override pada README. Tidak ada migration atau data yang perlu di-rollback.

## Usulan pesan commit

```text
feat(ocr): jadikan model recognizer dapat dikonfigurasi

- Tambah override PADDLE_REC_MODEL dengan default tetap PP-OCRv6
- Tambah test konfigurasi dan dokumentasi eksperimen

Verifikasi: pytest --ignore=tests/ocr/test_private_smoke.py lulus (68 passed).
```
