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

## Batas dua repository

[TERVERIFIKASI] FastAPI tidak berada di subfolder Laravel; dokumentasi/setup FastAPI sendiri menyebut root Git `fast-api/`, dan lokasi model dihitung terhadap `PROJECT_ROOT` FastAPI. Rujukan: `../fast-api/README.md:66-70`, `../fast-api/src/engines/config.py:14-28`.

Karena repositorinya terpisah, perubahan kode atau dokumentasi OCR perlu dikelola pada repo FastAPI, bukan dianggap bagian dari commit Laravel. Link `../fast-api/...` hanya berlaku jika kedua checkout berada berdampingan dalam struktur direktori seperti lingkungan audit.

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

## Cache, sesi, dan queue

[TERVERIFIKASI] Default konfigurasi Laravel adalah session `file` dengan lifetime 120 menit, cache `database`, dan queue `database`. `phpunit.xml` mengganti session menjadi `array`, cache menjadi `array`, dan queue menjadi `sync` untuk test. Rujukan: `config/session.php:21-37`, `config/cache.php:18-19`, `config/queue.php:16-16`, `phpunit.xml:27-38`.

[TIDAK DITEMUKAN] Konfigurasi Redis sebagai default koneksi aplikasi tidak terbukti dari default config yang dibaca. Jangan menyebut Redis sebagai layanan runtime yang aktif tanpa override environment yang diverifikasi.

Selanjutnya: [Struktur project](03-struktur-project.md).
