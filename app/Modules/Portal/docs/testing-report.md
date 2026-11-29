# Testing Report Modul Smart Portal Campus (`POR`)

FilkomHub, Project Phase 2. Disusun 29 November 2026 oleh pemilik modul `POR` berdasarkan rencana uji pada [test-plan.md](test-plan.md). Seluruh angka berasal dari eksekusi pengujian yang benar-benar dijalankan; bagian penerimaan memakai **simulasi UAT dengan data sintesis, bukan peserta nyata** atas izin dosen pengampu.

---

## 1. Ringkasan Eksekusi

| Aspek | Hasil | Kesimpulan |
| :--- | :--- | :--- |
| **Tes Otomatis PHPUnit (`Portal`)** | **75 tes lulus (494 assertions)**, 0 gagal, 0 dilewati | **Lulus** |
| **Suite Penuh Platform (`main` + perbaikan `DEF-POR-08`)** | **547 passed, 1 skipped (2893 assertions)** (`1 skipped` = tes opsional `ai-service` Advisor) | **Lulus** |
| **Gaya Kode (`vendor/bin/pint --test`)** | **322 files PASS**, 0 isu | **Lulus** |
| **Cakupan 25 Acceptance Criteria (`POR-AC`)** | **24 Pass**, **1 Sebagian** (`POR-AC-12.1`: fungsional Pass, beban ≤ 3s belum diukur), 0 Fail | **Lulus fungsional** |
| **Cakupan 39 Functional Requirement (`POR-F`)** | **39/39 terimplementasi & teruji** | **Lulus** |
| **Audit Visual & Aksesibilitas (Lighthouse)** | Accessibility **100/100**, Best Practices **100/100**, 0 error konsol/HTTP, 0 overflow mobile | **Lulus** |
| **UAT (Simulasi Data Sintesis)** | **Simulasi UAT dengan data sintesis, bukan peserta nyata:** U1 `10/10` berhasil (median `60,5 s`, SUS `74,2`); U3 `5/5` berhasil (median `9,7 s`, SUS `85,5`) | **Terpenuhi pada simulasi** |
| **Defect Log ([defect-log.md](defect-log.md))** | 8 defect (`DEF-POR-01` s.d. `DEF-POR-08`): 4 Major, 3 Minor, 1 Trivial — **8/8 Diverifikasi, 0 terbuka** | **Bersih** |

---

## 2. Hasil per Level Pengujian

### 2.1 Unit Test (`tests/Modules/Portal/Unit/` — 20 tes)

| Kelas Uji | Jumlah Tes | Cakupan Utama |
| :--- | :---: | :--- |
| `AudienceResolverTest` | 4 | Ekstrak prodi/angkatan NIM S1 & Pascasarjana, pencocokan audiens/departemen, lingkup penerbit, estimasi penerima (`5.217` mhs / `5.387` total) |
| `CalendarGridBuilderTest` | 2 | Pembentukan kisi kalender mingguan & bulanan Senin–Minggu |
| `FaqMatcherTest` | 2 | Maks 3 jawaban, normalisasi imbuhan Indonesia berpenjaga panjang akar, sinonim FILKOM |
| `GoogleCalendarUrlBuilderTest` | 2 | Pembentukan tautan acara reguler & sepanjang hari |
| `IcsBuilderTest` | 2 | Format `.ics` RFC 5545 reguler, sepanjang hari, & status dibatalkan |
| `NotificationChannelResolverTest` | 3 | Kanal `in_app`/`email` dan penguncian kategori wajib/penting |
| `ServiceReportAggregatorTest` | 1 | Agregasi KPI unit, SLA, rating, dan distribusi `service_type` tanpa PII |
| `TicketRouterTest` | 4 | Pengalihan Facility, routing prodi S1/S2/S3 & `Lainnya`, SLA melewati akhir pekan & libur multi-hari |
| `TicketStatePolicyTest` | 2 | Validasi transisi status, batas buka kembali `<= 7 hari`, rating sekali |
| `TopicRecommenderTest` | 3 | Rekomendasi maks 2 topik aktif dari teks bebas, mengecualikan `lainnya` & nonaktif |

### 2.2 Integrasi & Sistem (`tests/Modules/Portal/*Test.php` — 50 tes)

| Berkas Uji | Jumlah Tes | Cakupan Utama |
| :--- | :---: | :--- |
| `AnnouncementTest` | 4 | Targeting audiens, Wajib di atas, terjadwal, alur LO/LSO, lampiran privat & statistik baca |
| `CalendarTest` | 4 | Filter kategori, mode Daftar/Mingguan/Bulanan, `.ics`, pengingat H-1 idempoten, pembatalan |
| `ChatbotFaqTest` | 3 | Jawaban FAQ, feedback → prefill tiket, kandidat FAQ tak terjawab, saran `TopicRecommender` |
| `HelpdeskTicketTest` | 8 | Routing otomatis, pengalihan Facility (`T-09`), prodi S1/Pascasarjana, 29 topik & 4 unit HaloFILKOM, proses/pindah unit/rating/reopen, SLA & triase, filter antrean & sisip FAQ |
| `KnowledgeBaseTest` | 3 | Direktori 9 grup/24 FAQ & status WIB 13 unit, `FaqDetail` + PDF + anti-XSS, lookup cepat anti-enumerasi |
| `NotificationCenterTest` | 4 | Kotak masuk terpusat, idempotensi, isolasi pengguna, kunci preferensi, retry gagal SMTP 3× |
| `NotificationRequestedTest` | 4 | Integrasi event dari Facility & Advisor (`NotificationRequested`, `EscalationTicketRequested`) |
| `PortalRouteTest` | 10 | Akses `/portal` untuk seluruh 10 peran (`Role::ALL`) |
| `ServiceReportAndRetentionTest` | 5 | Laporan & CSV bebas PII untuk Admin Portal & **Pimpinan (`DEF-POR-08`)**, pembatasan unit staf, `403` mahasiswa, retensi 2 tahun (`POR-NF-15`), publikasi terjadwal |
| `SmartRoutingAndDeflectionTest` | 5 | Live deflection & peringatan tiket ganda, loop tertutup `converted_to_ticket_id`, SLA libur multi-hari, notifikasi koordinator/petugas unit & lampiran komentar, edit FAQ/prodi/anggota unit |

*(Ditambah `ModuleBoundaryTest` 2 tes untuk `portal` pada level platform yang memastikan nol impor lintas modul dan seluruh model memakai skema `portal.*`.)*

### 2.3 Uji Visual & Aksesibilitas

Pemeriksaan dilakukan melalui Chrome DevTools pada `http://localhost:8080` (14 skenario Mahasiswa & Admin Portal + verifikasi 12 tangkapan layar pada `app/Modules/Portal/docs/gambar/`):
- **Skor Lighthouse:** `/portal` (Desktop): Accessibility **100**, Best Practices **100**; `/portal/bantuan` (Mobile): Accessibility **100**, Best Practices **100**; `/portal/kelola/laporan` (Desktop): Accessibility **100**, Best Practices **100**.
- **Konsol & Jaringan:** 0 error konsol dan 0 error HTTP 4xx/5xx; 0 *horizontal overflow* pada lebar mobile.
- **Temuan UAT:** Ditemukan 3 judul kartu yang menampilkan `&amp;` secara literal (`DEF-POR-07`), sudah diperbaiki pada commit `8aad1c8` dan diverifikasi ulang via tangkapan layar terbaru `12-laporan-layanan.png`.

### 2.4 Acceptance Testing — Simulasi UAT dengan Data Sintesis

> **Catatan Wajib:** Hasil di bawah merupakan **simulasi UAT dengan data sintesis, bukan peserta nyata** (menggunakan model KLM pada `docs/uat-sintesis/hasil.md` atas izin dosen pengampu karena keterbatasan waktu).

| Tugas | Rujukan | Peserta Sintesis | Berhasil | Median Waktu | Terlama | Batas | Rata-rata SUS | Kriteria |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **U1** Ajukan tiket helpdesk KRS | `POR-NF-11` | 10 (4 maba, 6 mhs) | **10/10** | `60,5 s` | `135,0 s` | `180 s` | **74,2** | ≥ 9/10 berhasil & SUS ≥ 70: **Terpenuhi** |
| **U3** Temukan pengumuman Wajib & lampiran | `POR-AC-01.2` | 5 (2 maba, 3 mhs) | **5/5** | `9,7 s` | `9,9 s` | `60 s` | **85,5** | Semua berhasil ≤ 60 s: **Terpenuhi** |

---

## 3. Kesimpulan & Keterbatasan

Modul **Smart Portal Campus (`POR`)** dinyatakan **siap untuk integrasi dan demonstrasi Phase 2**: seluruh **75 tes modul Portal** dan **547 tes platform** lulus tanpa kegagalan, Pint bersih (`322 files`), seluruh 39 FR & 25 AC tercakup, dan 0 defect terbuka.

**Keterbatasan yang dicatat secara terbuka:**
1. Pengujian beban k6 (`POR-NF-01`, `POR-NF-02`, `POR-NF-14`), pemindaian keamanan OWASP ZAP (`POR-NF-10`), dan pengukuran cakupan kode PCOV (`POR-NF-13`) **belum diukur** secara langsung di server deployment.
2. UAT dilakukan sebagai **simulasi dengan data sintesis**, belum melibatkan peserta nyata.
3. Pengiriman email notifikasi diuji melalui `Mail::fake()` dan log lokal; SMTP sungguhan belum terpasang sebelum konfigurasi deployment final.
