# Audit Tahap 2 — Database

## Ringkasan

Struktur database sudah memakai primary key, foreign key, index, unique constraint, check constraint, dan transaksi pada alur penting. Pemisahan `data_usulan` dan `penduduk` juga mendukung aturan bahwa pengajuan yang belum disetujui bukan data Penduduk. Ditemukan satu masalah nyata pada kemampuan rollback migration: beberapa migration inti memiliki `down()` kosong sehingga rollback dapat meninggalkan tabel dan constraint. Pemeriksaan NIK sudah dilindungi unique index dan advisory lock, tetapi pemeriksaan SIM/KTM masih mengambil seluruh nilai dari tabel ke memori sehingga berisiko melambat ketika data bertambah. Tidak ditemukan bukti data yatim dari definisi FK yang diperiksa; test database ada, tetapi tidak dijalankan sesuai batasan audit.

## Temuan

### [T2-1] Rollback migration inti tidak mengembalikan skema
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `database/migrations/2026_11_27_100001_create_wilayah_table.php:23`, `2026_11_27_100002_create_kartu_keluarga_table.php:22`, `2026_11_27_100003_create_penduduk_table.php:42`, `2026_11_27_100004_create_users_table.php:28`, `2026_11_27_100005_create_pengajuan_pendataan_table.php:44-46`, `2026_11_27_100006_create_data_usulan_table.php:41`, `2026_11_27_100007_create_dokumen_identitas_table.php:27`, `2026_11_27_100008_create_log_aktivitas_table.php:34`, `2026_11_27_100009_create_password_reset_tokens_table.php:18`, dan `2026_11_27_100010_extend_pendataan_identity_fields.php:47`.
- Penyebab: `down()` pada migration inti kosong, sehingga Laravel menandai migration sebagai dibatalkan tetapi tabel, kolom, foreign key, atau check constraint yang dibuat migration tersebut tetap berada di database.
- Contoh kejadian di aplikasi: saat perlu rollback deployment yang baru gagal, `php artisan migrate:rollback` dapat mengurangi catatan pada tabel `migrations` tanpa benar-benar menghapus tabel `penduduk`, `pengajuan_pendataan`, atau constraint-nya.
- Dampak: rollback tidak dapat menjadi prosedur pemulihan yang dapat diandalkan. Deployment atau pemulihan versi sebelumnya berisiko menghasilkan skema campuran dan memerlukan perbaikan manual.
- Rekomendasi dan alasannya: isi `down()` dengan operasi kebalikan yang aman dan sesuai urutan foreign key, atau dokumentasikan secara tegas bahwa migration tersebut irreversibel dan gunakan prosedur rollback deployment lain. Untuk migration yang mengubah constraint, pastikan constraint dan kolom dikembalikan bersama-sama.
- Cara verifikasi: gunakan database uji terpisah, jalankan migration sampai versi target, catat tabel/constraint melalui `SHOW CREATE TABLE`, jalankan rollback yang ditargetkan, lalu bandingkan hasilnya. Jangan menguji pada database pengembangan atau produksi.

### [T2-2] Pemeriksaan nomor SIM/KTM memindai seluruh tabel
- Prioritas: P2
- Jenis: Terkonfirmasi
- Lokasi: `app/Services/Nik/DokumenIdentitasGuard.php:81-120`; `database/migrations/2026_11_27_100003_create_penduduk_table.php:20-21` dan `2026_11_27_100010_extend_pendataan_identity_fields.php:20-22`.
- Penyebab: `pastikanBelumAda()` mengambil seluruh kolom `nomor_sim`, `nim`, atau `nik` dengan `pluck()`, kemudian melakukan normalisasi dan pencarian di PHP. Database hanya memiliki unique index untuk `penduduk.nik`; tidak ada kolom nomor SIM/NIM yang disimpan dalam bentuk normal atau index unik yang dapat dipakai untuk pencarian langsung.
- Contoh kejadian di aplikasi: ketika warga mengirim pengajuan dengan nomor SIM atau NIM baru, aplikasi dapat membaca semua nomor pada tabel Penduduk dan semua nomor yang relevan pada pengajuan sebelum menentukan bahwa nomor tersebut belum digunakan.
- Dampak: waktu dan penggunaan memori bertambah seiring jumlah Penduduk/pengajuan. Pada data besar, request pengajuan atau approval dapat melambat dan beban database/aplikasi meningkat.
- Rekomendasi dan alasannya: simpan nilai nomor yang sudah dinormalisasi pada kolom khusus, beri index yang sesuai, dan lakukan pencarian dengan `where` di database. Jika unique constraint bisnis memang diwajibkan, pertimbangkan constraint/index yang mencerminkan aturan tersebut; jangan hanya mengandalkan pemindaian aplikasi.
- Cara verifikasi: isi database uji dengan jumlah baris bertahap, ukur query count, waktu, dan memori pada `pastikanBelumAda()` untuk SIM/KTM, lalu bandingkan dengan pencarian berbasis index.

### [T2-3] Unique dokumen dengan nomor NULL tidak mencegah banyak dokumen tanpa nomor
- Prioritas: P2
- Jenis: Risiko
- Lokasi: `database/migrations/2026_11_27_100007_create_dokumen_identitas_table.php:16` dan `2026_12_01_150000_adjust_dynamic_registration_fields.php:45-48`.
- Penyebab: `nomor_dokumen` nullable, sedangkan unique constraint hanya pada kombinasi `jenis_dokumen, nomor_dokumen`. Pada MySQL, beberapa baris dengan nilai `NULL` pada unique index dapat diterima karena `NULL` tidak dianggap sama dengan `NULL`.
- Contoh kejadian di aplikasi: beberapa pengajuan dapat menyimpan dokumen KTP/SIM/KTM dengan `nomor_dokumen = NULL` tanpa ditolak database. Ini dapat terjadi bila nomor belum berhasil dibaca OCR atau memang tidak dikirim.
- Dampak: database tidak menjamin keunikan dokumen yang nomor identitasnya kosong. Riwayat dokumen tanpa nomor dapat berlipat dan pemeriksaan duplikasi hanya bergantung pada aturan aplikasi.
- Rekomendasi dan alasannya: tetapkan aturan domain secara eksplisit. Jika nomor wajib untuk jenis dokumen tertentu, jadikan wajib pada request dan database; jika nomor boleh kosong, tambahkan aturan jumlah/jenis dokumen dan validasi status agar dokumen tanpa nomor tidak dianggap identitas terverifikasi.
- Cara verifikasi: pada database uji, masukkan dua baris dengan jenis dokumen sama dan nomor `NULL`, lalu cek apakah database menolak atau menerima. Cocokkan hasil dengan PRD/TDD dan alur upload/OCR.

## Daftar yang diperiksa

- Migration tabel `wilayah`, `kartu_keluarga`, `penduduk`, `users`, `pengajuan_pendataan`, `data_usulan`, `dokumen_identitas`, log, token, revisi, notifikasi, dan layanan administrasi.
- Primary key, foreign key, aksi `cascade`, `restrict`, `nullOnDelete`, index, unique, check constraint, dan nullable column.
- Relasi model `User`, `Penduduk`, `KartuKeluarga`, `Wilayah`, `PengajuanPendataan`, `DataUsulan`, `DokumenIdentitas`, layanan administrasi, revisi, dan log aktivitas.
- Enum `StatusHunian`, `StatusPengajuan`, `StatusLayanan`, `RoleKk`, dan `RoleUser`.
- Soft delete pada `Wilayah`, `KartuKeluarga`, dan `Penduduk`, termasuk relasi `withTrashed()` dan pemeriksaan `withTrashed()` pada `NikGuard`.
- Transaksi dan `lockForUpdate()` pada controller utama serta advisory lock pada `NikGuard` dan `DokumenIdentitasGuard`.
- Test skema `tests/Feature/Database/SkemaTest.php` secara baca saja untuk melihat cakupan verifikasi constraint, FK, soft delete, dan alur pengajuan.
- Migrasi status hunian: migration akhir `2026_12_01_150000_adjust_dynamic_registration_fields.php` mengganti constraint menjadi `Tetap`, `Kontrak`, dan `Kos`, sehingga konsisten dengan `app/Enums/StatusHunian.php`; temuan mismatch awal tidak dikonfirmasi pada skema final.
- Migration role Sekretaris: `2026_12_04_130000_add_secretary_role_and_session_version_to_users.php:18-19` memperbarui check constraint sehingga konsisten dengan `RoleUser`.
- Penghapusan `penduduk.id_wilayah`: `2026_12_03_100001_make_penduduk_require_kk_and_remove_wilayah.php:18-40` memeriksa data tanpa KK/tidak sesuai wilayah sebelum kolom dihapus; model Penduduk yang diperiksa hanya memakai `id_kk`.

## Daftar yang tidak bisa diperiksa

- Test tidak dijalankan. Audit tidak memerlukan eksekusi aplikasi, dan sesuai aturan audit database test harus dipastikan terpisah terlebih dahulu; menjalankan test juga tidak diperlukan untuk membuktikan temuan berbasis definisi skema.
- Isi database aktif, jumlah data, dan kondisi data yatim/ganda aktual tidak diperiksa karena audit read-only tidak membuka koneksi database dan tidak menjalankan query terhadap database pengguna.
- Kinerja aktual query tidak diukur; temuan T2-2 adalah risiko yang dibuktikan dari pola `pluck()` dan definisi index, sedangkan angka latensi membutuhkan database uji berisi data sintetis.
- Kesesuaian aturan nomor dokumen kosong dengan PRD/TDD belum dapat dipastikan dari berkas yang diperiksa; karena itu T2-3 diklasifikasikan sebagai Risiko, bukan Terkonfirmasi.
- File `.env`, secret, dan data pribadi asli tidak dibuka.
