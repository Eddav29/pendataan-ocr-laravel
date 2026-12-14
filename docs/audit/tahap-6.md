# Audit Tahap 6 — Deployment

## Ringkasan

Repository sudah menyediakan Dockerfile multi-stage untuk Laravel, image Nginx, image FastAPI, Compose dengan MySQL/Redis/worker/scheduler, volume persisten, serta healthcheck dasar. Ditemukan ketidaksesuaian kapasitas: dokumentasi FastAPI menyebut dua worker, tetapi Dockerfile produksi menjalankan satu worker dan Compose tidak mengubah command tersebut. Compose juga memiliki default credential database yang tidak konsisten antar-service, tidak menetapkan restart policy atau batas resource, dan tidak menyediakan prosedur backup/restore. TLS dan sebagian konfigurasi produksi bergantung pada Dokploy/Traefik di luar berkas contoh sehingga belum dapat dinyatakan aman atau tidak tanpa konfigurasi deployment sebenarnya.

## Temuan

### [T6-1] Deployment FastAPI hanya menjalankan satu worker
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `fast-api/README.md:87-92, 108-112`; `rt-ocr-compose/docker/fastapi/Dockerfile:8-9`; `rt-ocr-compose/compose.yaml:111-134`.
- Penyebab: README menjelaskan target dua worker Uvicorn, tetapi `CMD` Dockerfile hanya memakai `--workers 1`. Service `fastapi` pada Compose tidak memiliki `command` pengganti, sehingga command Dockerfile tetap digunakan.
- Contoh kejadian di aplikasi: satu inferensi OCR yang lama atau satu worker yang restart membuat layanan tidak memiliki worker cadangan. Request berikutnya harus menunggu worker yang sama atau menerima `service_busy`.
- Dampak: throughput dan ketersediaan lebih rendah dari rancangan yang didokumentasikan. Kegagalan satu proses dapat menghentikan seluruh endpoint OCR sampai container direstart.
- Rekomendasi dan alasannya: pilih konfigurasi resmi antara satu atau dua worker, lalu samakan Dockerfile, Compose, dokumentasi, dan pengukuran resource. Jika dua worker dipakai, ukur RAM karena setiap worker memuat model sendiri; jika satu worker sengaja dipilih, dokumentasikan konsekuensi availability-nya.
- Cara verifikasi: jalankan image di staging dengan `ps` atau endpoint/metadata proses untuk memastikan jumlah worker, lalu uji request bersamaan dan restart satu proses. Jangan menjalankan pada produksi tanpa rencana perubahan.

### [T6-2] Default credential database tidak konsisten antar-service
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `rt-ocr-compose/compose.yaml:11-33, 62-80, 135-143`.
- Penyebab: service `laravel-app` memiliki default password database non-kosong, sedangkan `laravel-worker`, `laravel-scheduler`, dan container MySQL mengambil default kosong. Nilai yang sama hanya konsisten bila operator selalu mengisi `DB_PASSWORD` dari luar Compose.
- Contoh kejadian di aplikasi: operator menjalankan Compose tanpa file environment lengkap. Laravel web memakai password default yang berbeda dari password user MySQL, sedangkan worker/scheduler dapat memakai nilai berbeda lagi.
- Dampak: aplikasi gagal tersambung database secara tidak seragam, atau operator terdorong memakai credential default yang dapat diketahui dari repository. Worker/scheduler dapat gagal memproses job walaupun web terlihat hidup.
- Rekomendasi dan alasannya: hapus fallback credential dari Compose dan jadikan variable wajib/validasi startup; gunakan satu sumber secret eksternal untuk semua service. Jangan memakai nilai credential bawaan pada staging/production.
- Cara verifikasi: render konfigurasi Compose tanpa secret asli menggunakan placeholder sintetis, cek nilai `DB_PASSWORD` efektif pada seluruh service, lalu uji koneksi pada environment disposable.

### [T6-3] Tidak ada prosedur backup dan restore database/dokumen
- Prioritas: P0
- Jenis: Terkonfirmasi
- Lokasi: `rt-ocr-compose/compose.yaml:135-167`, `rt-ocr-compose/compose.prod.example.yaml:1-12`, dan `rt-ocr-compose/scripts/`.
- Penyebab: MySQL dan storage Laravel hanya memakai named volume (`mysql_data` dan `laravel_storage`). Tidak ada service/job/script backup, retensi, verifikasi hasil backup, atau prosedur restore di repository. File Compose production hanya berisi contoh label Dokploy dan environment dasar.
- Contoh kejadian di aplikasi: volume MySQL rusak, host gagal, atau dokumen identitas terhapus. `docker compose up` dapat membuat container baru, tetapi tidak mengembalikan isi database maupun file identitas tanpa backup eksternal.
- Dampak: kehilangan data Penduduk, pengajuan, audit, dan dokumen identitas. Ini blocker operasional karena data tidak dapat dipulihkan berdasarkan artefak repository yang diperiksa.
- Rekomendasi dan alasannya: tetapkan backup terenkripsi untuk MySQL dan storage privat, retensi, lokasi berbeda dari host utama, kontrol akses, serta uji restore berkala dengan data sintetis/lingkungan terisolasi. Dokumen identitas harus diperlakukan sebagai data sensitif.
- Cara verifikasi: buat backup pada staging berisi data sintetis, hapus/isolasi volume salinan, restore ke instance baru, lalu verifikasi jumlah data, foreign key, file privat, permission, dan kemampuan aplikasi membaca data.

### [T6-4] Tidak ada restart policy dan batas resource layanan
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: seluruh service pada `rt-ocr-compose/compose.yaml:10-167`; konfigurasi resource FastAPI di `fast-api/README.md:235-237`.
- Penyebab: Compose tidak menetapkan `restart`, `mem_limit`, `cpus`, atau batas deploy/resource untuk Laravel, worker, scheduler, FastAPI, MySQL, dan Redis. README FastAPI sendiri mencatat RSS sekitar 775–844 MiB per worker setelah load dan belum mengukur peak inferensi.
- Contoh kejadian di aplikasi: FastAPI atau MySQL mati karena OOM/host restart dan tidak otomatis dinyalakan kembali. Inferensi OCR bersamaan dapat menghabiskan CPU/RAM tanpa batas service-level.
- Dampak: downtime, restart cascade, dan kemungkinan proses lain ikut terdampak. Tanpa batas resource, beban OCR dapat mengganggu database dan aplikasi web.
- Rekomendasi dan alasannya: tetapkan restart policy sesuai platform, resource request/limit yang didasarkan pada benchmark nyata, dan alarm ketika memory/CPU mendekati batas. Jangan memilih angka sebelum mengukur dua konfigurasi worker yang benar-benar dipakai.
- Cara verifikasi: jalankan load test sintetis di staging, ukur CPU/RAM per container saat startup, OCR, queue, dan database aktif, paksa penghentian container, lalu pastikan policy pemulihan berjalan sesuai target.

### [T6-5] Healthcheck Laravel hanya menguji konfigurasi PHP-FPM
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `rt-ocr-compose/compose.yaml:41-45`; healthcheck Nginx di `rt-ocr-compose/compose.yaml:56-60`; `rt-ocr-compose/docker/nginx/default.conf:13-23`.
- Penyebab: healthcheck `laravel-app` menjalankan `php-fpm -t`, yang memeriksa konfigurasi PHP-FPM tetapi tidak memastikan Laravel dapat boot, database dapat diakses, storage writable, atau route `/up` siap. Nginx baru bergantung pada status healthcheck tersebut.
- Contoh kejadian di aplikasi: PHP-FPM dinyatakan healthy walaupun konfigurasi aplikasi/database tidak siap, lalu Nginx meneruskan request ke aplikasi yang menghasilkan 500.
- Dampak: orchestrator dapat menganggap service siap padahal belum siap menerima traffic. Saat startup atau gangguan database, deteksi kegagalan terlambat dan diagnosis lebih sulit.
- Rekomendasi dan alasannya: pisahkan liveness dan readiness. Gunakan endpoint `/up` atau probe aplikasi yang tidak membocorkan data untuk readiness web, dan pastikan pemeriksaan dependensi sesuai kebijakan. Jangan membuat healthcheck melakukan operasi tulis atau migrate.
- Cara verifikasi: pada staging, matikan akses database atau gunakan konfigurasi aplikasi invalid, lalu lihat apakah healthcheck berubah gagal dan apakah Nginx berhenti menerima traffic sebelum request pengguna mengalami error.

### [T6-6] Scheduler dijalankan tetapi tidak ditemukan jadwal aplikasi
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `rt-ocr-compose/compose.yaml:89-110`, `pendataan-ocr/routes/console.php:1-8`, dan pencarian `schedule()`/`Schedule` pada `app`, `routes`, dan `bootstrap`.
- Penyebab: Compose menjalankan `php artisan schedule:work`, tetapi `routes/console.php` hanya mendaftarkan command `inspire` dan tidak berisi tugas terjadwal. Pencarian kode yang diperiksa tidak menemukan jadwal cleanup, backup, atau maintenance.
- Contoh kejadian di aplikasi: scheduler container tetap hidup dan mengonsumsi resource, tetapi tidak menghapus file OCR sementara, menjalankan backup, atau melakukan pekerjaan berkala lain yang dibutuhkan sistem.
- Dampak: memberi kesan ada otomasi operasional padahal tidak ada task yang dijalankan; file sementara/operasional tetap bergantung pada tindakan manual.
- Rekomendasi dan alasannya: bila scheduler belum diperlukan, jangan menganggapnya sebagai kontrol operasional. Bila diperlukan untuk TTL file sementara, backup, atau maintenance, daftarkan task eksplisit, log hasil tanpa data pribadi, dan uji idempotensi.
- Cara verifikasi: gunakan `php artisan schedule:list` pada staging dan cocokkan daftar task dengan runbook operasional. Perintah tersebut tidak dijalankan selama audit.

## Hal yang sudah diperiksa dan terlihat baik

- Multi-stage build memisahkan asset frontend, dependency Composer, runtime PHP-FPM, Nginx, dan FastAPI (`rt-ocr-compose/docker/*/Dockerfile`).
- Volume model FastAPI dipasang read-only dan cache model dipisahkan (`compose.yaml:125-127`).
- Dokumen identitas Laravel disimpan pada volume storage privat; Nginx menolak `/storage/` (`docker/nginx/default.conf:8-11`).
- MySQL/Redis/FastAPI tidak dipublikasikan oleh `compose.yaml`; port host hanya ditambahkan oleh `compose.override.yaml` pada loopback untuk debugging.
- Healthcheck dasar tersedia untuk MySQL, Redis, FastAPI, dan Nginx, walaupun readiness Laravel pada T6-5 terlalu lemah.
- Worker memiliki `--tries=1`, timeout, batas jumlah job, dan batas waktu proses (`compose.yaml:62-65`).

## Daftar yang diperiksa

- Dockerfile Laravel/PHP, FastAPI, dan Nginx.
- Compose utama, override/debug, serta contoh Compose Dokploy/production.
- Nginx routing, PHP-FPM timeout, akses `/storage/`, dan file tersembunyi.
- Service Laravel web, queue worker, scheduler, FastAPI, MySQL, dan Redis.
- Volume database, storage, model, cache, port host, dependency startup, healthcheck, dan command container.
- Konfigurasi queue database/Redis, cache, scheduler command, dan script deployment yang tersedia.
- Resource OCR yang tercatat pada README serta kesesuaian worker produksi.
- Backup/restore, cleanup, restart policy, resource limit, dan log/observability yang tampak pada repository.

## Daftar yang tidak bisa diperiksa

- Secret `.env`, credential aktif, database, volume produksi, dan data pribadi tidak dibuka.
- Konfigurasi Dokploy/Traefik yang benar-benar aktif, DNS, TLS certificate, firewall, proxy timeout, log retention, dan alerting produksi tidak tersedia di repository; karena itu status TLS produksi belum dapat diverifikasi.
- Backup eksternal, snapshot provider, restore drill, dan permission host tidak dapat diperiksa dari Compose saja.
- Docker image tidak dibangun dan container tidak dijalankan. Healthcheck, resource usage, startup duration, serta restart behavior belum diuji secara langsung.
- Tidak dijalankan `docker compose config`, `docker compose up`, migrate, seed, scheduler, queue worker, atau backup command.
