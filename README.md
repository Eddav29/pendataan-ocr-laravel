# Pendataan Warga RT 07

Laravel application for resident registration and validation workflows.

## Konvensi endpoint JSON internal

Endpoint JSON aplikasi bersifat internal, menggunakan sesi login dan perlindungan CSRF, serta bukan API publik. Dokumentasi OpenAPI lokal dibuat dengan Scramble; jangan menambahkan autentikasi Bearer atau JWT.

- Validasi input menggunakan Form Request.
- Respons memakai `JsonResource`, `ResourceCollection`, atau bentuk respons yang dinyatakan jelas.
- Ringkasan operasi berbahasa Indonesia dan mencantumkan kode requirement.
- Dokumentasikan respons galat yang tidak dapat disimpulkan otomatis.
- Gunakan tag `OCR`, `DataTables`, atau `Keamanan` sesuai kelompok endpoint.
- Jangan memasukkan data pribadi nyata ke contoh; NIK ditampilkan dalam bentuk masking atau memakai nilai rekaan.

Dokumentasi API tersedia di `/docs/api` dan `/docs/api.json` hanya pada lingkungan lokal dan pengujian.
