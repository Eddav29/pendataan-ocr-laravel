# Audit Tahap 4 — OCR

## Ringkasan

Integrasi Laravel–FastAPI sudah memiliki kontrak yang cukup jelas, service key dengan perbandingan constant-time, validasi gambar berdasarkan isi, batas ukuran/piksel, timeout, retry terbatas, dan limiter satu inferensi per worker. Mapping Laravel dan FastAPI sama-sama membuang field di luar kontrak serta menandai field yang tidak terbaca sebagai `missing_fields`, bukan mengarang nilai. Ditemukan risiko utama pada kelayakan model: dokumentasi smoke test menyatakan sampel SIM hanya menghasilkan satu field, sementara belum ada evaluasi akurasi dengan ground truth. Implementasi juga memakai satu recognizer PP-OCRv6 bersama, sedangkan notebook SIM/KTM memakai konfigurasi PaddleOCR berbeda, sehingga hasil penelitian dan hasil layanan produksi belum terbukti setara. Konsumsi RAM per worker cukup besar dan peak saat inferensi belum diukur.

## Temuan

### [T4-1] Pipeline SIM belum terbukti menghasilkan field kontrak secara memadai
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `fast-api/README.md:219-244`, khususnya tabel hasil smoke lokal dan catatan keterbatasan; kontrak SIM di `fast-api/README.md:126-130`.
- Penyebab: pada hasil smoke yang terdokumentasi, sampel SIM hanya menghasilkan `1 field` karena YOLO hanya menemukan alamat dan kartu. README juga menyebut detektor kartu memotong sebagian kartu dan sebagian besar field hilang. Tidak ada ground truth teranotasi yang dibandingkan.
- Contoh kejadian di aplikasi: pemohon mengunggah SIM yang masih dapat didekode dan mendapat HTTP 200 `ok`, tetapi sebagian besar isian SIM kosong dan harus diketik manual. Status `ok` hanya menunjukkan pipeline selesai, bukan bahwa data identitas lengkap atau benar.
- Dampak: fitur OCR SIM dapat memberi nilai manfaat yang rendah dan klaim “ekstraksi SIM” belum dapat dibuktikan untuk demo/penelitian. Jika pengguna mengira `ok` berarti hasil lengkap, risiko kesalahan pengisian meningkat.
- Rekomendasi dan alasannya: kumpulkan sampel SIM sintetis/berizin dengan variasi pencahayaan dan sudut, buat ground truth per field, ukur precision/recall atau akurasi normalisasi per field, serta tetapkan kriteria minimal. Bila deteksi kartu gagal, kembalikan status kualitas/kelengkapan yang dapat dipahami dan pertahankan edit manual.
- Cara verifikasi: jalankan suite smoke/API dengan sampel SIM berizin, catat `missing_fields` dan nilai hasil tanpa memasukkan isi identitas ke log, lalu bandingkan dengan ground truth terpisah. Jangan menyimpulkan akurasi dari HTTP 200 saja.

### [T4-2] Model produksi berbeda dari model pada notebook SIM dan KTM
- Prioritas: P1
- Jenis: Terkonfirmasi
- Lokasi: `fast-api/README.md:49-60`; implementasi recognizer bersama di `fast-api/src/engines/paddle.py:17-18, 58-65`.
- Penyebab: layanan produksi memakai `TextRecognition(model_name="PP-OCRv6_medium_rec")` yang dibagi oleh semua engine. README menyatakan notebook SIM menggunakan PaddleOCR penuh PP-OCRv5 dan notebook KTM menggunakan PP-OCRv4 bahasa Inggris, sehingga hasil dapat berbeda.
- Contoh kejadian di aplikasi: hasil yang terlihat baik pada notebook SIM/KTM tidak otomatis dapat direproduksi melalui endpoint FastAPI karena deteksi teks, bahasa, preprocessing, dan recognizer yang digunakan berbeda.
- Dampak: angka atau contoh hasil penelitian dari notebook dapat tidak mewakili layanan yang dipanggil Laravel. Tuning confidence, mapping field, dan kualitas yang berhasil pada satu pipeline bisa gagal pada pipeline produksi.
- Rekomendasi dan alasannya: pilih satu pipeline sebagai sumber kebenaran, dokumentasikan alasan perubahan model, lalu evaluasi model produksi pada dataset dan ground truth yang sama. Jika perbedaan memang disengaja, pisahkan metrik per pipeline dan jangan menyamakan klaimnya.
- Cara verifikasi: untuk setiap jenis dokumen, jalankan notebook dan endpoint produksi pada sampel yang sama, bandingkan field, confidence, `missing_fields`, waktu, dan kesalahan normalisasi.

### [T4-3] Akurasi OCR dan ambang kualitas belum dikalibrasi pada data lapangan
- Prioritas: P1
- Jenis: Risiko
- Lokasi: `fast-api/README.md:154-166` dan `fast-api/README.md:235-244`; ambang di `fast-api/src/ocr/config.py:18-20`.
- Penyebab: ambang blur, gelap, dan terang masih disebut sebagai nilai awal dan belum dikalibrasi pada foto lapangan. README menyatakan tidak ada ground truth teranotasi serta KTM uji berada tipis di atas ambang blur/rerata terang.
- Contoh kejadian di aplikasi: foto yang sebenarnya dapat dibaca dapat ditolak sebagai `quality_failed`, atau foto yang lolos kualitas dapat menghasilkan field yang salah/kurang. Keduanya tetap memerlukan pemeriksaan manual, tetapi sistem belum memiliki bukti kuantitatif kapan harus menolak atau menerima.
- Dampak: false reject membuat pengguna mengulang unggahan; false accept membuat saran OCR terlihat meyakinkan padahal salah. Ini mempengaruhi kesimpulan penelitian dan pengalaman demo.
- Rekomendasi dan alasannya: kalibrasikan threshold dengan dataset berizin yang mencakup kondisi nyata, ukur false positive/false negative per jenis dokumen, dan tampilkan `missing_fields`/confidence sebagai saran, bukan bukti keaslian.
- Cara verifikasi: siapkan dataset uji terpisah dari data pelatihan, berikan label kualitas dan ground truth field, lalu ukur hasil sebelum memilih nilai threshold produksi.

### [T4-4] Kapasitas worker dan peak RAM belum dibuktikan untuk dua worker
- Prioritas: P1
- Jenis: Risiko
- Lokasi: `fast-api/README.md:87-92, 235-237`; lifecycle model di `fast-api/src/main.py:29-45`; engine shared di `fast-api/src/engines/registry.py:19-43`; limiter di `fast-api/src/ocr/limiter.py:13-46`.
- Penyebab: setiap worker memuat tiga model YOLO dan satu recognizer PaddleOCR pada startup. README mencatat RSS setelah load sekitar 775–844 MiB per worker, tetapi menyatakan angka itu bukan peak inferensi dan bukan pengukuran dua worker. Dengan dua worker, model dimuat dua kali. Request timeout tidak menghentikan thread CPU yang sedang berjalan; limiter mempertahankan worker busy sampai thread selesai.
- Contoh kejadian di aplikasi: dua request berjalan pada dua worker dan masing-masing memuat model sendiri. Jika inferensi lambat lalu respons timeout, thread tetap memakai CPU/RAM sampai selesai sehingga request berikutnya mendapat 503 `service_busy` pada worker tersebut.
- Dampak: deployment dengan batas memori/CPU yang terlalu rendah dapat restart, OOM, atau memiliki throughput rendah. Timeout HTTP tidak sama dengan penghentian komputasi model.
- Rekomendasi dan alasannya: ukur peak RSS/CPU saat startup, inferensi KTP/SIM/KTM, dua worker, dan timeout; tetapkan resource minimum serta uji beban ringan sebelum demo. Pertahankan perilaku tidak memaksa penghentian thread karena menghentikan model native secara paksa dapat merusak proses.
- Cara verifikasi: jalankan layanan pada lingkungan staging dengan bobot yang sah, ukur per-worker RSS dan CPU selama startup/inferensi bersamaan, uji timeout, lalu pastikan thread selesai sebelum worker menerima inferensi berikutnya. Detail limit container/Dokploy diperiksa pada tahap 6.

### [T4-5] Retry Laravel dapat menambah request saat layanan OCR lambat
- Prioritas: P2
- Jenis: Risiko
- Lokasi: `pendataan-ocr/app/Services/Ocr/OcrClient.php:57-112`; timeout server `fast-api/src/ocr/config.py:16-17`; timeout/limiter server `fast-api/src/ocr/limiter.py:25-43`.
- Penyebab: Laravel memiliki `OCR_RETRIES` dan dapat mencoba ulang saat koneksi gagal atau respons 5xx, dengan batas waktu total sekitar 25 detik. FastAPI juga mengizinkan thread inferensi tetap berjalan setelah respons 504 dan hanya melepas lock setelah task selesai.
- Contoh kejadian di aplikasi: Laravel tidak menerima respons sebelum batas waktunya karena jaringan lambat, lalu melakukan percobaan berikutnya ketika inferensi pertama di FastAPI masih berjalan. Percobaan kedua dapat memperoleh 503 sampai worker bebas.
- Dampak: beban request bertambah saat layanan sedang penuh dan pengguna menerima kegagalan yang tidak langsung menjelaskan bahwa inferensi sebelumnya masih berjalan. Ini terutama mempengaruhi throughput, bukan integritas hasil.
- Rekomendasi dan alasannya: bedakan retry koneksi sebelum request diterima dari retry setelah server mungkin sudah memulai inferensi; gunakan request ID dan idempotency/correlation policy yang konsisten, serta selaraskan deadline Laravel dengan timeout FastAPI dan overhead jaringan.
- Cara verifikasi: pada staging gunakan fake OCR service yang sengaja menunda respons, catat `X-Request-Id`, jumlah request, status 503/504, dan waktu lock, lalu pastikan retry tidak menggandakan inferensi yang masih berjalan.

## Daftar yang diperiksa

- Route OCR Laravel dan throttle `ocr`.
- Validasi upload Laravel dan FastAPI, termasuk ukuran multipart, MIME/signature, dimensi, piksel, dan decoding gambar.
- Header `X-Service-Key`, perbandingan constant-time, `X-Request-Id`, dan pembatasan dokumentasi OpenAPI pada production.
- Kontrak request/response KTP, SIM, KTM; `fields`, `missing_fields`, confidence, status kualitas, dan field yang diizinkan.
- Mapping hasil OCR Laravel di `OcrResultMapper` untuk KTP, SIM, KTM, tanggal, NIK, gender, status perkawinan, alamat, SIM, dan KTM.
- Retry, connect timeout, total timeout, status error, `Retry-After`, dan perilaku saat thread inferensi melewati timeout.
- Limiter satu inferensi per worker, lifecycle startup/shutdown, warm-up sintetis, dan pemuatan model per worker.
- YOLO deteksi kartu/ROI, PaddleOCR recognition, adapter label, preprocessing, normalizer, dan model weights path.
- Penyimpanan sementara gambar OCR Laravel dan pembersihannya; temuan masa simpan tanpa TTL sudah dicatat di `tahap-3.md` sebagai `T3-1`.
- Log OCR: hanya request ID, jenis, status, field count, processing time, dan kode error yang terlihat; nilai OCR tidak dicatat.
- Test FastAPI yang tersedia secara baca saja: fake engine/API, limiter, normalizer, quality, adapter, preprocessing, dan private smoke test.

## Daftar yang tidak bisa diperiksa

- Bobot model asli dan foto identitas tidak dibuka/dijalankan. Bobot tidak berada dalam Git dan data uji privat dilarang digunakan untuk audit ini.
- Tidak dilakukan smoke test, benchmark, load test, atau pengukuran RAM/CPU karena task audit ini read-only dan menjalankan model berat tidak diperlukan.
- Akurasi aktual pada foto lapangan, ground truth, dan tingkat keberhasilan per field belum dapat dibuktikan dari kode; laporan memakai bukti keterbatasan yang tertulis di README.
- Komunikasi jaringan produksi, TLS, proxy, batas container, dan resource Dokploy akan diperiksa pada tahap 6.
- Kesesuaian perubahan kontrak dengan PRD/TDD final belum diverifikasi pada tahap ini; README menyatakan kontrak berbeda dari TDD §6.3 dan menyarankan amandemen dokumen.
- Tidak membuka `.env`, service key, bobot model, gambar identitas, atau data pribadi asli.
