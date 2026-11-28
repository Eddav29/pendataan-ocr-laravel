# Models

Model Eloquent memetakan tabel domain dan mendefinisikan relasi, kolom yang dapat diisi, serta casts. Skema fisik ditentukan oleh migrasi di `database/migrations/`.

## Model domain

| Model | Tabel | Peran dan hubungan utama |
|---|---|---|
| `Wilayah` | `wilayah` | Data alamat RT/RW; memiliki banyak kartu keluarga dan penduduk. |
| `KartuKeluarga` | `kartu_keluarga` | Kartu keluarga pada satu wilayah; memiliki banyak anggota `Penduduk`. Menggunakan soft delete. |
| `Penduduk` | `penduduk` | Data warga, termasuk NIK; terkait wilayah, kartu keluarga, dan dapat memiliki satu akun `User`. Menggunakan soft delete. |
| `User` | `users` | Akun autentikasi dan peran; terkait opsional ke penduduk, pengajuan yang dibuat/divalidasi, dan log aktivitas. |
| `PengajuanPendataan` | `pengajuan_pendataan` | Status, jenis, pemilik, validator, serta target pengajuan; memiliki satu data usulan dan banyak dokumen. |
| `DataUsulan` | `data_usulan` | Nilai data yang diajukan; memakai `id_pengajuan` sebagai primary key non-auto-increment dan terkait ke pengajuan, KK tujuan, serta wilayah usulan. |
| `DokumenIdentitas` | `dokumen_identitas` | Metadata dokumen yang terkait ke pengajuan. |
| `LogAktivitas` | `log_aktivitas` | Catatan aktivitas dengan aktor opsional; tidak memperbarui kolom `updated_at`. |

Relasi menggunakan nama kolom lokal dan asing secara eksplisit, sehingga tidak bergantung pada konvensi nama default Laravel.

```text
Wilayah ──< KartuKeluarga ──< Penduduk >── User
   │                              │
   └──────────────< Penduduk      └── PengajuanPendataan (target)

User ──< PengajuanPendataan ──1 DataUsulan
  │              └───────────< DokumenIdentitas
  └──< LogAktivitas
```

Diagram menggambarkan hubungan utama, bukan seluruh variasi foreign key: pengajuan juga menyimpan pengguna validator dan target KK/penduduk.

## Detail perilaku model

- `Penduduk` dan `KartuKeluarga` menggunakan `SoftDeletes`. Relasi `Penduduk::kartuKeluarga`, serta relasi target KK/penduduk pada `PengajuanPendataan`, tetap dapat menemukan data yang telah dihapus lunak melalui `withTrashed()`.
- `User` mewarisi `Authenticatable`, memakai kolom `password_hash` sebagai kata sandi autentikasi, menyembunyikan hash dari serialisasi, dan meng-cast peran serta status akun ke enum.
- Kolom kategori/status pada `Penduduk`, `PengajuanPendataan`, `DataUsulan`, `DokumenIdentitas`, dan `LogAktivitas` menggunakan enum PHP terkait. Kolom tanggal dan JSON juga di-cast sesuai tipe pemakaiannya.
- `DataUsulan` memiliki primary key yang sama dengan pengajuan, bukan ID terpisah yang bertambah otomatis.
- Setiap model menetapkan tabel dan primary key yang digunakan secara eksplisit.

## Relasi ke alur aplikasi

`PendataanController` membuat dan membaca `PengajuanPendataan` beserta `DataUsulan`. Persetujuan kemudian menerapkan data usulan ke model resmi `Penduduk`/`KartuKeluarga`. `User` menjadi aktor untuk autentikasi dan pengajuan; pencatatan audit menggunakan `LogAktivitas` melalui [AuditLogger](../Services/README.md).
