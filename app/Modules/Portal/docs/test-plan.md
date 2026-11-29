# Test Plan Modul Smart Portal Campus (`POR`)

FilkomHub, Project Phase 2 (System Integration & Testing). Disusun 29 November 2026 oleh pemilik modul `POR` (Jildan Adam Zein) berdasarkan dokumen acuan `RPL-B-04-Smart Campus-2646000107.pdf` dan `docs/rencana-phase2.md`. Hasil pelaksanaan pengujian dirangkum pada [testing-report.md](testing-report.md).

---

## 1. Ruang Lingkup

| Termasuk | Tidak Termasuk |
| :--- | :--- |
| **39 Functional Requirement (`POR-F-01` s.d. `POR-F-39`):** 17 Must Have, 16 Should Have, 6 Could Have (pengumuman tertarget, kalender & `.ics`/Google Calendar, pusat notifikasi & preferensi, helpdesk tiket + auto-routing + SLA, chatbot FAQ + basis pengetahuan, rating & laporan layanan bebas PII, administrasi penerbit/LO-LSO) | **Won't Have (SRS 9.1):** chatbot generatif berbasis LLM, aplikasi mobile native & push notification OS, notifikasi WhatsApp/SMS, live chat langsung, dan integrasi helpdesk tingkat universitas |
| **25 Acceptance Criteria (`POR-AC-01.1` s.d. `POR-AC-15.1`)** pada SRS Bagian 8.2 | Modul `Facility` (`FAC`) dan `Advisor` (`ADV`) yang diuji oleh pemilik masing-masing (POR hanya menguji titik kontrak integrasinya) |
| **15 Non-Functional Requirement (`POR-NF-01` s.d. `POR-NF-15`)** dan kepatuhan standar platform `PLT-NF-01` s.d. `PLT-NF-10` | Uji penetrasi eksternal menyeluruh (`PLT-NF-07` OWASP ZAP tingkat platform) |

---

## 2. Pendekatan & Level Pengujian

| Level Uji | Objek yang Diuji | Alat | Lokasi |
| :--- | :--- | :--- | :--- |
| **Unit** | Logika domain murni tanpa DB: `AudienceResolver`, `NotificationChannelResolver`, `IcsBuilder`, `CalendarGridBuilder`, `GoogleCalendarUrlBuilder`, `FaqMatcher`, `TopicRecommender`, `TicketRouter`, `TicketStatePolicy`, `ServiceReportAggregator` | PHPUnit 11.5 | `tests/Modules/Portal/Unit/*Test.php` |
| **Integrasi** | Interaksi layanan Portal dengan PostgreSQL (`portal.*`), kontrak `NotificationRequested`, `EscalationTicketRequested`, `FacilityLinks`, antrean job `DeliverNotificationEmailJob`, serta 4 perintah terjadwal Artisan | PHPUnit + PostgreSQL 16 + Redis | `tests/Modules/Portal/*Test.php` |
| **Sistem** | Alur UI Livewire lengkap per peran (`Dashboard`, `Calendar`, `HelpCenter`, `KnowledgeBaseIndex`, `FaqDetail`, `TicketCreate`, `TicketList`, `TicketDetail`, `TicketQueue`, `TicketTriage`, `AnnouncementManager`, `RoutingAndFaqAdmin`, `ServiceReport`), validasi input, dan otorisasi RBAC (`403` / `404`) | PHPUnit + Livewire 3 | `tests/Modules/Portal/*Test.php` |
| **Visual & Aksesibilitas** | Tampilan Desktop (`1280px`) & Mobile (`360px`–`500px`), konsol browser, status HTTP, serta audit WCAG 2.1 AA | Chrome DevTools + Lighthouse | `http://localhost:8080` |
| **Acceptance (UAT)** | Skenario U1 (ajukan tiket KRS) dan U3 (temukan pengumuman Wajib & unduh lampiran) | **Simulasi UAT dengan data sintesis, bukan peserta nyata** (atas izin dosen pengampu) | `tests/UatSintesis/uat_sintesis.py`, hasil di `docs/uat-sintesis/hasil.md` |

---

## 3. Lingkungan Pengujian

| Komponen | Spesifikasi |
| :--- | :--- |
| **Runtime & Framework** | Docker Compose lokal: PHP `8.3.37`, Laravel 12, Livewire 3, Nginx, PostgreSQL 16, Redis, Queue Worker |
| **Basis Data Uji** | PostgreSQL `filkomhub_test` dengan `RefreshDatabase` (migrasi bersih tiap kelas tes); `QUEUE_CONNECTION=sync`, `Mail::fake()`, `Storage::fake('local')` |
| **Data Demo** | `RoleSeeder`, `UserSeeder`, `FacilitySeeder`, `PortalSeeder` (13 unit layanan, 34 topik bantuan, 24 FAQ di 9 grup, 5 pengumuman, 5 kegiatan, 3 tiket contoh), `AdvisorSeeder` |

---

## 4. Kriteria Lulus (Exit Criteria)

1. Seluruh suite tes PHPUnit (`php artisan test`) lulus tanpa ada tes yang gagal (0 failed), termasuk seluruh **75 tes modul Portal** dan `ModuleBoundaryTest`.
2. Seluruh 25 Acceptance Criteria (`POR-AC-01.1` s.d. `POR-AC-15.1`) memiliki pemetaan test case pada [test-cases.md](test-cases.md).
3. Pemeriksaan gaya kode `vendor/bin/pint --test` lulus tanpa kesalahan.
4. Tidak ada defect berstatus terbuka dengan tingkat severity **Critical** atau **Major** pada [defect-log.md](defect-log.md).

---

## 5. NFR yang Diukur (`POR-NF-01` s.d. `POR-NF-15` & `PLT-NF`)

| ID NFR | Standar Platform | Target | Cara Ukur | Status Pengukuran |
| :--- | :--- | :--- | :--- | :--- |
| `POR-NF-01` | `PLT-NF-01` | P95 ≤ 2 detik pada 200 pengguna bersamaan | Uji beban k6 | **Belum diukur** (skrip beban bersama menunggu deployment VPS) |
| `POR-NF-02` | `PLT-NF-01` | Pengiriman 5.000 notifikasi ≤ 5 menit | Uji beban gabungan bersama FAC | **Belum diukur** |
| `POR-NF-03` | — | Modul bersifat *stateless* (2 instance) | Uji beban multi-instance | **Belum diukur** |
| `POR-NF-04` | `PLT-NF-02` | Ketersediaan ≥ 99,5% (06.00–22.00 WIB) | Pemantauan *uptime* bulanan | **Belum diukur** (membutuhkan deployment jangka panjang) |
| `POR-NF-05` | `PLT-NF-10` | Keandalan antrean notifikasi, retry 3×, idempoten | Tes integrasi `NotificationCenterTest` & `NotificationRequestedTest` | **Terukur & Lulus** (PHPUnit) |
| `POR-NF-06` | `PLT-NF-03` | Sesi SSO wajib; timeout 30 menit tidak aktif | `SsoLoginTest` & middleware `auth` pada seluruh rute `/portal/*` | **Terukur & Lulus** (sesi `auth` wajib diverifikasi; durasi idle 30 menit mengikuti konfigurasi `SESSION_LIFETIME`) |
| `POR-NF-07` | `PLT-NF-04` | Isolasi RBAC & lingkup data unit/tiket/penerbit (`403`) | Tes otorisasi `AnnouncementTest`, `HelpdeskTicketTest`, `ServiceReportAndRetentionTest` | **Terukur & Lulus** |
| `POR-NF-08` | `PLT-NF-05` | TLS ≥ 1.2 & enkripsi at-rest lampiran/data pribadi | Inspeksi deployment & kode | **Belum diukur** (TLS di deployment; lampiran memakai disk privat `local`, belum dienkripsi at-rest) |
| `POR-NF-09` | `PLT-NF-06` | Audit trail aksi penting (`actor`, `action`, `object`, `created_at`) | `AuditLogService` & inspeksi tabel `portal.audit_logs` di tes | **Terukur & Lulus** |
| `POR-NF-10` | `PLT-NF-07` | Validasi server, batas upload, anti-XSS (`safeReferenceLinks`) | PHPUnit (`KnowledgeBaseTest`, `HelpdeskTicketTest`); OWASP ZAP | **Sebagian** (validasi server & anti-XSS lulus di PHPUnit; pemindaian OWASP ZAP belum dijalankan) |
| `POR-NF-11` | `PLT-NF-08` | ≥ 9/10 maba ajukan tiket ≤ 3 menit & SUS ≥ 70 | **Simulasi UAT dengan data sintesis, bukan peserta nyata** (U1) | **Terukur pada simulasi** (10/10 berhasil, median `60,5 s`, SUS `74,2`) |
| `POR-NF-12` | `PLT-NF-08` | WCAG 2.1 AA, responsif 360–1920 px | Audit Lighthouse via Chrome DevTools | **Terukur & Lulus** (Accessibility **100/100**, 0 overflow mobile) |
| `POR-NF-13` | `PLT-NF-09` | Konfigurasi routing/SLA/FAQ tanpa deploy; batas modul bersih; coverage ≥ 70% | `ModuleBoundaryTest`, `HelpdeskTicketTest`, `SmartRoutingAndDeflectionTest`; PCOV | **Sebagian** (konfigurasi dinamis & `ModuleBoundaryTest` lulus; persentase code coverage belum diukur karena PCOV belum terpasang) |
| `POR-NF-14` | — | 95% jawaban chatbot tampil ≤ 3 detik | Uji beban endpoint chatbot | **Belum diukur** (fungsi pencocokan maks 3 jawaban lulus di PHPUnit) |
| `POR-NF-15` | `PLT-NF-06` | Retensi tiket & lampiran 2 tahun; laporan pimpinan bebas PII | `ServiceReportAndRetentionTest` & `ServiceReportAggregatorTest` | **Terukur & Lulus** |

---

## 6. Risiko & Keterbatasan

- **UAT memakai data sintesis:** Atas izin dosen pengampu, U1 dan U3 menggunakan model KLM pada `docs/uat-sintesis/hasil.md` sehingga belum menggantikan evaluasi kegunaan bersama peserta manusia nyata.
- **Uji beban & pemindaian keamanan eksternal:** Uji beban k6 (`POR-NF-01`, `POR-NF-02`, `POR-NF-14`), pemindaian OWASP ZAP, dan pengukuran code coverage PCOV belum dijalankan pada lingkungan lokal.
- **SMTP kampus:** Pengujian email memakai `Mail::fake()` dan log driver; pengiriman ke SMTP kampus sungguhan baru dapat diverifikasi setelah kredensial SMTP dipasang pada deployment.
