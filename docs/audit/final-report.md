# Laporan Final Audit — Sistem Informasi Pendataan Warga Tingkat RT Berbasis OCR

## Ruang lingkup dan batasan

Audit dilakukan bertahap pada area peta proyek, fungsi/arsitektur, database, keamanan, OCR, frontend/testing, deployment, serta akademik. Audit bersifat read-only; kode, konfigurasi, database, dependency, dan deployment tidak diubah. `.env`, secret, bobot model, gambar identitas, database aktif, dan data pribadi asli tidak dibuka. PRD, TDD, dan `FASTAPI_OCR_GUIDE.md` tidak ditemukan di repository yang diperiksa sehingga beberapa kesesuaian normatif tetap terbuka.

## Ringkasan semua area

### 1. Peta proyek

Repository memisahkan Laravel (`pendataan-ocr`), FastAPI (`fast-api`), dan Compose/Dokploy (`rt-ocr-compose`). Role yang ditemukan adalah Warga, KetuaRT, dan Sekretaris. Kode menggunakan FastAPI `0.165.0`, berbeda dari konteks awal `0.138`; Laravel terkunci pada `13.44.1`. Dua dependency frontend, `concurrently` dan `@laravel/multiplex`, tidak ditemukan pemakaiannya.

### 2. Fungsi dan arsitektur

Alur utama pendataan, approval, KK, wilayah, layanan, notifikasi, laporan, dan ekspor tersedia. Pengajuan belum disetujui tetap berada pada `PengajuanPendataan`/`DataUsulan`, lalu `Penduduk` dibuat saat approval. Dua jalur pembuatan pengajuan memiliki kontrak field berbeda; route hapus Penduduk tersedia tetapi service selalu menolaknya. Kewenangan Sekretaris belum dapat dicocokkan dengan acuan formal.

### 3. Database

Skema memakai primary key, foreign key, index, unique/check constraint, soft delete, transaksi, dan lock pada alur penting. Risiko yang ditemukan adalah `down()` kosong pada banyak migration inti, pemindaian seluruh tabel untuk SIM/KTM, serta unique nullable yang tidak mencegah banyak nomor dokumen `NULL`. Tidak ada pemeriksaan database aktif atau data yatim aktual.

### 4. Keamanan

Kontrol autentikasi, role, session regeneration, CSRF, rate limit, disk privat, validasi signature gambar, masking NIK, dan header keamanan dasar tersedia. File OCR sementara dapat tertinggal tanpa TTL. Ekspor Penduduk rentan CSV injection. Batas akses Sekretaris belum terbukti sesuai akses terbatas; CSP belum diterapkan sebagai lapisan tambahan.

### 5. OCR

Integrasi Laravel–FastAPI telah memiliki mapping field, validasi gambar, service key, timeout, retry terbatas, dan limiter. Smoke test README mencatat KTP 18/18 field, KTM 5/5, tetapi SIM hanya 1 field. Model produksi berbeda dari notebook SIM/KTM, threshold belum dikalibrasi dengan ground truth, dan peak RAM/CPU belum diukur.

### 6. Frontend dan testing

Frontend memiliki Tailwind/Vite, layout responsif, validasi server, empty state, pagination, escaping, dan konfirmasi aksi. Error DataTable ditampilkan sebagai tabel kosong sehingga berbeda dari kondisi tidak ada data. Tidak ditemukan test JavaScript/browser; drawer mobile belum memiliki focus trap. Test database terpisah tercantum di `phpunit.xml`, tetapi test tidak dijalankan dalam audit.

### 7. Deployment

Compose menyediakan Laravel, Nginx, FastAPI, MySQL, Redis, worker, scheduler, volume, dan healthcheck dasar. Dokumentasi menyebut dua worker FastAPI, tetapi Dockerfile menjalankan satu. Default credential antar-service tidak konsisten. Tidak ditemukan restart policy, resource limit, atau prosedur backup/restore. TLS, Dokploy aktif, dan konfigurasi provider tidak tersedia untuk diverifikasi.

### 8. Akademik

Arsitektur dan alur domain dapat dibuktikan dari kode. Akurasi OCR, keberhasilan SIM, kesetaraan notebook dengan produksi, kapasitas deployment, backup/restore, dan kewenangan Sekretaris belum dapat diklaim. Klaim penelitian harus dibatasi pada hasil yang memiliki dataset, ground truth, prosedur, dan bukti pengujian yang dapat diulang.

## Temuan prioritas gabungan

1. **P0 — Backup/restore belum ada atau belum terbukti (`T6-3`, `T7-1`).** Named volume bukan prosedur pemulihan. Kegagalan host/volume dapat menghilangkan database dan dokumen identitas.
2. **P1 — Kewenangan Sekretaris belum terverifikasi (`T1-3`, `T3-3`, `T7-2`).** Kode memberi akses yang dapat mencakup validasi pengajuan, sedangkan aturan “akses terbatas” tidak memiliki acuan formal yang ditemukan.
3. **P1 — OCR SIM dan akurasi keseluruhan belum layak diklaim (`T4-1`, `T4-2`, `T4-3`, `T7-3`).** Smoke test SIM hanya menghasilkan satu field; tidak ada ground truth dan model notebook berbeda dari produksi.
4. **P1 — Kapasitas OCR/deployment belum terbukti (`T4-4`, `T6-1`, `T6-4`, `T7-4`).** Jumlah worker tidak konsisten, peak resource belum diukur, serta tidak ada restart policy/resource limit.
5. **P1 — Credential Compose tidak konsisten (`T6-2`, `T7-5`).** Web, worker, scheduler, dan MySQL dapat memakai fallback berbeda.
6. **P1 — File OCR sementara tidak memiliki TTL (`T3-1`, `T7-6`).** Foto identitas dapat tertinggal bila alur berhenti sebelum submit.
7. **P1 — Bukti akademik formal dan pengujian end-to-end tidak lengkap (`T7-8`).** PRD/TDD/guide tidak ditemukan di repository dan pengujian tidak dijalankan dalam audit.
8. **P2 — Kualitas implementasi dan UX (`T0-1`, `T1-1`, `T1-2`, `T2-1`, `T2-2`, `T2-3`, `T3-2`, `T5-1`, `T5-2`, `T5-3`, `T6-5`, `T6-6`, `T7-7`).** Meliputi dependency tak terpakai, logika pengajuan ganda, hapus yang selalu gagal, rollback kosong, query tidak efisien, CSV injection, state error DataTable, cakupan frontend, aksesibilitas drawer, healthcheck lemah, dan scheduler tanpa task.
9. **P3 — CSP belum diterapkan (`T3-4`).** Ini bukan bukti XSS aktif, tetapi merupakan lapisan pertahanan yang belum ada.

## Urutan perbaikan yang disarankan

### Urutan 1 — Pulihkan dan lindungi data

- Tetapkan backup terenkripsi untuk MySQL dan storage privat.
- Simpan salinan di lokasi berbeda, buat retensi dan kontrol akses.
- Lakukan restore drill terisolasi dengan data sintetis dan dokumentasikan hasilnya.
- Tetapkan TTL cleanup untuk file OCR sementara.

### Urutan 2 — Tetapkan kontrak akademik dan akses

- Simpan PRD/TDD/guide final atau referensi resminya di artefak audit.
- Sahkan matriks role, terutama Sekretaris.
- Samakan route, middleware, controller, dan test dengan matriks tersebut.
- Pastikan status `Penduduk` hanya lahir dari approval yang berwenang.

### Urutan 3 — Buktikan OCR dengan metode penelitian

- Pilih pipeline produksi sebagai sumber kebenaran.
- Siapkan dataset berizin, ground truth per field, dan set uji terpisah.
- Ukur akurasi/precision/recall, missing fields, false accept/reject, dan waktu per jenis dokumen.
- Jangan menyatakan SIM berhasil sebelum hasil minimalnya memenuhi kriteria yang disahkan.

### Urutan 4 — Buktikan kapasitas dan konfigurasi deployment

- Samakan jumlah worker di Dockerfile, Compose, dokumentasi, dan target penelitian.
- Ukur peak RAM/CPU, concurrency, timeout, dan efek retry.
- Tetapkan resource limit, restart policy, readiness check, dan credential wajib dari secret eksternal.
- Uji staging tanpa membuka secret atau data pribadi.

### Urutan 5 — Tutup ketidakkonsistenan fungsi dan bukti pengujian

- Satukan kontrak pembuatan pengajuan.
- Putuskan apakah Penduduk dihapus, diarsipkan, atau memang tidak boleh dihapus.
- Bedakan state kosong dan error DataTable.
- Tambahkan bukti test frontend/browser serta test integrasi yang dapat diulang.
- Setelah itu, tangani temuan P2/P3 seperti rollback migration, CSV injection, query SIM/KTM, focus trap, healthcheck, scheduler, dependency, dan CSP.

## Klaim yang dapat dipertahankan sekarang

- Sistem memiliki pemisahan pengajuan dan Penduduk.
- Sistem memiliki alur approval, KK, wilayah, layanan, notifikasi, laporan, dan integrasi OCR.
- OCR menghasilkan saran yang dapat dikoreksi dan memiliki validasi teknis tertentu.
- Dokumen identitas diarahkan ke penyimpanan privat dan akses route terbatas pada area yang diperiksa.

## Klaim yang belum dapat dipertahankan

- Akurasi OCR untuk semua dokumen, terutama SIM.
- OCR produksi setara dengan notebook penelitian.
- Sistem aman dan siap produksi tanpa bukti backup/restore.
- Deployment mampu menjalankan target dua worker secara stabil.
- Sekretaris memiliki kewenangan yang sesuai rancangan.
- TLS, firewall, Dokploy, alerting, dan log retention produksi sudah benar.

## Verdict

# NO GO

Alasan utama adalah temuan P0: tidak ditemukan prosedur atau bukti backup/restore database dan dokumen identitas. Selain itu, temuan P1 pada OCR, kewenangan Sekretaris, kapasitas deployment, credential Compose, dan TTL file sensitif membuat sistem belum dapat dinyatakan siap finalisasi akademik atau demo yang aman. Verdict dapat ditinjau ulang setelah backup/restore dibuktikan, matriks role disahkan, dan klaim OCR didukung evaluasi ground truth yang dapat diulang.
