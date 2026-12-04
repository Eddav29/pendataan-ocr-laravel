# Rencana Implementasi Modul Manajemen Administratif (Revisi 2)

## 1. Status dan Batasan

- Status: **PLAN ONLY**. Belum ada implementasi fitur.
- Repository: Laravel `pendataan-ocr`. Baseline commit terakhir: `4e873c6` dan `a8c7afb`.
- Dokumen ini di-commit lebih dulu sebagai `docs: add admin management implementation plan`, lalu menjadi baseline.
- Tidak ada deployment atau perubahan database production pada tahap ini.
- Setiap fitur dikerjakan di **branch tersendiri** (`feat/<nama-fitur>`), dites, direview, lalu di-merge. Satu fitur = satu commit atau PR kecil.
- Keputusan berstatus **OPEN** atau **PROPOSED** tidak boleh dipilih diam-diam saat coding.

## 2. Keputusan Final

| ID | Area | Keputusan |
|---|---|---|
| D-01 | Wilayah | Tanpa status archive/aktif-nonaktif. Gunakan soft delete. Tolak bila masih dipakai (lihat definisi "dipakai" di Fitur 2). |
| D-02 | Nomor KK | Nomor KK dari record soft-deleted tetap dianggap pernah dipakai dan tidak boleh dipakai ulang. |
| D-03 | KK kosong | Boleh di-soft-delete. Alasan, aktor, dan waktu wajib tercatat. |
| D-04 | KK beranggota | Tidak boleh di-soft-delete sampai semua anggota dipindahkan atau masalah keanggotaan selesai. |
| D-05 | Reaktivasi KK | Tidak ada restore/reactivate KK. |
| D-06 | Penduduk meninggal | Tidak dikerjakan di scope ini. Dibahas sebagai fitur "Mutasi Penduduk" (Fitur 5). |
| D-07 | Status akun | Mengikuti alur approval `PengajuanPendataan`. Tidak ada approval akun terpisah dan tidak ada aktivasi/deaktivasi manual. |
| D-08 | Akun-Penduduk | Satu Penduduk maksimal satu akun. Tidak ada unlink manual. Pengaitan hanya lewat alur approval. |
| D-09 | Ekspor audit | Diperlukan. CSV memakai filter dan masking yang sama dengan halaman audit. |
| D-10 | Penghapusan historis | Ditunda. Tidak ada hard delete data historis. |
| D-11 | Deployment | Ditunda sampai fitur aplikasi yang dibutuhkan lengkap, termasuk Mutasi Penduduk. |
| D-12 | Role | Hanya `Warga`, `KetuaRT`, dan `Sekretaris` terbatas. Tidak ada role lain. |

## 3. Keputusan yang Masih Perlu Dikonfirmasi

Semua usulan di bawah berstatus **PROPOSED** dan menjadi dasar rencana. Rencana disusun agar fitur yang tidak bergantung pada keputusan ini bisa jalan lebih dulu.

| ID | Pertanyaan | Usulan | Dampak bila berubah |
|---|---|---|---|
| Q-01 | Cakupan approval Sekretaris | Model dua langkah: Sekretaris **merekomendasikan** (setuju/revisi) dan memulai proses Layanan Administrasi. **Keputusan final** (Disetujui/Ditolak) dan penerbitan/penyelesaian layanan tetap KetuaRT. | Fitur 4b |
| Q-02 | Pembuatan akun Sekretaris | KetuaRT **menunjuk** akun Warga yang sudah Aktif, terverifikasi email, dan terhubung ke Penduduk. Tidak ada kredensial baru dan tidak ada invitation link. | Fitur 4b |
| Q-03 | Hubungan Sekretaris dan Warga | Sekretaris adalah **superset Warga**: tetap bisa memakai flow Warga untuk dirinya, ditambah kewenangan Sekretaris. | Fitur 4b |
| Q-04 | Format alasan soft delete KK | Alasan terstandar (enum: `salah_input`, `kk_ganda`, `lainnya`) ditambah catatan teks. Catatan wajib bila `lainnya`. | Fitur 3 |
| Q-05 | Nomor KK nullable saat create standalone | Usulan: nomor KK **wajib** pada create standalone. Null hanya dipertahankan untuk data lama/flow transfer yang sudah ada. | Fitur 3 |

## 4. Fakta Repository yang Sudah Diverifikasi

### Audit
- `LogAktivitas`, `AuditLogger`, `KategoriLog` sudah ada.
- Tabel `log_aktivitas` menyimpan aktor, kategori, aksi, target, IP, metadata lama/baru, timestamp.
- `AuditLogger` menyaring password/token dan memasking NIK.
- Sebagian reset password, layanan administrasi, dan keputusan pengajuan sudah diaudit.
- Belum ada halaman audit read-only maupun ekspor CSV.

### Wilayah
- Field: `nama_jalan`, `nomor_rumah`, `blok`, `rt`, `rw`. Ada unique constraint pada kombinasi seluruh alamat.
- Belum ada CRUD KetuaRT. Belum ada `SoftDeletes`.

### Kartu Keluarga
- `KartuKeluarga` sudah memakai `SoftDeletes`. Field utama: `nomor_kk` (nullable, unique), `id_wilayah`, `deleted_at`.
- Sudah ada: lihat KK, pengajuan anggota, transfer anggota (termasuk buat KK baru saat transfer), pergantian Kepala Keluarga.
- Belum ada: create standalone, edit nomor KK administratif, soft delete dengan alasan dan aktor.

### Akun dan role
- `User`: `role_user`, `status_aktif`, `id_penduduk` (nullable, unique).
- `StatusAkun`: `Nonaktif`, `Aktif`, `MenungguVerifikasiEmail`, `MenungguPersetujuan`.
- Role saat ini `Warga` dan `KetuaRT`; database constraint membatasi dua role tersebut.
- Approval pengajuan ada di `PendataanController` dan menghubungkan akun pemohon ke Penduduk.
- Manajemen akun administratif belum ada.

## 5. Prinsip Implementasi

1. Otorisasi diperiksa di server (Policy/Gate), bukan hanya menyembunyikan tombol.
2. Logika izin terpusat: method pada enum `Role` dan Policy. Tidak ada `if role === ...` tersebar.
3. `Warga` hanya mengakses yang saat ini diizinkan. `KetuaRT` tetap berwenang penuh. `Sekretaris` memakai allowlist eksplisit.
4. **Deny by default**: ada test yang mengiterasi seluruh route admin dan memastikan tiap route punya aturan eksplisit per role. Route baru tanpa aturan membuat test gagal.
5. Tidak ada perubahan role bebas. Hanya aksi terkontrol "menunjuk/mencabut Sekretaris" oleh KetuaRT.
6. `role_kk` tetap sumber kebenaran Kepala Keluarga. Tidak menambah `kepala_keluarga_id`.
7. **Larangan self-approval**: tidak boleh memutuskan/merekomendasikan pengajuan atau layanan milik sendiri atau keluarga satu KK. Berlaku untuk KetuaRT dan Sekretaris.
8. Aksi sensitif memerlukan **konfirmasi password**: menunjuk/mencabut Sekretaris, soft delete KK, ekspor audit.
9. Transaction dan row lock untuk perubahan multi-record. Urutan lock tetap: Wilayah, lalu KK, lalu Penduduk.
10. Audit metadata aman: tanpa password/hash, token, full NIK, dokumen, atau OCR payload. Log bersifat append-only (tanpa edit/hapus lewat aplikasi).
11. Relasi ke record soft-deleted pada tampilan histori memakai `withTrashed()`. Operasi aktif dan selector tidak menyertakan record soft-deleted.
12. Test dijalankan juga pada **MySQL** (bukan hanya SQLite) karena perilaku unique, NULL, dan CHECK constraint berbeda.

## 6. Authorization Matrix

| Area / aksi | Warga | Sekretaris | KetuaRT |
|---|---:|---:|---:|
| Dashboard dan detail yang sudah dapat dilihat | Sesuai kepemilikan | Read-only sesuai scope | Ya |
| Flow Warga untuk diri/keluarga sendiri | Ya | Ya (superset Warga, Q-03) | Ya |
| Audit log dan ekspor audit | Tidak | Tidak | Ya |
| Lihat Wilayah | Tidak | Read-only | Ya |
| Buat/ubah/soft-delete Wilayah | Tidak | Tidak | Ya |
| Lihat KK/Penduduk/akun | Data sendiri | Read-only | Ya |
| Buat/ubah nomor KK, soft-delete KK kosong | Tidak | Tidak | Ya |
| Transfer anggota, ganti Kepala Keluarga | Sesuai flow yang ada | Tidak | Ya |
| Rekomendasi pada `PengajuanPendataan` | Tidak | **Ya (Q-01)** | Ya |
| Keputusan final `PengajuanPendataan` | Tidak | Tidak (Q-01) | Ya, kecuali milik sendiri/keluarga |
| Mulai proses Layanan Administrasi | Pengajuan sendiri | **Ya (Q-01)** | Ya |
| Selesaikan/terbitkan Layanan Administrasi | Tidak | Tidak (Q-01) | Ya |
| Lihat daftar/detail akun | Tidak | Tidak | Ya |
| Menunjuk/mencabut Sekretaris | Tidak | Tidak | Ya, dengan konfirmasi password |
| Ubah role bebas | Tidak | Tidak | Tidak |

## 7. Non-Goals

- Pengarsipan/mutasi Penduduk (Fitur 5), restore KK, merge/split KK, hard delete historis.
- Approval akun terpisah, aktivasi/deaktivasi manual akun, unlink akun-Penduduk, delete akun.
- Role selain tiga role pada D-12. Pergantian Ketua RT (diasumsikan satu KetuaRT; dicatat sebagai batasan sadar).
- Deployment production.

## 8. Rencana Kerja Per Fitur

### Fitur 1: Activity Audit

Commit: `feat(audit): add KetuaRT activity log`

**Implementasi**
- Halaman audit read-only khusus KetuaRT, dengan pagination dan query efisien (tidak memuat seluruh log).
- Filter: rentang tanggal, aktor, kategori/aksi, target type/id, dan hasil aksi bila tersedia.
- Ekspor CSV yang menghormati filter, otorisasi, dan masking:
  - sel diawali `=`, `+`, `-`, `@` diberi prefiks agar aman dari CSV formula injection;
  - streaming/chunk dengan batas baris maksimum;
  - zona waktu Asia/Jakarta;
  - **aksi ekspor itu sendiri dicatat** (aktor, filter, jumlah baris) dan memerlukan konfirmasi password.
- Pakai `AuditLogger` yang ada; tidak membuat logger kedua.
- Cakupan: viewer, ekspor, dan melengkapi audit untuk **aksi yang sudah ada** (keputusan/revisi/penolakan pengajuan, transfer anggota, pergantian Kepala Keluarga). Event audit untuk fitur baru ditambahkan di commit fitur masing-masing.
- Putuskan masking IP address pada tampilan dan CSV (usulan: tampil penuh untuk KetuaRT, tercatat sebagai data pribadi).

**Test minimum**
- Warga dan Sekretaris tidak dapat membuka audit atau ekspor.
- KetuaRT dapat melihat dan mengekspor.
- Filter halaman = filter ekspor.
- Aksi sukses dan gagal tercatat dengan benar.
- CSV/view tidak mengekspos password/hash, token, full NIK, dokumen, OCR payload.
- Formula injection ter-escape. Batas baris, pagination, dan urutan waktu benar.
- Aksi ekspor tercatat di audit.

### Fitur 2: Manajemen Wilayah

Commit: `feat(wilayah): add region management`

**Implementasi**
- List dengan pencarian, pagination, detail alamat. Create dan edit oleh KetuaRT.
- Validasi field wajib, panjang, dan keunikan kombinasi alamat. **Normalisasi** input (trim, konsistensi huruf, string kosong menjadi null) dan cek duplikat di level aplikasi, karena NULL pada unique index MySQL tidak dianggap duplikat.
- `rt` dan `rw` dibatasi ke RT/RW milik sendiri (config atau validasi).
- Edit Wilayah yang sudah memiliki KK hanya untuk koreksi penulisan; nilai lama dan baru diaudit.
- Soft delete dengan lock Wilayah lalu KK. Ditolak bila "dipakai": ada KK **aktif** atau pengajuan berjalan yang mereferensikannya. KK historis (soft-deleted) boleh menunjuk Wilayah terhapus lewat `withTrashed()`.
- Wilayah soft-deleted tidak muncul di pemilihan alamat/KK/pengajuan baru. Unique constraint alamat tetap berlaku untuk record soft-deleted.
- Audit create, update, soft delete, dan penolakan karena masih dipakai.

**Schema**: migration aditif `deleted_at` pada `wilayah`. Tanpa kolom archive/`is_aktif`.

**Test minimum**
- KetuaRT bisa create/edit/list; Warga dan Sekretaris tidak bisa mengubah.
- Duplikat alamat ditolak, termasuk kasus `blok` null dan variasi spasi/huruf.
- Wilayah dengan KK aktif atau pengajuan berjalan tidak bisa dihapus; Wilayah tanpa pemakai aktif bisa.
- Wilayah terhapus tidak ditawarkan di alur baru, tetapi histori KK tetap tampil tanpa error.
- RT/RW di luar wilayah sendiri ditolak.
- Audit tercatat dengan metadata aman.

### Fitur 3: Lifecycle Kartu Keluarga

Commit: `feat(kk): add standalone creation and soft delete lifecycle`

Catatan: tujuan utama soft delete KK di fitur ini adalah **koreksi kesalahan input** (KK ganda atau salah buat). KK keluarga yang pindah atau anggotanya meninggal ditangani Fitur 5.

**Implementasi**
- Create KK standalone oleh KetuaRT (nomor wajib, Q-05).
- Edit nomor KK: validasi format dan keunikan terhadap **seluruh** record termasuk soft-deleted; alasan wajib; nilai lama dan baru diaudit (masking sesuai kebijakan).
- Soft delete dengan alasan terstandar + catatan (Q-04) dan konfirmasi password.
- Ditolak bila KK punya anggota aktif atau pengajuan/transfer yang sedang berjalan.
- Migration aditif: `deleted_by` (FK nullable ke users) dan `deletion_reason` (+ catatan). `deleted_at` sudah ada.
- Tampilkan status terhapus, alasan, tanggal, aktor pada detail/histori.
- Tidak ada restore. KK terhapus tidak tersedia untuk pengajuan anggota, transfer, pergantian Kepala Keluarga, atau operasi aktif.
- Tidak menghapus Penduduk dan tidak mengubah `role_kk` demi menyelesaikan soft delete.
- Audit create/edit/soft delete.

**Test minimum**
- Create standalone berhasil tanpa transfer.
- Nomor duplikat ditolak, termasuk milik KK soft-deleted. Edit nomor memvalidasi keunikan.
- Alasan, aktor, timestamp tersimpan. Alasan `lainnya` wajib catatan.
- KK beranggota aktif atau dengan proses berjalan tidak bisa dihapus; KK kosong bisa.
- KK terhapus tidak bisa dipakai di operasi baru, tetapi relasi historis tetap terbaca.
- Transfer ke KK existing/baru dan pergantian Kepala Keluarga tetap lulus.
- Rollback menjaga konsistensi saat gagal. Percobaan balapan (dua request bersamaan) aman.

### Fitur 4a: Direktori Akun (Read-Only)

Commit: `feat(accounts): add read-only account directory`

**Implementasi**
- Daftar/detail akun untuk KetuaRT dengan pencarian dan filter status.
- Tampilkan hanya nama, email, role, status, relasi Penduduk, dan timestamp yang perlu. `password_hash` tidak pernah dikirim ke view/API.
- Status mengikuti approval pengajuan; tidak ada aktivasi/deaktivasi manual, unlink, atau delete akun.
- Reset password tetap memakai workflow yang ada. KetuaRT tidak pernah melihat password plaintext.

**Test minimum**
- Hanya KetuaRT yang bisa membuka. Respons tidak memuat hash.
- Tidak ada endpoint untuk mengubah status/unlink. Constraint satu akun satu Penduduk tetap ditegakkan.
- Reset password existing tidak berubah.

### Fitur 4b: Role Sekretaris Terbatas

Commit: `feat(roles): add limited secretary role`

Bergantung pada Q-01, Q-02, Q-03. Jangan dikerjakan sebelum dikonfirmasi.

**Implementasi**
- Migration aditif: tambah `Sekretaris` pada enum role dan constraint database. Pastikan kolom `role_user` cukup panjang dan kompatibel dengan MySQL; sediakan `down()` yang aman.
- Aksi KetuaRT **menunjuk** dan **mencabut** Sekretaris (satu arah antara `Warga` dan `Sekretaris`), dengan konfirmasi password, audit, dan invalidasi sesi akun terkait.
- Sekretaris mewarisi kemampuan Warga (Q-03) ditambah allowlist: lihat dashboard/detail, rekomendasi pengajuan, mulai proses layanan.
- Larangan self-approval berlaku. Sekretaris tidak bisa soft-delete, mengubah Wilayah/KK/Penduduk/akun, atau mengubah role.
- Navigasi bukan kontrol keamanan; endpoint diuji langsung. Semua aksi Sekretaris diaudit dengan aktor dan target.

**Test minimum**
- Hanya KetuaRT yang bisa menunjuk/mencabut; akun harus Aktif, terverifikasi, dan terhubung Penduduk.
- Pencabutan mengembalikan ke `Warga` dan memutus sesi.
- Sekretaris berhasil pada aksi allowlist dan ditolak pada semua route/aksi lain (termasuk keputusan final).
- Self-approval ditolak untuk Sekretaris dan KetuaRT.
- Test deny-by-default seluruh route lulus. Audit aksi Sekretaris tercatat.

### Fitur 5: Mutasi Penduduk (Ditunda, Prasyarat Production)

Bukan bagian dari commit utama saat ini, tetapi **harus selesai sebelum production** (D-11).

- Cakupan yang diusulkan: meninggal dan pindah keluar wilayah; lahir dan pindah datang dibahas bila diperlukan.
- Tanpa fitur ini, KK keluarga yang pindah atau beranggota meninggal tidak pernah bisa menjadi "kosong" dan data menjadi basi.
- Perlu business rule terpisah: dampak ke akun, KK, Kepala Keluarga, laporan, dan histori. Jangan menyamakan dengan soft delete KK.

## 9. Risiko dan Mitigasi

| Risiko | Mitigasi |
|---|---|
| Relasi `null` ke record soft-deleted merusak halaman histori | `withTrashed()` pada relasi historis + test |
| Duplikat alamat lolos karena NULL di unique index MySQL | Normalisasi + cek aplikasi + test MySQL |
| Hak akses Sekretaris bocor lewat route yang terlupa | Deny-by-default test atas seluruh route admin |
| Sekretaris menyetujui data keluarganya sendiri | Larangan self-approval + test |
| CSV audit dieksploitasi lewat formula injection | Escape prefiks sel + test |
| Balapan saat soft delete Wilayah/KK | Transaction + lock berurutan + test konkurensi |
| Migration role gagal di MySQL | Uji pada database lokal/test, `down()` terdefinisi |

## 10. Definition of Done (Per Fitur)

- Semua test minimum fitur tertulis dan lulus; seluruh test suite lulus.
- Otorisasi diuji langsung pada endpoint untuk tiap role.
- Metadata audit ditinjau (tidak ada data terlarang).
- Migration diuji pada database test/lokal yang aman, dengan `down()` terverifikasi bila relevan.
- Staged diff direview; hanya file milik fitur yang ikut commit.

## 11. Strategi Git Per Fitur

Sebelum fitur:

```bash
git status --short
git switch -c feat/<nama-fitur>
```

Setelah tes lulus dan review:

```bash
git diff --check
git diff --name-only
git add <path-spesifik-1> <path-spesifik-2>
git diff --staged --check
git diff --staged --stat
git status --short
git commit -m "<pesan fitur dalam bahasa Inggris>"
git log -1 --oneline
```

Dilarang `git add .` atau `git add -A`. Jangan ikutkan dokumen, file lokal, atau perubahan fitur lain.

## 12. Verifikasi

Per fitur (full suite, karena perubahan otorisasi menyentuh banyak route):

```bash
php artisan test --compact
composer run types:check
vendor/bin/pint --test
git diff --check
```

Setelah seluruh fitur:

```bash
composer audit --locked
npm audit --audit-level=high
npm run build
```

Tidak ada deployment production pada tahap ini. Uji migration hanya pada database test/lokal yang pasti aman.

## 13. Urutan Kerja

1. Commit dokumen plan ini (`docs:`).
2. Fitur 1: audit log dan ekspor CSV.
3. Fitur 2: CRUD Wilayah dengan soft delete.
4. Fitur 3: KK standalone create/edit dan soft delete KK kosong.
5. Fitur 4a: direktori akun read-only.
6. Konfirmasi Q-01 s.d. Q-03, lalu Fitur 4b: role Sekretaris terbatas.
7. Fitur 5: Mutasi Penduduk sebagai pekerjaan terpisah.
8. Audit readiness production. Deployment tetap menunggu persetujuan pemilik.
