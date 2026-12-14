# Daftar Perbaikan Audit

| ID | Prioritas | Status | Laporan | Catatan |
|---|---|---|---|---|
| T6-3 | P0 | Sebagian | `docs/audit/fix-T6-3.md` | Backup/restore terenkripsi, test sintetis, dan uji Compose disposable lulus; retensi, salinan off-host, jadwal, dan staging deployment belum dibuktikan. |
| T4-1 | P1 | Sebagian | `docs/audit/fix-T4-1.md` | Guard rasio crop SIM dan test regresi lulus; full FastAPI suite terblokir syntax error pre-existing dan smoke model nyata belum dijalankan. |
| T4-2 | P1 | Sebagian | `docs/audit/fix-T4-2.md` | `PADDLE_REC_MODEL` dapat diatur dengan default tetap; model notebook dan smoke nyata belum diverifikasi. |
| T4-4/T6-1/T6-4 | P1 | Sebagian | `docs/audit/fix-T4-4.md` | Dokumentasi disamakan ke satu worker; pengukuran RAM/CPU, resource limit, dan restart policy belum diverifikasi. |
| T6-2 | P1 | Selesai | `docs/audit/fix-T6-2.md` | Password database wajib berasal dari environment eksternal dan konsisten di seluruh service; Compose tervalidasi dengan placeholder sintetis. |
| T3-1 | P1 | Sebagian | `docs/audit/fix-T3-1.md` | Cleanup TTL 24 jam dan scheduler harian ditambahkan; test relevan lulus, full Laravel suite timeout. |
| T1-1 | P2 | Sebagian | `docs/audit/fix-T1-1.md` | Pemetaan `DataUsulan` dipusatkan pada service bersama; test unit dan test fitur terkait sudah lulus, laporan perlu disegarkan dari status koneksi sebelumnya. |
| T3-2 | P2 | Selesai | `docs/audit/fix-T3-2.md` | Semua sel CSV pada `ExportService` disanitasi; test ekspor lulus 8 test dan 36 assertion. |
