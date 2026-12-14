# Perbaikan T4-1 — Pipeline OCR SIM kehilangan sebagian besar field

## Status

**Sebagian**

Guard pemilihan crop kartu SIM dan test regresi sudah ditambahkan. Suite FastAPI yang dapat dikoleksi lulus, tetapi full suite tidak dapat dikoleksi karena syntax error yang sudah ada pada `tests/ocr/test_private_smoke.py`. Smoke test dengan bobot YOLO/PaddleOCR nyata juga belum dijalankan.

## Penyebab

`YoloOcrEngine._card()` menerima bounding box kartu SIM berdasarkan confidence saja. Tidak ada pemeriksaan rasio kartu. README mencatat bounding box sampel SIM memiliki rasio sekitar 2,1, sedangkan kartu SIM sekitar 1,6; crop yang terlalu lebar dapat memotong/merusak area field sebelum deteksi OCR.

Adapter SIM dan mapping Laravel bukan sumber masalah yang diperbaiki. Adapter sudah dapat memetakan seluruh kontrak jika label field tersedia.

## Perubahan

- `rt-ocr-system/fast-api/src/engines/yolo.py`
  - menghitung lebar dan tinggi bounding box;
  - mengabaikan bounding box SIM dengan dimensi tidak valid;
  - mengabaikan rasio aspek SIM di luar `1.35–1.9`;
  - mempertahankan perilaku crop untuk rasio SIM yang wajar;
  - perilaku KTP, KTM, adapter, kontrak JSON, dan Laravel tidak diubah.
- `rt-ocr-system/fast-api/tests/engines/test_yolo.py`
  - menguji crop SIM dengan rasio tidak wajar memakai fallback gambar asli;
  - menguji crop SIM dengan rasio wajar tetap digunakan.

## Hasil test

| Pemeriksaan | Baseline | Sesudah perubahan |
|---|---|---|
| Full `pytest` | Gagal collection: `tests/ocr/test_private_smoke.py:4`, syntax error `from  import smoke_test` | Belum dapat dijalankan sampai file lama diperbaiki oleh pemiliknya |
| Suite dengan file rusak dikecualikan | 65 passed | 67 passed |
| Test regresi T4-1 | Belum ada | 2 passed |
| Ruff check file terkait | Belum dijalankan | Lulus |
| Ruff format check file terkait | Belum dijalankan | 2 file sudah terformat |
| Smoke model nyata | Belum dijalankan | Belum dijalankan; bobot/gambar identitas tidak digunakan |

Perintah yang lulus:

```text
pytest --ignore=tests/ocr/test_private_smoke.py
# 67 passed

pytest tests/engines/test_yolo.py
# 2 passed

ruff check src/engines/yolo.py tests/engines/test_yolo.py
ruff format --check src/engines/yolo.py tests/engines/test_yolo.py
# lulus
```

## Checklist cek manual

| Aktor/alur | Langkah | Hasil yang diharapkan |
|---|---|---|
| Pemohon/Warga | Pilih dokumen SIM dan unggah foto berizin | Laravel tetap menerima kontrak OCR yang sama; field kosong tetap masuk mode koreksi/manual |
| Pemohon/Warga | Unggah SIM dengan crop kartu sangat lebar | Crop dengan rasio tidak wajar diabaikan; engine memakai gambar input sebagai fallback, bukan crop buruk |
| Pemohon/Warga | Unggah SIM dengan rasio kartu wajar | Crop kartu tetap dipakai dan field diproses seperti sebelumnya |
| Ketua RT/Sekretaris | Buka hasil pengajuan SIM | Tidak ada perubahan role, approval, atau tampilan data; hasil OCR tetap hanya saran |
| Layanan OCR mati | Jalankan alur OCR saat FastAPI tidak tersedia | Perilaku manual fallback Laravel tetap sama; perubahan ini tidak menyentuh client/retry/kontrak |
| Input kosong/bukan gambar | Kirim tanpa gambar atau format invalid | Validasi upload yang sudah ada tetap berlaku; tidak melewati engine SIM |
| Klik ganda | Kirim OCR dua kali dari UI | Guard ini tidak mengubah limiter/client; pencegahan klik ganda tetap mengikuti kode Laravel yang ada |

Checklist manual belum dijalankan karena membutuhkan environment OCR dan gambar uji berizin.

## Yang belum teruji dan risiko tersisa

- Rasio `1.35–1.9` adalah guard berbasis bukti satu sampel dan rasio kartu nominal, bukan hasil kalibrasi dataset lapangan.
- Belum terbukti guard ini meningkatkan jumlah field pada SIM nyata tanpa bobot/model dan smoke test.
- Bounding box SIM yang sah tetapi difoto miring/vertikal dapat berada di luar rentang dan kembali ke gambar asli; perlu evaluasi dataset sebelum memperlebar atau mempersempit ambang.
- Akurasi per field, precision/recall, `missing_fields`, confidence, dan waktu inferensi belum diukur.
- Full suite masih terblokir syntax error pre-existing pada `tests/ocr/test_private_smoke.py`.
- Workspace tetap kotor dan branch tetap `master`; perubahan lama tidak disentuh.

## Cara rollback

Rollback hanya perubahan T4-1:

1. Hapus `tests/engines/test_yolo.py` yang baru dibuat.
2. Kembalikan blok guard rasio SIM di `src/engines/yolo.py` ke pemilihan `key` sebelumnya.
3. Jangan menghapus atau mengubah `tests/ocr/test_private_smoke.py`, `nul`, atau perubahan Laravel yang sudah ada.

Tidak ada migration, dependency, route, atau perubahan database.

## Usulan pesan commit

```text
fix(ocr): abaikan crop SIM dengan rasio tidak wajar

- Tolak bounding box kartu SIM yang berpotensi memotong field
- Pertahankan crop untuk rasio kartu yang wajar
- Tambah test regresi berbasis gambar sintetis

Verifikasi: pytest --ignore=tests/ocr/test_private_smoke.py lulus (67 passed); full pytest terblokir syntax error pre-existing.
```
