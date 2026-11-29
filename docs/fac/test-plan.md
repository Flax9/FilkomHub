# Test plan Modul Smart Facility (FAC)

FilkomHub, Project Phase 2 (System Integration & Testing). Disusun 29 November 2026 oleh pemilik modul FAC.
Hasil pelaksanaan rencana ini ada di `docs/fac/testing-report.md`.

## 1. Tujuan

Memastikan modul FAC memenuhi 16 functional requirement (FAC-F), 51 acceptance criteria (FAC-AC), dan
11 non-functional requirement (FAC-NF) di dokumen Tahap 1, berjalan terintegrasi dengan Portal (notifikasi,
helpdesk) dan Core (SSO, peran), serta tidak ada double booking.

## 2. Ruang lingkup

| Termasuk | Tidak termasuk |
|---|---|
| FR Must: FAC-F-01 s.d. F-07, F-09, F-16 | Fitur di luar lingkup SRS 7.1: fasilitas pusat UB, pembayaran, IoT, aplikasi native, peminjaman alat, CCTV, check-in QR, AI |
| FR Should: F-08, F-12, F-13, F-15, F-19, F-20 | Modul Portal dan Advisor (diuji pemiliknya; FAC hanya menguji titik integrasinya) |
| FR Could: F-14 jadwal perawatan | Uji penetrasi menyeluruh (dilakukan bersama di tingkat platform, PLT-NF-07) |
| 51 AC dan 11 NFR FAC, standar platform PLT-NF-01 s.d. 10 yang berlaku untuk FAC | Ketersediaan bulanan 99,5% (FAC-NF-04): butuh pemantauan deployment jangka panjang |

## 3. Pendekatan dan level pengujian

Mengikuti Sommerville (2016): *development testing* (unit, komponen, sistem), *release testing*, dan
*user testing*.

| Level | Yang diuji | Alat | Lokasi |
|---|---|---|---|
| Unit | Logika murni: `RoomAvailabilityService`, `BookingRuleChecker`, `TimeSlot`, `RoomData`, perhitungan utilisasi | PHPUnit | `tests/Modules/Facility/*Test.php` |
| Integrasi | Layanan dengan PostgreSQL (transaksi, `lockForUpdate`, exclusion constraint), event `NotificationRequested` ke Portal (tersimpan, idempoten, lewat antrean), `AcademicSystem` ke `class_schedules`, penjadwal | PHPUnit + PostgreSQL + Redis | `tests/Modules/Facility`, `tests/Modules/Portal/NotificationRequestedTest.php` |
| Sistem | Alur Livewire per layar SCR-12 s.d. SCR-18, hak akses per peran, 403 tercatat | PHPUnit + Livewire | `BookingFlowTest`, `ApprovalQueueTest`, `RoomManagementTest`, dan lainnya |
| Sistem (antarmuka) | 105 skenario UI dan 7 pemeriksaan database dari sudut pengguna, di browser sungguhan | Playwright (Chromium) | `tests/Modules/Facility/Browser/uji-antarmuka.mjs`, buku uji `docs/fac/uji-antarmuka.md` |
| Konkurensi | Banyak proses bersamaan untuk ruang dan waktu yang sama | Proses PHP paralel, koneksi PostgreSQL terpisah | `tests/Modules/Facility/Concurrency/race.sh` |
| Kinerja | Halaman ketersediaan dan formulir booking pada 300 pengguna bersamaan | k6 | `tests/Modules/Facility/Kinerja/ketersediaan.js` |
| Aksesibilitas | WCAG 2.1 A dan AA, 360 dan 1280 px, gulir mendatar | axe-core lewat Playwright | `tests/Modules/Facility/Browser/aksesibilitas.mjs` |
| Penerimaan (UAT) | Tugas U2 dan U5 dari dokumen Tahap 1 F.6 | **Simulasi dengan data sintesis** (izin dosen pengampu) | `tests/UatSintesis/uat_sintesis.py`, hasil `docs/uat-sintesis/hasil.md` |
| Regresi integrasi | Setiap PR modul lain ke `main` | PHPUnit penuh + uji antarmuka FAC | Prosedur `docs/fac/panduan-integrasi.md` |

## 4. Test case dan ketertelusuran

| Artefak | Isi |
|---|---|
| `docs/fac/matriks-ac.md` | 51 AC FAC → tes PHPUnit → skenario uji antarmuka → status |
| `docs/fac/uji-antarmuka.md` | 105 skenario UI-FAC dan 7 DB-FAC dengan langkah, hasil yang diharapkan, hasil, bukti |
| `TESTING.md` | Inventaris berkas tes dan log pengujian per iterasi (T-LOG) |

## 5. Lingkungan

| Komponen | Pengujian lokal | Pengujian di deployment |
|---|---|---|
| Aplikasi | Docker Compose: PHP 8.3-FPM, Laravel 12, nginx, PostgreSQL 16, Redis, worker antrean, penjadwal, `ai-service` | Docker Compose yang sama di VPS DigitalOcean, `APP_DEBUG=false` |
| Basis data uji | `filkomhub_test` dengan `RefreshDatabase`; `CACHE_STORE=array`, `QUEUE_CONNECTION=sync` | Basis data produksi dengan data demo |
| Data | Seeder: 7 ruang, akun demo per peran, jadwal kuliah dummy, booking dan perawatan contoh | Seeder yang sama |
| Browser | Chromium 1248 (Playwright 1.65.1), lebar 1280 dan 360 px | Chrome/Edge terbaru |

## 6. Kriteria masuk dan keluar

| Kriteria | Isi |
|---|---|
| Masuk | Kode di branch `FAC` sinkron dengan `main`; migrasi dan seeder berjalan; Pint bersih |
| Keluar (lulus) | Semua tes PHPUnit lulus; setiap AC Must dan Should berstatus Teruji; uji antarmuka tanpa skenario Gagal; nol double booking; tidak ada defect Critical atau Major yang terbuka |
| Penangguhan | Bila lingkungan (Docker, basis data) tidak berjalan, atau defect Critical menghalangi alur booking |

## 7. NFR dan cara ukur

| NFR | Ukuran | Cara ukur |
|---|---|---|
| FAC-NF-01 Keamanan data | TLS ≥ 1.2; data pribadi dan log terenkripsi | Pemindaian TLS di deployment; inspeksi konfigurasi |
| FAC-NF-02 Efisiensi kinerja | P95 ≤ 2 detik halaman ketersediaan dan pengajuan | k6 |
| FAC-NF-03 Kapasitas | 300 pengguna bersamaan | k6 (`VUS=300`) |
| FAC-NF-04 Ketersediaan | ≥ 99,5% pukul 06.00–22.00 | Keterbatasan: butuh pemantauan bulanan |
| FAC-NF-05 Kompatibilitas dan kegunaan | 360–1920 px; WCAG 2.1 AA | axe-core, uji antarmuka di 360 px |
| FAC-NF-07 Integritas data | Nol double booking | `race.sh` + exclusion constraint + tes PHPUnit |
| FAC-NF-08 Akuntabilitas | Aksi penting tercatat (pelaku, waktu, aksi, objek) | Tes PHPUnit dan DB-FAC-01 s.d. 07 |
| FAC-NF-09 Kegunaan | ≤ 3 layar; ≥ 9/10 berhasil ≤ 3 menit; SUS ≥ 70 | UI-FAC-34; UAT U2 (sintesis) |
| FAC-NF-10 Interoperabilitas | Sinkron jadwal ≤ 1 jam; event idempoten | Tes penjadwal dan idempotensi |
| FAC-NF-11 Kemudahan analisis data | Riwayat tersimpan ≥ 2 tahun; laporan pimpinan hanya agregat | Inspeksi skema (tanpa penghapusan otomatis); UtilizationReportTest |
| FAC-NF-12 Keterpeliharaan | Tanpa akses tabel modul lain; cakupan logika bisnis ≥ 70% | `ModuleBoundaryTest`; cakupan kode bila PCOV tersedia |

## 8. Pengelolaan defect

Defect dicatat di `docs/fac/defect-log.md` dengan severity Critical, Major, Minor, Trivial dan priority
P1–P3. Status: Baru → Diperbaiki → Diverifikasi. Setiap perbaikan disertai tes regresi dan pengujian ulang.
Masalah lingkungan dan dokumen dicatat sebagai temuan (TMN) di `TESTING.md`.

## 9. Jadwal

| Waktu | Kegiatan |
|---|---|
| 28–29 Nov 2026 | Tes otomatis per iterasi I1–I6, pengecekan manual A–C, uji antarmuka (D) |
| 29 Nov 2026 | Uji integrasi dengan Portal dan Advisor di `main` (V1–V10), konkurensi, aksesibilitas, UAT sintesis |
| 29–30 Nov 2026 | Uji kinerja di deployment, laporan pengujian |
| 30 Nov 2026 pukul 15.00 | Pengumpulan Phase 2 |

## 10. Risiko dan keterbatasan

| Risiko | Mitigasi |
|---|---|
| Waktu Phase 2 sangat singkat | UAT memakai data sintesis berlabel jelas atas izin dosen pengampu |
| Laptop pengembang lambat (kode Windows di-*mount* ke Docker, satu permintaan ±2 detik) | Uji kinerja resmi di VPS Linux; hasil lokal dicatat sebagai baseline |
| Skrip uji antarmuka bergantung jam (hari Minggu, jam operasional) | Skenario disesuaikan dengan catatan buku uji; dicatat sebagai "lulus dengan catatan" |
| Data akademik dummy | Kontrak `AcademicSystem` siap diganti adapter sungguhan |
