# 10. Modul OCR

Tujuan dokumen ini adalah menerangkan perjalanan gambar dari form Laravel menuju dua model pipeline pada repository FastAPI.

## Batas layanan

[TERVERIFIKASI] OCR adalah service FastAPI terpisah tanpa database. Route `POST /v1/ocr/extract` memerlukan `X-Service-Key`; `/health` melaporkan kesiapan engine. Model YOLO dibaca dari file lokal konfigurasi, sedangkan PaddleX/PaddleOCR punya cache model terpisah. Rujukan: `../fast-api/README.md:1-5`, `../fast-api/src/ocr/router.py:8-21`, `../fast-api/src/main.py:93-100`, `../fast-api/src/engines/config.py:26-32`.

Versi dependency yang tercantum: FastAPI 0.165.0, Uvicorn 0.54.0, Ultralytics 8.4.215, Torch 2.15.0, Torchvision 0.29.2, PaddlePaddle 3.3.1, PaddleOCR 3.7.0. Rujukan: `../fast-api/requirements/base.txt:1-7`, `../fast-api/requirements/prod.txt:1-6`.

## Laravel: validasi, preprocessing, request

1. `POST /ocr/ekstrak` memakai middleware throttle dan Form Request memvalidasi file sampai 5120 KB dan enum jenis dokumen. Rujukan: `routes/web.php:26-28`, `app/Http/Requests/Publik/EkstrakOcrRequest.php:11-25`.
2. `PengolahGambar` mengecek ukuran aktual, MIME, dimensi/pixel limit, membaca image dan menormalkan ke JPEG. Rujukan: `app/Services/Berkas/PengolahGambar.php:14-94`.
3. JPEG sementara ditaruh di disk `identitas` dengan token acak; ketika dipakai kemudian dipindahkan/disalin ke path dokumen pengajuan, lalu sesi OCR dilupakan. Rujukan: `app/Services/Berkas/PengolahGambar.php:96-115`, `app/Services/Ocr/OcrService.php:25-36`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:346-382`.
4. `OcrClient` mengirim multipart `file` dan `document_type`, header `X-Service-Key`, request id, connect timeout dan total timeout. Rujukan: `app/Services/Ocr/OcrClient.php:42-88`.

## FastAPI: request sampai field

[TERVERIFIKASI] Route memverifikasi API key sebelum pemrosesan upload; custom multipart parser membatasi size saat streaming dan tidak menerima field/file ekstra. Gambar dibaca ke memory, didecode, lalu dicek dimensi. Rujukan: `../fast-api/src/ocr/upload.py:33-88`, `../fast-api/src/ocr/dependencies.py:16-46`.

Lifespan memuat registry sekali per worker dan menutupnya saat shutdown. Registry memastikan file YOLO KTP/SIM/KTM tersedia, memuat Paddle shared recognizer, lalu tiap engine. Rujukan: `../fast-api/src/main.py:29-45`, `../fast-api/src/engines/registry.py:19-43`.

[TERVERIFIKASI] Pipeline menjalankan YOLO untuk menemukan kartu/ROI field, mengirim ROI terpilih ke satu shared Paddle `TextRecognition`, dan mengadaptasi label hasil ke field kontrak. Tidak seluruh image/crop ditulis ke disk oleh pipeline yang ditinjau. Rujukan: `../fast-api/src/engines/yolo.py:112-169`, `../fast-api/src/engines/paddle.py:20-78`, `../fast-api/src/ocr/service.py:42-74`.

## Hasil dan penggunaannya

Response FastAPI berisi status, jenis dokumen, quality, fields, missing fields, dan durasi; Laravel memvalidasi bentuk JSON, membatasi nama field, lalu mapper menyesuaikan key untuk form. Untuk SIM, `nomor_dokumen` menjadi `nomor_sim`; untuk KTM menjadi `nim`; KTP memetakan NIK. Rujukan: `../fast-api/src/ocr/service.py:52-74`, `app/Services/Ocr/OcrClient.php:218-313`, `app/Services/Ocr/OcrResultMapper.php:19-55`, `app/Services/Ocr/OcrResultMapper.php:69-78`.

OCR adalah saran yang dapat diperiksa/diedit, bukan data terverifikasi. Laravel merespons `no-store` dan tidak langsung membuat Penduduk dari OCR. Rujukan: `app/Http/Controllers/Publik/OcrController.php:23-61`, `app/Http/Controllers/PendataanController.php:269-293`.

## Mode manual, kualitas, dan limiter

[TERVERIFIKASI] Jika layanan gagal non-file, `OcrService` menyimpan keadaan manual untuk alur form. Jika layanan menolak file, temp file dihapus lalu request dianggap error validasi; kegagalan throwable juga menghapus file dan sesi. Quality failed menghapus temp file dan mengembalikan status kualitas buruk. Rujukan: `app/Services/Ocr/OcrService.php:38-93`.

FastAPI menilai blur dan kecerahan pada versi grayscale yang diskalakan ke sisi panjang 1000. Rujukan: `../fast-api/src/ocr/quality.py:7-30`.

[TERVERIFIKASI] FastAPI membatasi satu inferensi model aktif per worker tanpa antrean; request tambahan sibuk mendapat `ServiceBusy`. Timeout response tidak membatalkan thread inferensi CPU, sehingga limiter menahan lock sampai thread selesai. Rujukan: `../fast-api/src/ocr/limiter.py:13-48`, `../fast-api/README.md:168-180`.

## Model, data sampel, dan keterbatasan

Path default bobot YOLO: `model/ktp/weights/best.pt`, `model/sim/best_sim_yolo26n.pt`, `model/ktm/best_ktm_yolo26n.pt`. PaddleOCR menggunakan `PP-OCRv6_medium_rec` yang dicache PaddleX, umumnya `~/.paddlex/official_models/`. Rujukan: `../fast-api/src/engines/config.py:26-32`, `../fast-api/src/engines/paddle.py:17-18`, `../fast-api/README.md:43-63`.

[TERVERIFIKASI] Hasil smoke test yang dicatat README FastAPI bukan uji akurasi: SIM sample hanya satu field terdeteksi; pengukuran memory/startup yang tertulis bergantung perangkat dan bukan peak inference. Evaluasi ground truth belum dilakukan. Rujukan: `../fast-api/README.md:219-244`.

## Timeout: keputusan vs konfigurasi

[TERVERIFIKASI] Konfigurasi Laravel menggunakan default 25 detik (`config/ocr.php:5-11`); `OcrClient` menghitung deadline total percobaan dari nilai tersebut (`app/Services/Ocr/OcrClient.php:57-113`). FastAPI juga default `OCR_MAX_SECONDS=25` (`../fast-api/src/ocr/config.py:11-20`) dan README menyatakan timeout 25 detik (`../fast-api/README.md:178-180`).

[ASUMSI - PERLU KONFIRMASI] Pemilik menyatakan menginginkan 30 detik. Nilai runtime `.env` tidak diperiksa; karena itu dokumentasi hanya dapat menyimpulkan bahwa **default source berbeda dari keputusan 30 detik**, bukan memastikan nilai deploy saat ini.

Selanjutnya: [Keamanan dan keterbatasan](11-keamanan-dan-keterbatasan.md).
