# 3. Struktur Project

Tujuan dokumen ini adalah menunjukkan titik masuk kode dan urutan file yang berguna saat belajar.

## Laravel

| Direktori/file | Peran yang terlihat di implementasi | Rujukan |
|---|---|---|
| `routes/web.php` | Memetakan URI, verb HTTP, nama route, middleware, dan controller | `routes/web.php:24-182` |
| `bootstrap/app.php` | Mendaftarkan route web/console, health `/up`, middleware alias, dan exception handling | `bootstrap/app.php:22-93` |
| `app/Http/Controllers` | Menangani request, memanggil service/model, memilih view/redirect/JSON | `app/Http/Controllers/Publik/OcrController.php:36-62` |
| `app/Http/Requests` | Memusatkan validasi request pada beberapa alur | `app/Http/Requests/Publik/EkstrakOcrRequest.php:11-36` |
| `app/Models` | Memetakan tabel dan relasi Eloquent | `app/Models/Penduduk.php:32-75` |
| `app/Services` | Menyusun aturan lintas-komponen, misalnya OCR, auth, audit | `app/Services/Ocr/OcrService.php:15-23` |
| `database/migrations` | Mendefinisikan skema dan constraint | `database/migrations/2026_11_27_100002_create_kartu_keluarga_table.php:11-20` |
| `resources/views` | Template Blade yang dirender controller | `app/Http/Controllers/Publik/PendataanOtomatisController.php:44-48` |
| `tests` | Tes unit/feature yang dipilih oleh PHPUnit | `phpunit.xml:7-14` |
| `config` | Default konfigurasi aplikasi dan disk | `config/ocr.php:5-20`, `config/filesystems.php:33-57` |

## FastAPI

[TERVERIFIKASI] FastAPI mengelompokkan route/validasi/orkestrasi API di `src/ocr/`, dan engine/model adapter per dokumen di `src/engines/`. Konfigurasi path weight ada pada `EngineSettings`. Rujukan: `../fast-api/README.md:7-41`, `../fast-api/src/engines/config.py:17-38`.

## Cara mengikuti satu request

Contoh OCR:

1. Route `POST /ocr/ekstrak` mengarah ke `OcrController@ekstrak` (`routes/web.php:26-28`).
2. Controller menerima `EkstrakOcrRequest`, memanggil `OcrService`, lalu mengembalikan resource JSON (`app/Http/Controllers/Publik/OcrController.php:36-62`).
3. `OcrService` memproses gambar, menyimpan token/file sementara, memanggil client, kemudian memetakan hasil (`app/Services/Ocr/OcrService.php:25-115`).
4. Client mengirim request ke FastAPI (`app/Services/Ocr/OcrClient.php:76-88`).
5. FastAPI decode image, memeriksa kualitas, menjalankan engine, dan menyusun response (`../fast-api/src/ocr/dependencies.py:37-56`, `../fast-api/src/ocr/service.py:22-74`).

## Detail dependency

[TERVERIFIKASI] Laravel dependency langsung tertulis di `composer.json`; frontend dependencies dan build script berada di `package.json`. FastAPI runtime pin ada pada `requirements/base.txt` dan `requirements/prod.txt`. Rujukan: `composer.json:11-30`, `package.json:5-27`, `../fast-api/requirements/base.txt:1-7`, `../fast-api/requirements/prod.txt:1-6`.

## Repository Docker lokal

[TERVERIFIKASI] Berkas Docker berada pada repository saudara `../rt-ocr-compose/`, bukan di root Laravel. Berkas pentingnya:

| Path | Fungsi sederhana |
|---|---|
| `../rt-ocr-compose/compose.yaml` | Menjalankan Laravel, FastAPI, MySQL, Redis, worker, scheduler, dan Nginx |
| `../rt-ocr-compose/compose.override.yaml` | Membuka Nginx lokal pada port `8081` |
| `../rt-ocr-compose/compose.debug.yaml` | Membuka port debug FastAPI, MySQL, dan Redis |
| `../rt-ocr-compose/docker/php/Dockerfile` | Membuat image PHP-FPM, membangun aset Vite, dan memasang ekstensi termasuk GD |
| `../rt-ocr-compose/docker/fastapi/Dockerfile` | Membuat image FastAPI CPU-only dan menyertakan dataset referensi OCR |
| `../rt-ocr-compose/docker/nginx/` | Menyajikan `public/` dan meneruskan PHP ke Laravel |
| `../rt-ocr-compose/scripts/init_ocr_service_key.py` | Membuat `OCR_SERVICE_KEY` lokal secara aman tanpa menampilkan nilainya |

Docker Compose membaca `.env` yang berada di samping `compose.yaml`. File itu berisi rahasia lokal dan tidak boleh dicommit; gunakan `.env.example` hanya sebagai daftar nama variabel.

Selanjutnya: [Database dan relasi](04-database-dan-relasi.md).
