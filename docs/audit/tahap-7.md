# Audit Tahap 7 — Akademik dan Kesimpulan

## Ringkasan

Kode membuktikan adanya alur pendataan warga, pengajuan, validasi, pembentukan `Penduduk` setelah approval, pengelolaan KK/wilayah, OCR sebagai saran yang dapat dikoreksi, serta pembatasan akses dokumen melalui route dan disk privat. Namun, kesesuaian dengan PRD/TDD tidak dapat diverifikasi karena dokumen tersebut tidak ditemukan di repository yang diperiksa. Klaim akurasi OCR, khususnya untuk SIM, belum didukung ground truth dan smoke test yang tersedia hanya menunjukkan satu field untuk sampel SIM. Prosedur backup/restore belum ditemukan, dan terdapat ketidaksesuaian konfigurasi worker, credential Compose, serta kewenangan Sekretaris yang harus diselesaikan sebelum finalisasi. Verdict tahap ini: **NO GO** berdasarkan blocker operasional P0 dan beberapa risiko P1.

## Temuan

### [T7-1] Data penelitian belum memiliki bukti pemulihan backup/restore
- Prioritas: P0
- Jenis: Terkonfirmasi
- Lokasi: `rt-ocr-compose/compose.yaml:135-167`, `rt-ocr-compose/compose.prod.example.yaml:1-12`, dan `rt-ocr-compose/scripts/`; temuan terkait `T6-3`.
- Penyebab: repository hanya menunjukkan named volume untuk MySQL dan storage Laravel. Tidak ditemukan prosedur backup, retensi, lokasi cadangan, verifikasi backup, atau latihan restore untuk database dan dokumen identitas.
- Contoh kejadian di aplikasi: host atau volume rusak sehingga data Penduduk, pengajuan, audit, dan dokumen identitas hilang; menjalankan ulang Compose tidak mengembalikan isinya.
- Dampak: data penelitian dan data warga tidak memiliki bukti dapat dipulihkan. Ini menghalangi klaim kesiapan operasional/demo yang aman.
- Rekomendasi dan alasannya: tetapkan backup terenkripsi untuk database dan storage privat, simpan pada lokasi berbeda, batasi akses, tetapkan retensi, dan lakukan uji restore berkala dengan data sintetis. Backup harus mencakup dokumen, bukan hanya volume database.
- Cara verifikasi: buat backup staging berisi data sintetis, restore ke instance terisolasi, lalu periksa relasi, jumlah data, file privat, permission, dan fungsi aplikasi.

### [T7-2] Kontrak kewenangan Sekretaris belum dapat dipertanggungjawabkan secara akademik
- Prioritas: P1
- Jenis: Belum Diverifikasi
- Lokasi: `app/Http/Middleware/Peran.php:46-47`; `routes/web.php:97-115, 120-167, 249-256`; `app/Http/Controllers/PendataanController.php:282, 394-455`. Temuan gabungan `T1-3` dan `T3-3`.
- Penyebab: PRD/TDD atau matriks role final tidak ditemukan di repository. Secara kode, Sekretaris dapat mewarisi akses tertentu yang diminta untuk Warga dan controller mengizinkan aksi approve, revisi, dan tolak pengajuan.
- Contoh kejadian di aplikasi: akun Sekretaris dapat mengubah status pengajuan yang kemudian membuat data Penduduk, padahal konteks audit menyebut aksesnya mungkin terbatas.
- Dampak: pemisahan tugas dan klaim “validasi oleh Ketua RT” belum dapat dibuktikan. Bila aturan sebenarnya membatasi Sekretaris, ini menjadi eskalasi hak akses.
- Rekomendasi dan alasannya: tetapkan matriks akses yang disahkan pada acuan akademik, lalu samakan route, middleware, controller, dan test role. Jangan mengandalkan tombol yang disembunyikan di antarmuka.
- Cara verifikasi: cocokkan dengan PRD/TDD final dan jalankan uji request sintetis untuk Warga, Ketua RT, dan Sekretaris pada setiap endpoint sensitif.

### [T7-3] Klaim keberhasilan OCR belum didukung bukti akurasi yang memadai
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `fast-api/README.md:49-60, 126-130, 219-244`; `fast-api/src/engines/paddle.py:17-18, 58-65`; `fast-api/src/ocr/config.py:18-20`. Temuan gabungan `T4-1`, `T4-2`, dan `T4-3`.
- Penyebab: smoke test mendokumentasikan KTP 18/18 field, KTM 5/5 field, tetapi SIM hanya 1 field. Tidak ada ground truth teranotasi. Model produksi juga berbeda dari konfigurasi notebook SIM/KTM, dan threshold kualitas belum dikalibrasi pada data lapangan.
- Contoh kejadian di aplikasi: endpoint mengembalikan status `ok`, tetapi sebagian besar field SIM kosong atau salah dan harus diisi manual. Hasil notebook yang baik belum membuktikan hasil endpoint produksi yang dipanggil Laravel.
- Dampak: penelitian belum dapat mengklaim akurasi, keberhasilan ekstraksi semua jenis dokumen, atau kesetaraan hasil notebook dan layanan produksi.
- Rekomendasi dan alasannya: gunakan satu pipeline sebagai sumber kebenaran, siapkan dataset berizin dan ground truth per field, ukur akurasi/precision/recall serta `missing_fields`, lalu tetapkan kriteria minimal. Tetap jelaskan OCR sebagai saran yang wajib dikoreksi, bukan bukti keaslian.
- Cara verifikasi: uji pipeline produksi dan notebook pada sampel yang sama, bandingkan field, confidence, missing fields, waktu, dan kesalahan normalisasi tanpa mencatat isi identitas.

### [T7-4] Kesiapan kapasitas dan deployment OCR belum terbukti
- Prioritas: P1
- Jenis: Terkonfirmasi dan Risiko
- Lokasi: `fast-api/README.md:87-92, 235-237`; `fast-api/src/main.py:29-45`; `rt-ocr-compose/docker/fastapi/Dockerfile:8-9`; `rt-ocr-compose/compose.yaml:111-134, 10-167`. Temuan terkait `T4-4`, `T6-1`, dan `T6-4`.
- Penyebab: dokumentasi menyebut dua worker, Dockerfile menjalankan satu worker. RSS setelah load tercatat sekitar 775–844 MiB per worker dan peak inferensi belum diukur. Compose tidak menetapkan restart policy atau batas CPU/memori.
- Contoh kejadian di aplikasi: inferensi lambat atau proses mati membuat endpoint OCR tidak tersedia; tanpa limit, beban model dapat mengganggu web, worker, database, atau Redis.
- Dampak: throughput, availability, dan kelayakan demo belum dapat dijamin. Angka kapasitas penelitian tidak dapat diturunkan hanya dari konfigurasi.
- Rekomendasi dan alasannya: pilih jumlah worker yang benar-benar digunakan, ukur peak RAM/CPU dan concurrency, lalu tetapkan resource limit serta restart policy berdasarkan hasil ukur. Samakan Dockerfile, Compose, dokumentasi, dan klaim penelitian.
- Cara verifikasi: jalankan staging dengan bobot sah, ukur startup/inferensi bersamaan, uji timeout dan restart, kemudian bandingkan kapasitas dengan target demo.

### [T7-5] Credential default Compose tidak konsisten dan mengganggu reproduktibilitas demo
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `rt-ocr-compose/compose.yaml:11-33, 62-80, 135-143`; temuan `T6-2`.
- Penyebab: fallback password database berbeda antara `laravel-app`, worker, scheduler, dan MySQL. Konfigurasi hanya konsisten bila operator mengisi environment eksternal dengan benar.
- Contoh kejadian di aplikasi: web terlihat hidup tetapi worker/scheduler gagal konek database, atau Compose baru memakai credential fallback yang tidak sama.
- Dampak: demo/deployment dapat gagal secara tidak seragam dan operator berisiko memakai credential bawaan yang diketahui dari repository.
- Rekomendasi dan alasannya: gunakan satu sumber secret eksternal, jadikan variable wajib, dan tolak startup bila konfigurasi tidak lengkap. Jangan memakai credential default pada staging/produksi.
- Cara verifikasi: render konfigurasi dengan placeholder sintetis, periksa nilai efektif semua service, lalu uji koneksi pada environment disposable.

### [T7-6] Masa simpan foto OCR sementara tidak mendukung klaim minimisasi data
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `app/Services/Berkas/PengolahGambar.php:96-114`; `app/Services/Ocr/OcrService.php:25-104`; `routes/console.php:6-8`. Temuan gabungan `T3-1` dan referensi `T4`.
- Penyebab: file normalisasi disimpan di `storage/app/private/identitas/tmp/`, tetapi tidak ditemukan cleanup TTL ketika pengguna meninggalkan wizard. Penghapusan hanya terjadi pada jalur tertentu seperti submit atau OCR berikutnya.
- Contoh kejadian di aplikasi: pengguna mengunggah dokumen lalu menutup browser sebelum submit; foto tetap berada di disk privat.
- Dampak: dokumen sensitif dapat tersimpan lebih lama dari kebutuhan dan storage dapat bertambah tanpa batas yang dibuktikan.
- Rekomendasi dan alasannya: tetapkan TTL dan cleanup terjadwal/idempotent, sambil mempertahankan cleanup pada submit/error.
- Cara verifikasi: gunakan gambar sintetis, hentikan alur sebelum submit, majukan waktu melewati TTL, lalu pastikan file terhapus.

### [T7-7] Beberapa fitur implementasi belum layak dijadikan bukti keberhasilan sistem
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `app/Http/Controllers/PendataanController.php:55-223`; `app/Http/Controllers/Publik/PendataanOtomatisController.php:142-446`; `app/Services/Penduduk/PendudukManagementService.php:51-54`; `resources/js/datatables.js:243-263`; temuan `T1-1`, `T1-2`, dan `T5-1`.
- Penyebab: dua entry point membuat pengajuan dengan field berbeda; route hapus Penduduk selalu ditolak oleh service; dan kegagalan DataTable dikembalikan sebagai tabel kosong.
- Contoh kejadian di aplikasi: pemohon mendapat kelengkapan data berbeda berdasarkan jalur; Ketua RT menekan hapus tetapi selalu gagal; atau gangguan server terlihat seperti tidak ada data.
- Dampak: demo dapat menampilkan perilaku yang membingungkan dan hasil pengujian fungsi utama tidak konsisten.
- Rekomendasi dan alasannya: satukan kontrak pembuatan pengajuan, putuskan kontrak hapus/arsip, dan bedakan state kosong dari state error. Ini diperlukan agar bukti demo merepresentasikan perilaku yang dimaksud.
- Cara verifikasi: buat request sintetis melalui kedua jalur, uji DELETE sesuai aturan bisnis, dan simulasi HTTP 500/503 pada DataTable.

### [T7-8] Dokumen akademik pembanding dan bukti pengujian tidak tersedia di repository
- Prioritas: P1
- Jenis: Belum Diverifikasi
- Lokasi: hasil pencarian path repository untuk PRD, TDD, `FASTAPI_OCR_GUIDE.md`, dan dokumen laporan tahap sebelumnya; README OCR yang tersedia di `fast-api/README.md:154-166, 235-244`.
- Penyebab: acuan formal tidak ditemukan di repository yang diperiksa. Test Laravel/FastAPI, build, static analysis, browser test, smoke test ulang, dan load test tidak dijalankan selama audit karena batasan read-only serta larangan menjalankan operasi tertentu.
- Contoh kejadian di aplikasi: klaim “sesuai TDD §6.3”, akurasi tertentu, atau kapasitas worker tidak dapat dicocokkan dengan sumber normatif dan hasil eksekusi yang dapat diaudit.
- Dampak: kesimpulan akademik hanya dapat menyatakan apa yang terlihat dari kode dan dokumentasi README, bukan keberhasilan terukur end-to-end.
- Rekomendasi dan alasannya: simpan PRD/TDD/guide versi final di artefak proyek, buat matriks fitur terhadap implementasi, dan lampirkan bukti pengujian sintetis yang dapat diulang tanpa data pribadi.
- Cara verifikasi: lakukan pemeriksaan silang dokumen-versi-kode dan jalankan test/build/static analysis pada environment terpisah sesuai prosedur proyek.

## Fitur yang dapat dan belum dapat diklaim

### Dapat diklaim berdasarkan kode yang diperiksa

- Pengajuan yang belum disetujui tetap berada pada `PengajuanPendataan`/`DataUsulan`; `Penduduk` dibuat saat approval di `PendataanController.php:301-340`.
- Role yang ada adalah `Warga`, `KetuaRT`, dan `Sekretaris` pada `app/Enums/RoleUser.php:7-18`.
- Alur KK, kepala keluarga, wilayah, layanan, notifikasi, laporan, pencarian, filter, dan ekspor tersedia pada route/controller yang diperiksa.
- OCR terintegrasi Laravel–FastAPI, memiliki mapping field, validasi gambar/signature, service key, timeout, retry terbatas, dan limiter; hasil OCR diposisikan sebagai saran yang masih dapat dikoreksi.
- Dokumen identitas menggunakan disk privat dan route unduh melakukan pemeriksaan akses pada area yang diperiksa.

### Belum dapat diklaim

- Akurasi OCR umum, terutama SIM, atau keberhasilan semua field.
- Kesetaraan model notebook dengan model layanan produksi.
- Kepatuhan kewenangan Sekretaris terhadap rancangan akademik.
- Kapasitas dua worker, peak RAM/CPU, dan availability deployment.
- Kemampuan backup/restore memulihkan database dan dokumen.
- Kesiapan produksi berdasarkan TLS, Dokploy, alerting, log retention, dan konfigurasi provider yang tidak ada di repository.

## Daftar yang diperiksa

- Seluruh laporan audit tahap 0–6 dan temuan silang yang dirujuk di dalamnya.
- Peta fitur: login/profil, pendataan, approval, Penduduk, KK/kepala keluarga, wilayah, pengguna, dokumen, OCR, notifikasi, laporan/ekspor, pencarian/filter, arsip/hapus.
- Peta arsitektur Laravel, FastAPI, migration, test, frontend, Docker Compose, Dockerfile, Nginx, worker, scheduler, volume, healthcheck, dan konfigurasi produksi contoh.
- Bukti smoke test OCR dan perbedaan pipeline notebook versus produksi yang tertulis di README.
- Status pengajuan dan titik pembuatan `Penduduk` setelah approval.
- Temuan keamanan, database, deployment, frontend, dan testing dari tahap sebelumnya.

## Daftar yang tidak bisa diperiksa

- PRD, TDD, dan `FASTAPI_OCR_GUIDE.md` tidak ditemukan di repository yang diperiksa; mungkin berada di luar repository, sehingga kesesuaian normatif belum dapat diverifikasi.
- `.env`, secret, credential aktif, database, volume produksi, backup eksternal, Dokploy/Traefik aktif, TLS, firewall, alerting, dan log production tidak dibuka.
- Bobot model dan gambar identitas asli tidak dibuka atau dijalankan.
- Test, build, formatter, static analysis, browser test, load test, migration, seed, dan deployment tidak dijalankan sesuai batasan audit.
- Akurasi lapangan, ground truth, data yatim/ganda aktual, peak resource, dan perilaku restore belum diukur.

## Kesimpulan tahap 7

Secara struktural, proyek sudah merealisasikan sebagian besar alur yang dijanjikan dan memisahkan pengajuan dari data Penduduk. Namun, bukti akademik untuk OCR dan kesiapan operasional belum cukup, sementara backup/restore merupakan blocker kehilangan data. Karena itu tahap ini berstatus **NO GO** sampai P0 diselesaikan dan temuan P1 diverifikasi atau diperbaiki.
