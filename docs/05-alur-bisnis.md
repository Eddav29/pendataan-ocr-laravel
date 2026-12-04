# 5. Alur Bisnis

Tujuan dokumen ini adalah menunjukkan apa yang terjadi berurutan ketika warga membuat, memperbaiki, atau menunggu keputusan atas pengajuan.

## Pendataan awal publik

**Tujuan:** mengumpulkan calon identitas dan akun tanpa langsung memasukkannya ke tabel Penduduk.

**Aktor:** pemohon publik dan Ketua RT sebagai validator. **Pemicu/route:** GET/POST di `/pendataan-otomatis`, tahap `pilih-*`, lalu POST `/pendataan-otomatis/kirim`; routes ada pada `routes/web.php:30-40`.

```mermaid
flowchart TD
    A[Isi wizard alamat dan hunian] --> B[Pilih dokumen dan unggah foto]
    B --> C[Laravel validasi dan jalankan OCR bila diminta]
    C --> D[Isi atau koreksi saran, kirim formulir]
    D --> E[User menunggu persetujuan]
    D --> F[PengajuanPendataan Pending dan DataUsulan]
    F --> G{Keputusan Ketua RT}
    G -->|Setujui| H[Buat Penduduk dan tautkan akun]
    G -->|Minta revisi| I[Status Revisi dan catatan]
    I --> J[Pemohon pakai kode + token untuk revisi]
    J --> F
    G -->|Tolak| K[Status Ditolak dan token dicabut]
```

[TERVERIFIKASI] `kirim()` memvalidasi payload, memeriksa konsistensi pilihan wizard, menentukan jenis pengajuan, membuat User berstatus `MenungguPersetujuan`, menyimpan `PengajuanPendataan` dan `DataUsulan`, dan membuat token pelacakan yang disimpan sebagai hash dengan expiry 30 hari. Rujukan: `app/Http/Controllers/Publik/PendataanOtomatisController.php:149-190`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:192-252`, `app/Http/Controllers/Publik/PendataanOtomatisController.php:274-329`.

## Mengapa usulan belum menjadi Penduduk

[TERVERIFIKASI] Saat kirim, controller hanya membuat `PengajuanPendataan` dan `DataUsulan`. Record `Penduduk` dibuat pada cabang `approve()` setelah status dikunci dan dipastikan `Pending`/`Revisi`; transaksi yang sama dapat membuat KK jika belum tersedia, lalu menghubungkan dan mengaktifkan User Warga. Rujukan: `app/Http/Controllers/Publik/PendataanOtomatisController.php:301-329`, `app/Http/Controllers/PendataanController.php:234-313`.

**Catatan batas:** Ketua RT juga memiliki endpoint pembuatan Penduduk langsung untuk pencatatan administrasi tanpa jalur pengajuan. Itu adalah alur terpisah, bukan konversi pengajuan. Rujukan: `routes/web.php:125-128`, `app/Http/Controllers/KetuaRt/DashboardController.php:204-218`.

## Setujui, revisi, tolak

- [TERVERIFIKASI] Approve membatasi status yang boleh diproses, mencegah target Penduduk ganda, memeriksa NIK, membuat KK jika tak ada target, membuat Penduduk, menghubungkan pemohon Warga yang belum tertaut, mengaktifkan akunnya, menandai pengajuan `Disetujui`, dan mencabut token pelacakan; operasi DB berada dalam transaction dengan `lockForUpdate`. Rujukan: `app/Http/Controllers/PendataanController.php:234-323`.
- [TERVERIFIKASI] Request revision hanya menerima status `Pending`, menyimpan catatan dan snapshot pada `revisi_pengajuan`, lalu status menjadi `Revisi`; pemohon dapat mengirim koreksi dengan kode dan token, yang mengubah usulan kembali ke `Pending`. Rujukan: `app/Http/Controllers/PendataanController.php:345-390`, `app/Http/Controllers/Publik/PelacakanPengajuanController.php:85-187`.
- [TERVERIFIKASI] Reject menerima `Pending` atau `Revisi`, menyimpan alasan/waktu/validator, mencabut token, mengosongkan `nik_aktif`, dan menonaktifkan akun pembuat. Tidak membuat data Penduduk. Rujukan: `app/Http/Controllers/PendataanController.php:404-455`.
- [TERVERIFIKASI] Keputusan menulis audit log dan notifikasi pemohon. Rujukan: `app/Http/Controllers/PendataanController.php:315-342`, `app/Http/Controllers/PendataanController.php:382-400`, `app/Http/Controllers/PendataanController.php:435-453`.

## Pelacakan dan token

[TERVERIFIKASI] Pencarian kode membuka status terbatas; token yang diberikan pemohon diverifikasi terhadap SHA-256 hash, expiry dan revoked timestamp. Detail usulan hanya dimuat setelah token valid. Rujukan: `app/Http/Controllers/Publik/PelacakanPengajuanController.php:29-83`.

## Sequence keputusan

```mermaid
sequenceDiagram
    participant W as Warga
    participant L as Laravel
    participant DB as Database
    participant K as Ketua RT
    W->>L: POST pengajuan
    L->>DB: INSERT pengajuan_pendataan + data_usulan
    L-->>W: Redirect dan token pelacakan
    K->>L: POST setujui / revisi / tolak
    L->>DB: Lock row dan transaksi keputusan
    alt Disetujui
        L->>DB: INSERT penduduk, update user dan pengajuan
    else Revisi
        L->>DB: Update status + insert riwayat revisi
    else Ditolak
        L->>DB: Update status, nonaktifkan user, cabut token
    end
```

Keterangan: model/tabel yang diubah pada approval disebutkan di `app/Http/Controllers/PendataanController.php:254-323`; tabel revisi pada keputusan ada di rentang `345-390`.

Selanjutnya: [Autentikasi dan otorisasi](06-autentikasi-dan-otorisasi.md).
