# Laporan Pengujian Total 3 Fitur FilkomHub di Branch `main`

Laporan ini mendokumentasikan hasil pengujian menyeluruh (*total testing*) terhadap ketiga subsistem FilkomHub — **Smart Facility (`FAC`)**, **Smart Portal Campus (`POR`)**, dan **Smart Student Advisor (`ADV` + `ai-service`)** beserta **Core** — pada branch **`main`** GitHub setelah integrasi seluruh modul.

Seluruh angka pengujian otomatis, konkurensi, dan uji *End-to-End* (E2E) di bawah ini berasal dari eksekusi langsung terhadap kode `main`. Pengujian penerimaan pengguna (*User Acceptance Testing*) merujuk pada **simulasi UAT dengan data sintesis, bukan peserta nyata** atas izin dosen pengampu (`docs/uat-sintesis/hasil.md`).

---

## 1. Identitas & Lingkungan Uji

| Komponen | Keterangan |
| :--- | :--- |
| **Tanggal Uji** | 30 November 2026 |
| **Branch & Commit Uji** | `main` @ `42533cb` (*Merge pull request #13 from Flax9/feature/por*) |
| **Arsitektur & Runtime** | Laravel 12, Livewire 3, PHP 8.3-FPM, Tailwind CSS 3, Python 3.12 + FastAPI (`ai-service`) |
| **Basis Data & Cache** | PostgreSQL 16 (`filkomhub` development, `filkomhub_test` PHPUnit `RefreshDatabase`), Redis 7 |
| **Layanan Docker Aktif (7/7)** | `app`, `nginx` (`0.0.0.0:8080->80`), `postgres` (`healthy`), `redis`, `queue`, `scheduler`, `ai-service` (`healthy`, `8000/tcp`) |
| **Jadwal Otomatis (`schedule:list`)** | 8 perintah terdaftar (`portal:send-event-reminders`, `portal:check-ticket-sla`, `portal:prune-expired-tickets`, `portal:publish-scheduled-announcements`, `facility:sync-class-schedules`, `facility:expire-bookings`, `facility:send-reminders`, `advisor:sync-akademik`) |
| **Peramban Uji E2E** | Chrome / Chrome DevTools & Headless Chrome CDP, viewport desktop `1280×850` |

---

## 2. Ringkasan Eksekutif Pengujian Total

| Kategori Uji | Cakupan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- |
| **PHPUnit Full Suite** | `Core` + `FAC` + `POR` + `ADV` | **548 passed (2.906 assertions)**, 0 failed, **0 skipped** (`434,43 s`) | **PASS** |
| **Pytest `ai-service`** | Model risiko A, model karier B, API FastAPI | **92 passed, 2 skipped**, 1 warning (`14,32 s`) | **PASS** |
| **Gaya Kode (`Pint`)** | Seluruh berkas PHP (`vendor/bin/pint --test`) | **328 files PASS**, 0 isu | **PASS** |
| **Uji Konkurensi (`FAC-NF-07`)** | `race.sh 20 3` (20 pemesan + 2 admin serentak) | **1** disetujui / **19** ditolak; **0** pasangan booking bertumpuk | **PASS** |
| **E2E Lintas 3 Modul (Browser)** | `E2E-01` s.d. `E2E-06` di `http://localhost:8080` | **6/6 skenario PASS**, 0 Console/Runtime error, 12 bukti gambar | **PASS** |
| **UAT (`U1`–`U5`)** | **Simulasi UAT dengan data sintesis, bukan peserta nyata** | U1 `10/10` (SUS `74,2`), U2 `10/10` (`74,5`), U3 `5/5` (`85,5`), U4 `5/5` (`79,0`), U5 `3/3` (`84,2`) | **Terpenuhi pada simulasi** |

---

## 3. Hasil Pengujian Otomatis per Modul

### 3.1 Rincian Suite PHPUnit (`docker compose exec -T app php artisan test`)

| Ruang Lingkup | Perintah | Tes Lulus | Assertions | Durasi | Catatan |
| :--- | :--- | :---: | :---: | :---: | :--- |
| **Core & Kontrak Lintas Modul** | `php artisan test tests/Core` | **16** | 88 | `19,31 s` | `ContractCompatibilityTest` (3), `ModuleBoundaryTest` (6), `SsoLoginTest` (7) |
| **Smart Facility (`FAC`)** | `php artisan test tests/Modules/Facility` | **183** | 601 | `119,41 s` | Katalog, booking, persetujuan, pengingat, keamanan, kerusakan, perawatan, utilisasi |
| **Smart Portal Campus (`POR`)** | `php artisan test tests/Modules/Portal` | **75** | 498 | `54,46 s` | Pengumuman, kalender `.ics`, notifikasi & retry SMTP, helpdesk, FAQ/chatbot, laporan |
| **Smart Student Advisor (`ADV`)** | `php artisan test tests/Modules/Advisor` | **274** | 1.719 | `186,33 s` | Dasbor, rencana studi, bimbingan PA, portofolio, regulasi, early warning, paritas AI & `AiServiceIntegrationTest` |
| **Total Suite Penuh (`main`)** | `php artisan test` | **548** | **2.906** | `434,43 s` | **0 failed, 0 skipped** (layanan `ai-service` aktif sehingga tes integrasi AI ikut lulus) |

### 3.2 Layanan AI (`ai-service`) & Kualitas Kode
- **`docker compose exec -T ai-service pytest`:** **92 passed, 2 skipped, 1 warning** dalam `14,32 s`.
- **`docker compose exec -T app vendor/bin/pint --test`:** **PASS** pada **328 files**.
- **Batas Modul (`ModuleBoundaryTest`):** **6/6 PASS** — tidak ada modul yang melakukan `use` langsung ke kelas internal modul lain, dan seluruh model memakai skema PostgreSQL modulnya masing-masing (`portal`, `facility`, `advisor`).

---

## 4. Hasil Pengujian Integrasi & E2E Lintas 3 Fitur (`http://localhost:8080`)

Pengujian dijalankan langsung melalui peramban Chrome pada lingkungan Docker Compose penuh (`migrate:fresh --seed`), dengan pemantauan konsol JavaScript dan status HTTP.

| ID | Alur & Modul Terlibat | Akun Demo yang Diuji | Hasil Aktual yang Teramati | Status | Bukti |
| :--- | :--- | :--- | :--- | :---: | :--- |
| **E2E-01** | **SSO & Portal (`Core` → `POR`)** | Tamu → `Rani Putri Lestari` (Mahasiswa) | `/login` menampilkan panel *"Hari ini di FILKOM"* & tombol SSO UB. Setelah login, `/portal` menampilkan pengumuman **Wajib dibaca** di urutan teratas dan agenda kalender. Chatbot `/portal/bantuan` mengembalikan 3 jawaban FAQ; pengajuan tiket baru membuat **`TK-2611-7014`** berstatus **Diajukan** dengan auto-routing ke **LAY-01 (Layanan Akademik)**. | **PASS** | `01`, `02`, `03` |
| **E2E-02** | **Booking Ruang (`FAC`)** | `Rani Putri Lestari` | Booking ruang **A2.5 (Ruang Seminar)** untuk tanggal `2026-12-01` pukul `10:00–12:00` (*"Rapat Persiapan Demo E2E"*, 25 peserta) lolos keempat cek aturan dan tercatat dengan kode **`BK-2611-0006`** berstatus **Menunggu persetujuan** di `/facility/booking`. | **PASS** | `04` |
| **E2E-03** | **Persetujuan Admin → Notifikasi Penting (`FAC` → `POR`)** | `Sari Wulandari` (Admin Sarpras) → `Rani Putri Lestari` | Di `/facility/persetujuan`, admin menolak `BK-2611-0006` dengan alasan *"Ruang digunakan untuk jadwal praktikum tambahan"*. Antrean turun dari 2 menjadi 1. Di `/portal/notifikasi` milik Rani, notifikasi lintas modul dari **Facility** berlabel **Penting** tampil lengkap dengan alasan penolakan. | **PASS** | `05`, `06` |
| **E2E-04** | **Redirect Helpdesk ke Facility (`POR` → `FAC`)** | `Rani Putri Lestari` | Memilih kategori *Peminjaman ruang atau gedung* di `/portal/tiket/baru` menampilkan banner pengalihan dan menonaktifkan tombol *Kirim tiket* agar tidak terjadi tiket ganda. Tautan *Lanjut ke formulir Facility* mengarah ke `/facility/ruang?asal=helpdesk` dengan banner *"Diarahkan dari helpdesk"*. | **PASS** | `07` |
| **E2E-05** | **Advisor + AI Aktif + Bimbingan & ULT (`ADV` + `ai-service` → `POR`)** | `Rani Putri Lestari`, `Budi Santoso` (Dosen PA), `Dewi Anggraini` (Staf ULT) | `/advisor` dan `/advisor/rekomendasi` menampilkan lencana **`Sumber: AI`** aktif (risiko **Sedang 70%**, karier **Data/AI 55%, `career-b-v2`**). Detail mahasiswa bimbingan `Andi Saputra` (`/advisor/bimbingan/10`) menampilkan early warning (*IP semester rendah* & *Sisa masa studi hampir habis*) serta risiko **Sedang 88% (`Sumber: AI`)**. Halaman `/advisor/verifikasi-portofolio` untuk Staf ULT tampil normal (`Menunggu 1`). | **PASS** | `08`, `09`, `10` |
| **E2E-06** | **Laporan Pimpinan Lintas Modul (`FAC` + `POR`)** | `Prof. Wahyu Hidayat` (Pimpinan Fakultas) | `/facility/laporan` menampilkan utilisasi ruang agregat (`4,3% utilisasi`, 7 ruang, CSV/XLSX, tanpa PII). `/portal/kelola/laporan` menampilkan kinerja layanan helpdesk agregat (`Total tiket: 3`, `Kepatuhan SLA: 66,7%`, efektivitas KB/chatbot, tanpa PII, tombol Unduh CSV — memverifikasi perbaikan `DEF-POR-08` di `main`). | **PASS** | `11`, `12` |

**Pemantauan Konsol & Rute saat E2E:**
- **0 Console/Runtime error** pada seluruh alur rute aktual aplikasi.
- Ditemukan catatan perbedaan penamaan URL pada skenario uji terhadap rute aktual aplikasi: rute antrean persetujuan Facility adalah `/facility/persetujuan` (bukan `/facility/antrean`) dan rute verifikasi portofolio Staf ULT adalah `/advisor/verifikasi-portofolio` (bukan `/advisor/verifikasi`).
- Setelah container `app` di-build ulang oleh Docker Compose, container `nginx` perlu di-restart (`docker compose restart nginx`) agar tidak mengembalikan `502 Bad Gateway` akibat cache IP upstream lama.

### Tangkapan Layar Bukti Uji E2E (`docs/bukti-uji-total/`)

#### `01` Halaman Masuk & Panel Hari Ini di FILKOM (`E2E-01`)
![Login SSO](bukti-uji-total/01-e2e-login-sso.png)

#### `02` Beranda Portal Mahasiswa (`E2E-01`)
![Beranda Portal](bukti-uji-total/02-e2e-por-beranda.png)

#### `03` Tiket Saya & Auto-Routing Helpdesk `TK-2611-7014` (`E2E-01`)
![Tiket Helpdesk](bukti-uji-total/03-e2e-por-helpdesk-chatbot.png)

#### `04` Booking Ruang Facility `BK-2611-0006` (`E2E-02`)
![Booking Facility](bukti-uji-total/04-e2e-fac-booking.png)

#### `05` Antrean Persetujuan Admin Sarpras (`E2E-03`)
![Persetujuan Facility](bukti-uji-total/05-e2e-fac-antrean-admin.png)

#### `06` Notifikasi Lintas Modul Berlabel Penting di Portal (`E2E-03`)
![Notifikasi Lintas Modul](bukti-uji-total/06-e2e-por-notifikasi-lintas-modul.png)

#### `07` Pengalihan Helpdesk Portal ke Facility via `FacilityLinks` (`E2E-04`)
![Redirect Helpdesk ke Facility](bukti-uji-total/07-e2e-por-ke-fac-redirect.png)

#### `08` Rekomendasi Karier & Skill Gap Advisor dengan `Sumber: AI` Aktif (`E2E-05`)
![Rekomendasi AI Advisor](bukti-uji-total/08-e2e-adv-dasbor-ai.png)

#### `09` Detail Bimbingan Dosen PA & Early Warning Andi Saputra (`E2E-05`)
![Bimbingan Dosen PA](bukti-uji-total/09-e2e-adv-early-warning-pa.png)

#### `10` Antrean Verifikasi Portofolio Staf ULT (`E2E-05`)
![Verifikasi Portofolio Staf ULT](bukti-uji-total/10-e2e-adv-portofolio-regulasi.png)

#### `11` Laporan Utilisasi Ruang Pimpinan Fakultas (`E2E-06`)
![Laporan Utilisasi Facility](bukti-uji-total/11-e2e-pimpinan-laporan-fac.png)

#### `12` Laporan Kinerja Layanan Helpdesk Pimpinan Fakultas (`E2E-06`)
![Laporan Layanan Portal](bukti-uji-total/12-e2e-pimpinan-laporan-por.png)

---

## 5. Pengujian Non-Fungsional, UAT Sintesis, & Keterbatasan

### 5.1 Hasil Uji Konkurensi Riil (`FAC-NF-07`)
Dijalankan dengan `docker compose exec -T app sh tests/Modules/Facility/Concurrency/race.sh 20 3`:
- **Skenario A (20 pengajuan bersamaan ke ruang `F2.3` slot `2026-12-03 19.00–20.00`):** `berhasil=1 {"Disetujui":1}`, `ditolak={"BookingRejected":19}`.
- **Skenario B (2 admin menyetujui 2 pengajuan bentrok bersamaan di ruang `A2.5` slot `2026-12-04 10.00–12.00`):** Admin 1 berhasil `Disetujui` (`BK-2611-0006`, otomatis menolak `BK-2611-0007`, `1.190 ms`); Admin 2 ditolak dengan `BookingRejected: Booking ini sudah berstatus Ditolak. Muat ulang antrean.` (`564 ms`).
- **Verifikasi PostgreSQL:** `Pasangan booking Disetujui yang bertumpuk di seluruh database: 0`.

### 5.2 Simulasi UAT dengan Data Sintesis (`docs/uat-sintesis/hasil.md`)
> **Catatan Wajib:** Seluruh hasil di bawah ini merupakan **simulasi UAT dengan data sintesis, bukan peserta nyata** (menggunakan model Keystroke-Level Model / KLM dengan seed `20261130` atas izin dosen pengampu).

| Tugas | Modul | Rujukan | Peserta Sintesis | Berhasil | Median Waktu | Terlama | Batas | Rata-rata SUS | Kriteria |
| :--- | :---: | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **U1** Ajukan tiket helpdesk terkait KRS | `POR` | `POR-NF-11` | 10 | **10/10** | `60,5 s` | `135,0 s` | `180 s` | **74,2** | ≥ 9/10 berhasil & SUS ≥ 70: **terpenuhi** |
| **U2** Membooking ruang untuk 20 orang esok hari 13.00 | `FAC` | `FAC-NF-09` | 10 | **10/10** | `38,2 s` | `52,3 s` | `180 s` | **74,5** | ≥ 9/10 berhasil & SUS ≥ 70: **terpenuhi** |
| **U3** Temukan pengumuman Wajib & buka lampiran | `POR` | `POR-AC-01.2` | 5 | **5/5** | `9,7 s` | `9,9 s` | `60 s` | **85,5** | Semua berhasil: **terpenuhi** |
| **U4** Sebutkan syarat kelulusan belum terpenuhi dari dasbor | `ADV` | Bagian A §9 | 5 | **5/5** | `6,4 s` | `8,4 s` | `60 s` | **79,0** | Semua berhasil: **terpenuhi** |
| **U5** Setujui satu booking & tolak satu dengan alasan | `FAC` | `FAC-AC-04.3` | 3 | **3/3** | `17,9 s` | `19,4 s` | `180 s` | **84,2** | Tanpa kesalahan aksi: **terpenuhi** |

### 5.3 Ringkasan Keterbatasan (Butir yang Belum Diukur)
Sesuai aturan pelaporan jujur Phase 2, metrik yang tidak dijalankan pada sesi pengujian lokal ini dinyatakan **belum diukur**:
1. **Uji beban & latensi server (`k6`):** `PLT-NF-01` (`POR-NF-01` 200 pengguna, `FAC-NF-02/03` 300 pengguna, `ADV-NF-05` 500 pengguna), `POR-NF-02` (5.000 penerima notifikasi ≤ 5 menit), dan `POR-NF-14` (chatbot P95 ≤ 3 detik di bawah beban) — **belum diukur** di server deployment.
2. **Pemindaian keamanan otomatis (`OWASP ZAP`):** `PLT-NF-07` / `POR-NF-10` — **belum diukur**.
3. **Cakupan kode (`PCOV`):** Pengukuran persentase cakupan baris unit test logika bisnis ≥ 70% (`PLT-NF-09`) — **belum diukur** (ekstensi PCOV belum terpasang di image `app`).
4. **Ketersediaan & TLS Produksi:** `PLT-NF-02` (uptime ≥ 99,5%) dan `PLT-NF-05` (TLS ≥ 1.2) — **belum diukur** hingga deployment aktif dipantau.

---

## 6. Rekapitulasi Status Defect Lintas 3 Modul

| Modul | Sumber Defect Log | Total Defect | Status Rincian | Defect Terbuka |
| :--- | :--- | :---: | :--- | :--- |
| **Smart Facility (`FAC`)** | `docs/fac/defect-log.md` | 7 | `DEF-01` s.d. `DEF-07`: **7 Diverifikasi** | **0 terbuka** |
| **Smart Portal Campus (`POR`)** | `app/Modules/Portal/docs/defect-log.md` | 8 | `DEF-POR-01` s.d. `DEF-POR-08`: **8 Diverifikasi** | **0 terbuka** |
| **Smart Student Advisor (`ADV`)** | `app/Modules/Advisor/docs/defect-log.md` | 25 | **13 Verified**, **9 Fixed**, **3 Open** | **3 terbuka:** `DEF-ADV-007` (izin berkas CLI root), `DEF-ADV-009` (ekstensi GD di container tes), `DEF-ADV-025` (skill gap di detail Dosen PA) |

---

## 7. Kesimpulan Kesiapan Integrasi & Demo

Seluruh **3 fitur utama FilkomHub (`FAC`, `POR`, `ADV` + `ai-service`)** dan modul `Core` pada branch **`main`** (`42533cb`) dinyatakan **lulus pengujian total fungsional dan integrasi**:
- **548/548 tes PHPUnit (2.906 assertions)** dan **92/92 tes aktif Pytest `ai-service`** lulus tanpa kegagalan maupun *skip* di PHPUnit.
- **328 berkas PHP** lolos pemeriksaan gaya kode Laravel Pint, dan batas modul (`ModuleBoundaryTest`) bersih.
- Pengujian konkurensi PostgreSQL (`race.sh`) memastikan **0 double booking**, dan **6/6 alur E2E lintas modul** berjalan mulus di peramban dengan **0 Console/Runtime error**.
- Setelah pengujian E2E selesai, basis data development telah di-reset bersih (`migrate:fresh --seed`) sehingga siap digunakan untuk latihan maupun presentasi demo Phase 2.
