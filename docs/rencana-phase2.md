# Rencana Project Phase 2 FilkomHub (lintas modul FAC, POR, ADV)

Draf, 29 November 2026, disusun ketua dev. Status: **untuk dibahas tim**.

Sumber acuan: dokumen gabungan Tahap 1–4 (`RPL-B-Project Phase-1-FilkomHub-2646000256.pdf`), terutama
Bagian B bab 3 (68 FR), bab 4 (10 standar platform dan 36 NFR), bab 7.1 (MoSCoW), 7.2 (rencana sprint),
Bagian C (121 AC: 25 POR, 51 FAC, 45 ADV), dan F.6 (rencana user testing).

Rencana per modul tetap dipegang pemiliknya:

| Modul | Pemilik | Branch | Rencana rinci |
|---|---|---|---|
| FAC Smart Facility | M. Ahsanul Furqon A. (ketua dev) | `FAC` | `docs/fac/rencana-phase2-FAC.md` |
| POR Smart Portal Campus | Jildan Adam Zein | `feature/por` | Belum ada, perlu dibuat (bagian 8) |
| ADV Smart Student Advisor | Rahmattun Illaihiyah | `feature/adv` (fork `Rahmat14032003/filkomhub`) | `app/Modules/Advisor/HANDOFF.md` bagian 6 |

## 1. Target Phase 2

Working software yang terintegrasi, teruji, kualitasnya terukur, dan siap dipresentasikan. Deliverable:

| # | Deliverable | Bentuk di repo | Penanggung jawab |
|---|---|---|---|
| 1 | Integrated working software | `main` berisi FAC, POR, ADV, dan `ai-service` | Semua; integrasi oleh ketua dev |
| 2 | Updated source code | Riwayat PR ke `main` | Semua |
| 3 | Test plan | Satu per modul, ditambah bagian platform di dokumen ini | Pemilik modul |
| 4 | Test cases | FAC `docs/fac/matriks-ac.md` + `uji-antarmuka.md`; ADV `app/Modules/Advisor/docs/test-cases.md`; POR belum ada | Pemilik modul |
| 5 | Testing report | Satu per modul dan satu ringkasan platform | Pemilik modul; ringkasan oleh ketua dev |
| 6 | Defect log | FAC `docs/fac/defect-log.md`; ADV `app/Modules/Advisor/docs/defect-log.md`; POR belum ada | Pemilik modul |
| 7 | Software quality evaluation (ISO/IEC 25010) | `docs/quality-evaluation.md` (satu berkas, bagian per modul) | Ketua dev mengoordinasi |
| 8 | Deployment | URL atau akses demo | Ketua dev (perlu keputusan, bagian 10) |
| 9 | User manual | Satu bagian per modul | Pemilik modul |
| 10 | Technical documentation | `docs/ARCHITECTURE.md`, README, dokumen per modul | Ketua dev + pemilik modul |

## 2. Posisi per 29 November 2026

Ketiga modul sudah di `main` (PR #1 FAC, #2 POR, #3, #5, #6 dokumen FAC, #4 ADV), ditambah revisi
pasca-integrasi PR #7 ADV dan PR #8 POR. Seluruh suite PHPUnit **548 tes lulus** (Facility 183, Advisor 274,
Portal 75, Core 16); pytest `ai-service` 92 lulus, 2 dilewati; uji antarmuka FAC 112/112 (T-LOG-29).

| Hal | FAC | POR | ADV |
|---|---|---|---|
| FR selesai | 16/16 | Diklaim lengkap Tahap 1–4 (commit `dff8458`); **belum ada pemetaan FR** | 11/13 (belum F-07 eskalasi, F-11 PDF) |
| Tes PHPUnit | 183 | 75 | 274 (+ pytest 92) |
| Test case / matriks AC | 51 AC: 48 Teruji, 2 Sebagian (Langkah 2), 1 Langkah 4 | Belum ada | 177 TC: 166 Pass, 1 Fail, 8 Not Run, 2 tanpa status |
| Uji antarmuka/peramban | 112 skenario lulus di `main` | Belum ada | Ada sebelum merge; lintas modul di `main` belum |
| Defect log | DEF-01 s.d. 05, semua Diverifikasi | Belum ada | 25 defect: 13 Verified, 9 Fixed, 3 Open (DEF-ADV-007, 009, 025) |
| Tugas dari integrasi | – | T-09, T-13 **selesai** (PR #8) | A-1 s.d. A-4 **selesai** (PR #7) |

## 3. Kesesuaian dengan MoSCoW (PDF 7.1)

| Modul | Must | Should | Could |
|---|---|---|---|
| FAC | F-01 s.d. F-07, F-09, F-16: **selesai** | F-08, F-12, F-13, F-15, F-19, F-20: **selesai** (F-20 sisi Portal menunggu T-09) | F-14: **selesai** |
| ADV | F-01, F-02, F-03, F-04, F-09, F-13: **selesai** | F-05, F-06, F-08, F-10, F-12: selesai; **F-07 eskalasi belum** | **F-11 PDF belum** |
| POR | F-01, 02, 03, 05, 13, 14, 15, 18, 19, 20, 21, 22, 24, 25, 28, 36, 37: **perlu diverifikasi pemilik POR** | F-04, 06, 07, 09, 10, 16, 17, 26, 27, 29, 30, 31, 33, 35, 38, 39: perlu diverifikasi | F-08, 11, 12, 23, 32, 34: perlu diverifikasi |

Dari daftar komponen POR (pengumuman, kalender dan `.ics`, pusat notifikasi dan preferensi, tiket,
triase, routing dan FAQ, chatbot, laporan layanan), cakupan POR tampak luas. Yang belum ada adalah
**bukti per FR/AC**.

Rencana sprint di PDF 7.2 sudah terlampaui untuk FAC (Sprint 1–4 selesai). ADV Sprint 3 belum lengkap
(F-07). Ketergantungan "ADV-F-07 butuh antarmuka tiket POR" sekarang bisa dikerjakan karena POR sudah
di `main`, dan kontrak `EscalationTicketRequested` sudah ada di Core.

## 4. Langkah 2: Software testing

### 4.1 Standar platform yang wajib diukur semua modul (PDF 4.1)

| Standar | Ukuran | NFR modul | Alat | Pelaksana |
|---|---|---|---|---|
| PLT-NF-01 Kinerja | P95 ≤ 2 detik | POR-NF-01 (200 pengguna), FAC-NF-02/03 (300), ADV-NF-01/05 (500 masa KRS; AI ≤ 5 detik) | k6 | Satu skrip k6 bersama, skenario per modul |
| PLT-NF-03 Autentikasi | Sesi SSO wajib; habis setelah 30 menit tidak aktif | POR-NF-06, ADV-NF-02 | Tes fungsional | `SESSION_LIFETIME=30` sudah di `.env.example`; perlu satu tes di Core |
| PLT-NF-04 Otorisasi | 403 dan dicatat | POR-NF-07, FAC-F-16, ADV-NF-02 | PHPUnit | Pemilik modul; pencatatan 403 lintas modul = T-08 |
| PLT-NF-05 Keamanan data | TLS ≥ 1.2; data pribadi dan lampiran terenkripsi | POR-NF-08, FAC-NF-01, ADV-NF-02 | Pemindaian TLS, inspeksi | Langkah 4; bergantung deployment |
| PLT-NF-06 Audit | Pelaku, waktu, aksi, objek; ≥ 1 tahun | POR-NF-09, FAC-NF-08, ADV-NF-06 | Inspeksi log | Pemilik modul |
| PLT-NF-07 Keamanan masukan | Nol injeksi dan XSS | POR-NF-10, berlaku FAC dan ADV | OWASP ZAP | Satu pemindaian untuk seluruh aplikasi, ketua dev |
| PLT-NF-08 Aksesibilitas | WCAG 2.1 AA; 360–1920 px | POR-NF-12, FAC-NF-05, ADV-NF-08 | axe (lewat Playwright) dan Lighthouse | Pemilik modul, skrip bersama |
| PLT-NF-09 Keterpeliharaan | Tanpa akses tabel modul lain; cakupan unit test logika bisnis ≥ 70% | POR-NF-13, FAC-NF-12, ADV-NF-09 | `ModuleBoundaryTest`, PCOV | PCOV perlu ditambah ke `Dockerfile` (berkas bersama, ketua dev) |
| PLT-NF-10 Keandalan notifikasi | Kunci idempotensi sama, notifikasi tidak ganda | POR-NF-05, FAC-NF-10, ADV-NF-10 | PHPUnit | Sudah teruji di FAC dan Portal |
| PLT-NF-02 Ketersediaan | ≥ 99,5% pukul 06.00–22.00 | POR-NF-04, FAC-NF-04, ADV-NF-03 | Pemantauan uptime | Hanya bisa diklaim bila ada deployment yang dipantau |

### 4.2 Pengujian khusus per modul

| Modul | Pengujian | Rujukan |
|---|---|---|
| FAC | Konkurensi dua koneksi sungguhan (nol double booking) | FAC-AC-02.4, FAC-NF-07 |
| FAC | Retensi riwayat booking dan laporan kerusakan ≥ 2 tahun; laporan pimpinan hanya agregat | FAC-NF-11 |
| POR | 5.000 penerima masuk pusat notifikasi ≤ 5 menit sambil P95 peminjaman FAC tetap ≤ 2 detik | POR-NF-02 (uji beban gabungan dengan FAC) |
| POR | Simulasi kegagalan SMTP: notifikasi berakhir terkirim atau gagal, email diulang hingga 3 kali | POR-NF-05, POR-F-17 |
| POR | Chatbot P95 ≤ 3 detik | POR-NF-14 |
| POR | Retensi tiket 2 tahun | POR-NF-15 |
| ADV | Auto-save draf rencana studi ≤ 10 detik dan pemulihan setelah koneksi putus | ADV-NF-04 |
| ADV | AI mati atau gagal: dasbor, validasi, verifikasi, dan eskalasi tetap jalan | ADV-NF-07 (sudah ada fallback dan tes) |
| ADV | Sinkron data akademik minimal harian | ADV-NF-10 |

### 4.3 Uji antarmuka lintas modul

Uji antarmuka FAC (`tests/Modules/Facility/Browser/uji-antarmuka.mjs`, 112 skenario) menjadi uji
regresi setiap kali ada PR ke `main`. POR dan ADV menulis skrip serupa untuk alur utamanya, lalu
ketiganya digabung menjadi satu putaran regresi platform.

Wajib sebelum uji antarmuka: `npm run build` dari host bila ada view yang berubah (T-06).

### 4.4 User acceptance testing (PDF F.6)

Satu sesi gabungan supaya peserta tidak direkrut tiga kali:

| ID | Peserta | Tugas | Kriteria | Modul |
|---|---|---|---|---|
| U1 | 10 mahasiswa termasuk mahasiswa baru | Mengajukan tiket helpdesk terkait KRS | ≥ 9/10 berhasil ≤ 3 menit; SUS ≥ 70 | POR (POR-NF-11) |
| U2 | 7 mahasiswa dan 3 dosen | Membooking ruang untuk 20 orang esok hari pukul 13.00 | ≥ 9/10 berhasil ≤ 3 menit dan ≤ 3 layar; SUS ≥ 70 | FAC (FAC-NF-09) |
| U3 | 5 mahasiswa | Menemukan pengumuman Wajib dan membuka lampirannya | Semua menemukan tanpa gulir lebih dari satu layar | POR (POR-AC-01.2) |
| U4 | 5 mahasiswa | Menyebutkan syarat kelulusan yang belum terpenuhi dari dasbor | Terjawab tanpa membuka menu lain | ADV |
| U5 | 3 admin atau petugas | Menyetujui satu booking dan menolak satu dengan alasan | Tanpa kesalahan aksi; alasan selalu terisi | FAC (FAC-AC-04.3) |

Peserta minimal: 10 mahasiswa (U1; sebagian juga U2–U4), 3 dosen (U2), 3 admin atau petugas (U5).
Syarat: perbaikan T-09, T-13, dan A-1 s.d. A-4 sudah masuk `main`, dan data demo siap.

### 4.5 Keluaran Langkah 2

| Keluaran | FAC | POR | ADV |
|---|---|---|---|
| Test plan | `docs/fac/test-plan.md` | Perlu dibuat | Perlu dibuat (atau bagian di `test-cases.md`) |
| Test cases | Ada (`matriks-ac.md`, `uji-antarmuka.md`) | Perlu dibuat (25 AC POR) | Ada (177 TC) |
| Testing report | `docs/fac/testing-report.md` | Perlu dibuat | Perlu dibuat |
| Ringkasan platform | `docs/testing-report.md` (ketua dev) | | |

## 5. Langkah 3: Defect management dan refinement

| Aturan | Isi |
|---|---|
| Tempat kerja | Branch modul masing-masing, **tanpa branch baru**; PR ke `main` |
| Defect log | Satu per modul. POR membuat `defect-log.md` |
| Skala severity | FAC memakai Critical/Major/Minor/Trivial + P1–P3; ADV memakai High/Medium/Low. **Perlu disamakan** (bagian 10) |
| Setiap perbaikan | Tes regresi, Pint, `ModuleBoundaryTest` hijau |
| Sebelum merge ke `main` | Ketua dev menjalankan PHPUnit penuh dan uji antarmuka regresi |
| Perubahan berkas bersama | Dicatat di PR; yang berisiko konflik masuk catatan tertunda |

Sisa pekerjaan yang sudah diketahui:

| ID | Pekerjaan | Pemilik |
|---|---|---|
| T-09 | Helpdesk Portal memakai `FacilityLinks` (FAC-AC-02.7, POR-F-38) | POR |
| T-13 | Penting hanya lewat warna; titik tengah; `PortalSeeder` di `DatabaseSeeder` | POR |
| A-1 s.d. A-4 | Kunci penjadwal; pengurus organisasi = mahasiswa; halaman awal staf; uji peramban | ADV |
| ADV-F-07, ADV-F-11, DEF-ADV-025 | Eskalasi, ringkasan PDF, skill gap untuk Dosen PA | ADV |
| T-01 | Kalender Portal mengisi kotak "kegiatan terdekat" di halaman masuk (`UpcomingEventProvider`) | POR |
| T-03, T-05, T-06, T-07, T-08, T-10, T-11 | Berkas bersama (README, komponen tombol, `node_modules`, badge menu, log 403 lintas modul, ARCHITECTURE, `.scroll-x`) | Ketua dev |
| Penomoran NFR FAC | Lihat bagian 9 | Ketua dev |

## 6. Langkah 4: Software quality evaluation (ISO/IEC 25010)

Satu berkas `docs/quality-evaluation.md` dengan baris per standar platform (bagian 4.1) dan kolom per
modul: ukuran, cara ukur, hasil, lulus atau tidak. Butir yang hanya bisa diukur di deployment
(PLT-NF-02 ketersediaan, PLT-NF-05 TLS) dilaporkan sebagai keterbatasan bila deployment tidak dipantau.

Butir yang memerlukan keputusan teknis:

| Butir | Pilihan |
|---|---|
| Enkripsi data pribadi saat disimpan (PLT-NF-05) | Cast `encrypted` Laravel untuk kolom pribadi; lampiran ADV sudah terenkripsi, foto kerusakan FAC belum (KD-09) |
| Cakupan kode ≥ 70% | Butuh PCOV di image `app` |

## 7. Langkah 5: Deployment dan dokumentasi

| Pekerjaan | Pemilik |
|---|---|
| Deployment Docker Compose (termasuk `ai-service`) ke target yang disepakati; `APP_DEBUG=false`; SMTP sungguhan untuk email notifikasi | Ketua dev |
| User manual per peran, satu bagian per modul, dengan tangkapan layar | Pemilik modul |
| `docs/ARCHITECTURE.md`: kontrak antarmodul (`FacilityLinks`, `RoomSnapshotProvider`, `UpcomingEventProvider`, `AcademicRecords`, event), penjadwal, `ai-service` (T-10) | Ketua dev, masukan pemilik modul |
| README dan CONTRIBUTING: aturan branch terbaru, cara menjalankan, akun demo (T-03) | Ketua dev |
| Skrip demo presentasi lintas modul | Semua |

Usulan alur demo lintas modul:

1. Mahasiswa masuk, melihat pengumuman di beranda Portal (POR).
2. Mahasiswa membooking ruang, lalu notifikasi muncul di Portal (FAC ke POR).
3. Admin menolak booking lain, lalu pemesan menerima notifikasi Penting di aplikasi dan email (FAC, POR).
4. Mahasiswa membuka dasbor studi dan rekomendasi AI; early warning untuk mahasiswa berisiko (ADV ke POR).
5. Helpdesk "Peminjaman ruang" membuka formulir Facility tanpa tiket (POR ke FAC, setelah T-09).
6. Pimpinan melihat laporan utilisasi dan laporan layanan helpdesk (FAC, POR).

## 8. Integrasi lanjutan dan jadwal usulan

Prosedur setiap PR ke `main` mengikuti `docs/fac/panduan-integrasi.md`: periksa konflik
(`git merge-tree`), gabungkan lokal dalam *detached HEAD*, PHPUnit, Pint, build aset, uji antarmuka,
lalu merge lewat GitHub.

Jadwal di bawah masih usulan dan perlu disesuaikan dengan tenggat dari dosen:

| Minggu | POR | FAC | ADV | Bersama |
|---|---|---|---|---|
| 1 | Sinkron `main`; T-09, T-13; buat rencana POR, matriks 25 AC, defect log | Test plan; konkurensi; perbaiki penomoran NFR | Sinkron `main`; A-1 s.d. A-3 | Sepakati skala severity dan target deployment |
| 2 | Uji antarmuka POR; uji SMTP gagal; chatbot P95 | k6; axe; testing report | F-07 eskalasi (memakai tiket POR); A-4; DEF-ADV-025 | PCOV; skrip k6 bersama; OWASP ZAP |
| 3 | Perbaikan defect | Perbaikan defect | F-11 bila sempat; perbaikan defect | UAT gabungan U1–U5 |
| 4 | User manual POR | User manual FAC | User manual ADV | Deployment; quality evaluation; ARCHITECTURE; latihan demo |

## 9. Temuan saat menyusun rencana

| No | Temuan | Tindak lanjut |
|---|---|---|
| 1 | Penomoran NFR FAC di kode dan dokumen FAC bergeser satu nomor dari SRS final. SRS: **NF-09 kegunaan**, **NF-10 interoperabilitas**, **NF-11 kemudahan analisis data**. Kode dan dokumen FAC memakai NF-10 untuk kegunaan (≤ 3 layar) dan NF-11 untuk interoperabilitas (sinkron jadwal, idempotensi). Contoh: `FacilityServiceProvider.php:81`, `BookingReminderService.php`, `stepper.blade.php`, `BookingFlowTest`, `uji-antarmuka.md` (UI-FAC-34, 67), `TESTING.md` | Ketua dev menyesuaikan label di komentar, tes, dan dokumen FAC (tanpa mengubah perilaku) |
| 2 | FAC-NF-11 versi SRS (retensi riwayat ≥ 2 tahun, laporan pimpinan hanya agregat) belum ada di rencana FAC Langkah 4 | Ditambahkan ke pengujian FAC (bagian 4.2) |
| 3 | PLT-NF-07 (OWASP ZAP) belum ada di rencana FAC | Ditambahkan sebagai pengujian bersama (bagian 4.1) |
| 4 | `NotificationRequested.php` (berkas bersama) juga merujuk FAC-NF-11 untuk idempotensi | Ikut disesuaikan bersama nomor 1, setelah dikabarkan ke tim |
| 5 | POR belum punya rencana, test case, dan defect log tertulis | Diminta di minggu 1 |

## 10. Keputusan yang dibutuhkan dari tim

| No | Keputusan | Pilihan |
|---|---|---|
| 1 | Target deployment | VPS / cloud / demo lokal dengan Docker (menentukan PLT-NF-02 dan PLT-NF-05) |
| 2 | Skala severity defect | Pakai skala FAC (Critical/Major/Minor/Trivial + P1–P3) / skala ADV (High/Medium/Low) / dipetakan |
| 3 | Tenggat Phase 2 dan jadwal presentasi | Menentukan jadwal bagian 8 |
| 4 | UAT gabungan | Satu sesi untuk tiga modul (disarankan) / per modul |
| 5 | Lingkup ADV-F-11 (Could) | Dikerjakan / dicatat sebagai sisa backlog |
| 6 | Testing report dan quality evaluation | Satu berkas platform dengan bagian per modul (disarankan) / berkas terpisah per modul |
