# 2. Arsitektur dan Komunikasi

Tujuan dokumen ini adalah menjelaskan komponen runtime dan aliran request lintas dua repository.

## Komponen

[TERVERIFIKASI] `pendataan-ocr` adalah aplikasi web Laravel dengan routes web dan tampilan Blade. `fast-api` adalah aplikasi FastAPI tersendiri; `create_app()` menyiapkan lifespan, registry engine, middleware request id, endpoint health, dan router OCR. Rujukan: `routes/web.php:24-47`, `../fast-api/src/main.py:24-102`.

```mermaid
flowchart TD
    Browser[Browser]
    Laravel[Laravel web application]
    MySQL[(MySQL database)]
    Private[Private identity storage]
    FastAPI[FastAPI OCR service]
    YOLO[YOLO document detector]
    Paddle[Shared Paddle text recognition]
    Browser --> Laravel
    Laravel --> MySQL
    Laravel --> Private
    Laravel -->|HTTP multipart, X-Service-Key| FastAPI
    FastAPI --> YOLO
    FastAPI --> Paddle
```

[TERVERIFIKASI] Laravel membuat request HTTP ke `/v1/ocr/extract` dengan `X-Service-Key`, `X-Request-Id`, gambar JPEG, dan `document_type`. FastAPI mengautentikasi header dan memilih engine dari registry. Rujukan: `app/Services/Ocr/OcrClient.php:76-88`, `../fast-api/src/auth.py:10-23`, `../fast-api/src/ocr/router.py:8-21`, `../fast-api/src/engines/registry.py:45-58`.

## Batas repository

[TERVERIFIKASI] Sistem lokal terdiri dari tiga repository yang diletakkan berdampingan:

```text
rt-ocr-system/
├── pendataan-ocr/   # aplikasi Laravel dan form web
├── fast-api/        # layanan OCR FastAPI dan model pipeline
└── rt-ocr-compose/  # Docker Compose dan Dockerfile
```

FastAPI tidak berada di dalam subfolder Laravel. `rt-ocr-compose` juga bukan source code Laravel; folder ini hanya mengatur cara dua aplikasi tersebut dijalankan bersama MySQL, Redis, worker, scheduler, dan Nginx. Rujukan: `../fast-api/src/main.py:24-102`, `../rt-ocr-compose/compose.yaml:1-167`.

Karena repository terpisah, commit perubahan Laravel, FastAPI, dan Compose dilakukan pada repository masing-masing. Jangan menjalankan `git add .` dari folder induk karena dapat memasukkan repository lain sekaligus.

## Diagram urutan OCR

```mermaid
sequenceDiagram
    participant B as Browser
    participant L as Laravel
    participant S as Private storage
    participant F as FastAPI
    participant E as OCR engines
    B->>L: POST /ocr/ekstrak (foto, jenis_dokumen, CSRF)
    L->>L: Validasi request dan normalisasi gambar
    L->>S: Simpan JPEG sementara
    L->>F: POST /v1/ocr/extract (multipart + service key)
    F->>F: Validasi upload, decode, cek kualitas
    F->>E: YOLO deteksi ROI lalu Paddle baca teks
    E-->>F: Field + confidence
    F-->>L: JSON hasil OCR
    L->>L: Map field menjadi saran form
    L-->>B: JSON no-store
```

[TERVERIFIKASI] Urutan ini mengikuti route OCR Laravel, `OcrService`, client HTTP, dependency decode FastAPI dan service ekstraksi. Rujukan: `routes/web.php:26-28`, `app/Services/Ocr/OcrService.php:25-115`, `app/Services/Ocr/OcrClient.php:76-88`, `../fast-api/src/ocr/dependencies.py:37-56`, `../fast-api/src/ocr/service.py:22-74`.

## Docker lokal dan port

[TERVERIFIKASI] Pada konfigurasi lokal, hanya Nginx yang dipublikasikan ke host pada `http://127.0.0.1:8081`. FastAPI, MySQL, dan Redis berkomunikasi melalui jaringan Docker; FastAPI tidak perlu dibuka ke browser untuk dipakai Laravel. Override debug dapat mempublikasikan FastAPI pada `http://127.0.0.1:8001` dan MySQL/Redis pada port debug, tetapi hanya untuk pemeriksaan lokal. Rujukan: `../rt-ocr-compose/compose.override.yaml:1-3`, `../rt-ocr-compose/compose.debug.yaml:1-10`.

Gunakan port sesuai tujuan:

| URL | Layanan | Kegunaan |
|---|---|---|
| `http://127.0.0.1:8081` | Laravel melalui Nginx | Pengujian web |
| `http://127.0.0.1:8001/docs` | FastAPI Docker saat debug aktif | Pengujian OCR langsung |
| `http://127.0.0.1:8000` | FastAPI native atau layanan lain | Jangan diasumsikan sebagai FastAPI Docker |

Jika port `8001` sudah dipakai proses Python native, hentikan proses native terlebih dahulu sebelum mengaktifkan override debug Docker. Rujukan: `../rt-ocr-compose/compose.yaml:47-60`, `../rt-ocr-compose/compose.debug.yaml:7-10`.

## Cache, sesi, dan queue

[TERVERIFIKASI] Default konfigurasi Laravel adalah session `file` dengan lifetime 120 menit, cache `database`, dan queue `database`. `phpunit.xml` mengganti session menjadi `array`, cache menjadi `array`, dan queue menjadi `sync` untuk test. Rujukan: `config/session.php:21-37`, `config/cache.php:18-19`, `config/queue.php:16-16`, `phpunit.xml:27-38`.

[TIDAK DITEMUKAN] Konfigurasi Redis sebagai default koneksi aplikasi tidak terbukti dari default config yang dibaca. Jangan menyebut Redis sebagai layanan runtime yang aktif tanpa override environment yang diverifikasi.

Selanjutnya: [Struktur project](03-struktur-project.md).
