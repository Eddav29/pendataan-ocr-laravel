# Desain CRUD Manajemen Akun dan Penunjukan Sekretaris

## Intent

Melengkapi pengelolaan administratif Ketua RT: CRUD akun, penunjukan sekretaris lewat pencarian penduduk, dan tetap mempertahankan manajemen wilayah yang sudah selesai. Tujuannya agar Ketua RT dapat mengelola akun tanpa harus menunggu alur pengajuan, sambil menjaga jejak audit dan integritas data.

## Keputusan yang berubah

- **D-07/D-08 diganti**: Ketua RT boleh membuat, mengubah, menonaktifkan, dan menghapus akun. Status tidak lagi eksklusif milik alur approval.
- **Q-02 dipertahankan**: Sekretaris hanya dapat ditunjuk dari penduduk yang sudah memiliki akun Warga berstatus Aktif.
- **D-12 dipertahankan**: Role tetap hanya `Warga`, `KetuaRT`, dan `Sekretaris`.
- **D-10 dipertahankan**: Hard delete hanya untuk akun tanpa riwayat pengajuan/layanan. Akun yang punya riwayat wajib dinonaktifkan, bukan dihapus.

## Pendekatan terpilih

### 1. Pencarian penduduk

Memakai **AJAX combobox** buatan sendiri: input teks, hasil live dengan debounce, navigasi keyboard, dan endpoint JSON khusus Ketua RT. Hanya data yang berhak yang dikirim ke browser.

Alternatif yang ditolak:

- `<datalist>` native: sederhana, tetapi seluruh opsi dikirim ke browser dan sulit menampilkan metadata (email, alamat).
- `<select>` biasa: tidak praktis untuk ratusan penduduk dan tidak memenuhi kebutuhan pencarian.

### 2. Hapus akun

Memakai **guarded hard delete**: akun tanpa riwayat pengajuan/layanan dihapus permanen; akun dengan riwayat ditolak dengan pesan agar dinonaktifkan. Ini menjaga audit tanpa migration baru.

Alternatif yang ditolak: soft delete. Selalu berhasil, tetapi menambah kolom `deleted_at`, mengubah scope autentikasi, dan membuat email/penduduk tidak bisa dipakai ulang tanpa aturan tombstone yang rumit.

### 3. Penunjukan Sekretaris

Role Sekretaris tetap dikelola di halaman **Manajemen Sekretaris** dengan konfirmasi kata sandi Ketua RT. Form akun hanya menawarkan role `Warga` dan `KetuaRT`, sehingga tidak ada dua jalur berbeda untuk menunjuk Sekretaris.

## Perilaku

### Manajemen Akun

- Halaman index: pencarian nama/email/penduduk, filter status dan role, tombol **Tambah Akun**, aksi lihat/edit/hapus.
- Form tambah: nama, email, role (`Warga`/`KetuaRT`), status, penduduk, kata sandi + konfirmasi.
- Form edit: field yang sama; kata sandi opsional (kosong berarti tidak diubah). Jika akun saat ini Sekretaris, hanya nama dan email yang dapat diubah; role, status, penduduk, kata sandi, dan hapus diarahkan ke Manajemen Sekretaris.
- Role `Warga` dan `Sekretaris` wajib terhubung penduduk. Role `KetuaRT` boleh tanpa penduduk.
- Role `Sekretaris` tidak dapat dipilih dari form akun.
- Email dinormalisasi ke huruf kecil dan unik. Satu penduduk maksimal satu akun.
- Status yang tersedia: `Aktif`, `Nonaktif`, `MenungguVerifikasiEmail`, `MenungguPersetujuan`.
- Perubahan role, status, penduduk, atau kata sandi menaikkan `session_version` agar sesi lama terputus.
- Kata sandi disimpan melalui cast `hashed` yang sudah ada dan tidak pernah dicatat ke audit.
- Akun sendiri: nama dan email boleh diubah; role, status, penduduk, kata sandi, dan hapus ditolak (kata sandi lewat halaman Ganti Kata Sandi).
- Minimal satu Ketua RT aktif harus selalu tersisa. Update yang menonaktifkan atau menurunkan role Ketua RT terakhir ditolak, siapa pun aktornya.
- Hapus akun ditolak bila: akun adalah akun sendiri, akun adalah satu-satunya Ketua RT aktif, atau akun memiliki pengajuan/layanan sendiri (`pengajuan_pendataan.id_user` atau `pengajuan_layanan.id_pemohon`). Referensi sebagai validator memakai `nullOnDelete` sesuai skema dan nama aktor tetap tersimpan di `log_aktivitas`.
- Hapus akun memerlukan konfirmasi kata sandi Ketua RT, sama seperti aksi sensitif lain.
- Semua aksi create/update/delete dicatat ke `log_aktivitas` kategori `Administratif` tanpa nilai kata sandi.

### Manajemen Sekretaris

- Halaman index tetap menampilkan daftar Sekretaris dan aksi cabut.
- Tombol **Tambah Sekretaris** membuka `<dialog>` berisi combobox pencarian penduduk.
- Hasil pencarian hanya memuat penduduk yang memiliki akun `Warga`, berstatus `Aktif`, dan terhubung ke penduduk. Setiap hasil menampilkan nama penduduk, NIK termask, email akun, dan alamat/KK.
- Setelah memilih hasil, Ketua RT mengisi kata sandi saat ini dan mengirim form ke route `ketua-rt.sekretaris.store` yang sudah ada.
- Endpoint pencarian: `GET /ketua-rt/sekretaris/cari-penduduk?q=...`, maksimal 20 hasil, hanya Ketua RT, dibatasi rate limit.
- Bila validasi gagal, pilihan lama tetap ditampilkan pada combobox.

### Pencarian penduduk pada form akun

- Endpoint terpisah: `GET /ketua-rt/akun/cari-penduduk?q=...&kecuali_akun=...`.
- Menampilkan penduduk aktif yang belum terhubung akun mana pun; saat edit, penduduk milik akun itu tetap disertakan.
- Penduduk yang diarsipkan (soft deleted) tidak ditampilkan.
- Komponen combobox JavaScript dipakai bersama oleh form akun dan modal Sekretaris.
- Kedua endpoint mengembalikan maksimal 20 hasil dengan `id`, `label`, `keterangan`; NIK selalu dimask. Query minimal 2 karakter; query kosong mengembalikan daftar kosong.

### Manajemen Wilayah

Tidak diubah. CRUD wilayah yang ada (list, cari, tambah, koreksi, hapus dengan cek KK/pengajuan aktif, audit) sudah memenuhi kebutuhan.

## Aturan validasi dan otorisasi

- Semua route baru berada di grup `auth`, `akun.aktif`, `peran:KetuaRT,Sekretaris`, `sandi.awal`; aksi mutasi dan halaman akun dibatasi `peran:KetuaRT`.
- Endpoint pencarian hanya untuk Ketua RT dan memakai `throttle:30,1`.
- Email: `required|email|max:191|unique:users,email` (case-insensitive melalui normalisasi).
- Penduduk: `nullable|integer|exists:penduduk,id_penduduk|unique:users,id_penduduk`; wajib bila role Warga atau Sekretaris.
- Role: `Rule::in([Warga, KetuaRT])` pada form akun.
- Status: `Rule::in(StatusAkun::cases())`.
- Kata sandi: `Password::defaults()` + `confirmed` saat create; `nullable` + `confirmed` saat edit.
- Hapus: wajib `kata_sandi_saat_ini` yang valid; guard self/last-KetuaRT/riwayat diperiksa ulang di server, bukan hanya menyembunyikan tombol.

## Non-goals

- Tidak mengubah CRUD wilayah.
- Tidak menambah role baru atau sistem permission generik.
- Tidak memakai soft delete untuk akun.
- Tidak mengirim email undangan atau membuat kata sandi otomatis.
- Tidak mengubah alur approval `PengajuanPendataan`; akun yang dibuat manual tetap tunduk pada aturan login yang sama.
- Tidak menambah dependency JavaScript baru.

## Berkas target

- `routes/web.php`
- `app/Http/Controllers/KetuaRt/AkunController.php`
- `app/Http/Controllers/KetuaRt/SekretarisController.php`
- `app/Http/Requests/KetuaRt/AkunRequest.php` (baru)
- `resources/views/ketua-rt/akun/index.blade.php`
- `resources/views/ketua-rt/akun/show.blade.php`
- `resources/views/ketua-rt/akun/form.blade.php` (baru)
- `resources/views/ketua-rt/sekretaris/index.blade.php`
- `resources/js/app.js` atau modul combobox baru
- `tests/Feature/AkunManagementTest.php` (baru)
- `tests/Feature/SekretarisRoleTest.php`
- `tests/Feature/AkunDirectoryTest.php`

## Kriteria selesai

- Ketua RT dapat membuat, melihat, mengubah, menonaktifkan, dan menghapus akun sesuai aturan di atas.
- Pencarian penduduk pada modal Sekretaris hanya menampilkan kandidat yang sah dan berfungsi dengan keyboard.
- Akun dengan riwayat tidak dapat dihapus dan mendapat pesan yang jelas.
- Tidak ada kata sandi/hash yang bocor ke view, JSON, atau audit.
- Feature test baru dan lama lulus; `pint`, `phpstan`, dan `npm run build` berhasil.
