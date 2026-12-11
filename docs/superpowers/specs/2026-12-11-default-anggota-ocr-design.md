# Default Data Anggota pada Pendataan OCR

## Tujuan

Saat pengguna memilih peran `Anggota` pada KK tetap, form memberi nilai awal yang umum dan data pengajuan tetap lengkap:

- status perkawinan: `Belum Kawin`
- kewarganegaraan: `WNI`
- golongan darah: `-`
- pekerjaan: field teks tetap tersedia dan ikut dikirim bila diisi

Default diterapkan di UI untuk pengalaman pengguna dan di controller untuk menjaga integritas saat field kosong atau tidak dikirim.

## Pendekatan

- UI saja: ditolak karena request tanpa JavaScript dapat melewati default.
- Database default: ditolak karena default ini khusus alur pengajuan anggota, bukan seluruh data warga.
- UI + backend: dipilih; perubahan kecil, aman, dan konsisten dengan alur OCR yang sudah ada.

## Batasan

Tidak mengubah kontrak OCR, migrasi database, enum, atau format data. Nilai pekerjaan tetap teks bebas karena OCR dapat mengisi atau pengguna dapat mengoreksi hasilnya.
