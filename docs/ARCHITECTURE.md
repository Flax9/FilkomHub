# Arsitektur FilkomHub

Diperbarui 30 November 2026 untuk Project Phase 2, mengikuti kode di `main` @ `2bfc7aa` (menggantikan versi fondasi).

## 1. Gaya arsitektur

FilkomHub adalah **modular monolith berlapis**: satu aplikasi Laravel 12 dan satu unit deploy, dengan tiga
modul yang saling terisolasi, masing-masing dimiliki satu anggota tim. Layanan AI Advisor berjalan terpisah
sebagai `ai-service` (FastAPI).

```text
            ┌──────────────────────── app/Core ─────────────────────────┐
            │ Models: User, Role      Services: SSO, NavigationRegistry │
            │ Contracts: SsoProvider, AcademicSystem, AcademicRecords,  │
            │   NotificationInbox, FacilityLinks, RoomSnapshotProvider, │
            │   UpcomingEventProvider, Events/*                          │
            └────────▲───────────────▲─────────────────▲────────────────┘
                     │ hanya lewat Contracts (interface / event)
     ┌───────────────┴──┐  ┌─────────┴────────┐  ┌─────┴───────────┐
     │ Modules/Facility │  │ Modules/Advisor  │  │ Modules/Portal  │
     │ schema facility  │  │ schema advisor   │  │ schema portal   │
     └──────────────────┘  └────────┬─────────┘  └─────────────────┘
                                    │ HTTP (adapter + feature flag)
                              ┌─────┴──────┐
                              │ ai-service │  FastAPI, model risk-a-v2, career-b-v2
                              └────────────┘
```

Alur di dalam modul:

```text
Http/Controllers atau Livewire  ->  Services  ->  Models (Eloquent, schema modul)
                                       ├─ Adapters   (implementasi kontrak ke sistem luar)
                                       └─ Events / Listeners
```

Batas modul ditegakkan `tests/Core/ModuleBoundaryTest.php`: modul tidak boleh `use App\Modules\<ModulLain>`,
dan model wajib memakai schema sendiri.

## 2. Database

Satu PostgreSQL 16 dengan empat schema. Foreign key hanya di dalam schema yang sama; rujukan ke pengguna
disimpan sebagai `user_id` atau `student_id` biasa. Tidak ada join antar schema modul.

| Schema | Pemilik | Tabel |
|---|---|---|
| `core` | bersama | `roles`, `users` (nim_nip, name, email, role, unit), `failed_jobs` |
| `facility` | FAC | `rooms`, `room_rules`, `room_facilities`, `class_schedules`, `bookings`, `booking_status_histories`, `maintenance_schedules`, `damage_reports`, `damage_report_histories`, `audit_logs` |
| `portal` | POR | `announcements`, `announcement_audiences`, `announcement_reads`, `publishers`, `events`, `event_reminders`, `notifications`, `notification_deliveries`, `notification_preferences`, `tickets`, `ticket_categories`, `ticket_comments`, `ticket_attachments`, `ticket_histories`, `routing_rules`, `service_units`, `service_unit_members`, `faqs`, `chatbot_logs`, `ratings`, `audit_logs` |
| `advisor` | ADV | `academic_profiles`, `course_histories`, `courses`, `curricula`, `study_plans`, `study_plan_items`, `regulation_params`, `advisor_assignments`, `portfolio_documents`, `early_warnings`, `risk_predictions`, `recommendation_feedback`, `escalations`, `audit_logs` |

Integritas penting di schema `facility`: exclusion constraint `btree_gist` mencegah dua booking **Disetujui**
bertumpuk di ruang yang sama (nol double booking, FAC-NF-07).

## 3. Kontrak antarmodul (`app/Core/Contracts`)

| Kontrak | Jenis | Arah | Implementasi |
|---|---|---|---|
| `SsoProvider`, `SsoUnavailable` | interface, exception | Core | `Core\Services\DummySsoProvider` (pilih akun seed); diganti SSO UB lewat `SSO_DRIVER` |
| `AcademicSystem` | interface | sistem akademik → FAC (jadwal kuliah) | `Facility\Adapters\AkademikDummyAdapter` |
| `AcademicRecords` (+ `Data\AcademicProfile`, `Data\CourseRecord`, `Exceptions\AcademicSystemUnavailable`) | interface | sistem akademik → ADV (profil dan riwayat studi, baca saja) | `Advisor\Adapters\AkademikRecordsDummyAdapter` (data sintetis) |
| `NotificationInbox` | interface | Portal → layout (jumlah belum dibaca) | `Portal\Services\NotificationService` |
| `FacilityLinks` | interface | Portal → FAC (helpdesk ke formulir booking/kerusakan tanpa tiket, FAC-F-20, POR-F-38) | `Facility\Services\FacilityLinkProvider` |
| `RoomSnapshotProvider` (+ `Data\RoomSnapshot`) | interface | FAC → halaman masuk (ringkasan ruang kosong, tanpa identitas) | `Facility\Services\RoomSnapshotService` |
| `UpcomingEventProvider` (+ `Data\UpcomingEvent`) | interface | Portal → halaman masuk (kegiatan terdekat) | Belum diimplementasikan; halaman masuk menampilkan "Belum ada kegiatan terjadwal" |
| `Events\NotificationRequested` | event | FAC, ADV → POR | listener `Portal\Listeners\StoreRequestedNotification` (antrean, `afterCommit`) |
| `Events\EscalationTicketRequested` | event | ADV → POR | listener `Portal\Listeners\CreateEscalationTicket` → `portal.tickets` |

Payload event:

```php
NotificationRequested::dispatch(
    user_id: $userId,
    source_module: 'facility',                            // facility | advisor | portal
    title: 'Booking disetujui',
    message: 'Booking F2.3 hari Senin 13.00 disetujui.',
    url: route('facility.bookings.index'),
    level: NotificationRequested::LEVEL_PENTING,          // 'Info' (bawaan) | 'Penting'
    idempotency_key: "facility:booking-approved:{$id}:1", // <modul>:<event>:<id>:<versi>
);

EscalationTicketRequested::dispatch(
    student_id: $studentId,
    topic: 'Cuti akademik',
    description: 'Ringkasan kasus dari Advisor',
    category: null,          // opsional
    case_id: null,           // opsional, rujukan advisor.escalations
    consented_at: now(),     // opsional, bukti persetujuan mahasiswa
);
```

| Aturan event | Isi |
|---|---|
| Idempotensi | Portal menyimpan `idempotency_key` dengan unique index; event yang dikirim ulang tidak menghasilkan notifikasi ganda (PLT-NF-10) |
| Tingkat Penting | Selalu dikirim ke aplikasi dan email (`portal.notification_deliveries`); Info mengikuti preferensi pengguna |
| Keandalan | Listener berjalan di antrean Redis (`queue:work --tries=3`); bila Portal gagal, booking tetap tersimpan dan event masuk `core.failed_jobs` (FAC-AC-03.4) |

## 4. ServiceProvider modul

Setiap `{Nama}ServiceProvider` memuat migrasi dan view modul, mendaftarkan route (`/<modul>`, middleware `web`
+ `auth`, nama `<modul>.*`), komponen Livewire, menu di `NavigationRegistry`, binding kontrak yang
diimplementasikannya, dan jadwal penjadwalnya.

## 5. Autentikasi, peran, dan hak akses

- Alur: `/login` → SSO → (dummy) `/sso/dummy` → `POST /sso/callback` → `SsoProvider::resolveUser()` → halaman awal
  sesuai peran. Tidak ada kata sandi di database. Sesi berakhir 30 menit tidak aktif.
- Sepuluh peran: `mahasiswa`, `dosen`, `pengurus_organisasi`, `admin_fasilitas`, `admin_portal`,
  `petugas_keamanan`, `petugas_pemeliharaan`, `pimpinan`, `staf_ult`, `staf_akademik`. Middleware
  `role:a,b` membalas 403 untuk peran lain.
- `core.users.unit` menyimpan unit kerja admin fasilitas (`sarpras`, `lab`).

| Route | Peran |
|---|---|
| `/portal` | semua peran (`Role::ALL`); halaman kelola khusus admin portal, laporan layanan juga pimpinan |
| `/facility` | semua peran kecuali admin portal (`Facility\FacilityAccess`); staf ULT dan staf akademik seperti dosen (KD-12) |
| `/advisor` | mahasiswa dan pengurus organisasi (`Advisor\AdvisorAccess::MAHASISWA`), dosen (bimbingan), staf ULT (verifikasi portofolio), staf akademik (regulasi) |

| Peran | Halaman awal |
|---|---|
| admin fasilitas, petugas keamanan, petugas pemeliharaan | Facility (persetujuan, verifikasi, antrean perbaikan) |
| staf ULT | Advisor: verifikasi portofolio |
| staf akademik | Advisor: parameter regulasi |
| lainnya | Beranda Portal |

## 6. Penjadwal (`scheduler`, `schedule:work`)

| Perintah | Jadwal | Fungsi |
|---|---|---|
| `facility:sync-class-schedules` | tiap jam, kunci 30 menit | Sinkron jadwal kuliah dari `AcademicSystem` (FAC-F-05) |
| `facility:expire-bookings` | tiap menit, kunci 5 menit | Pengajuan lewat waktu mulai menjadi Kedaluwarsa |
| `facility:send-reminders` | tiap menit, kunci 5 menit | Pengingat 1 jam sebelum booking |
| `advisor:sync-akademik` | harian 02.00, kunci 60 menit | Sinkron data akademik, early warning, prediksi risiko |
| `portal:send-event-reminders` | tiap jam | Pengingat kegiatan kalender |
| `portal:check-ticket-sla` | tiap jam | Tandai tiket lewat SLA |
| `portal:prune-expired-tickets` | harian | Retensi tiket |
| `portal:publish-scheduled-announcements` | tiap 5 menit | Terbitkan pengumuman terjadwal |

Masa kunci `withoutOverlapping` dibatasi agar penjadwal pulih sendiri bila mati di tengah perintah (DEF-05).

## 7. `ai-service`

| Hal | Isi |
|---|---|
| Teknologi | Python 3.12, FastAPI, scikit-learn; model di `ai-service/models` |
| Model | A: risiko studi `risk-a-v2` (Decision Tree); B: jalur karier `career-b-v2` (Logistic Regression) |
| Akses | Hanya dari container `app`/`queue` di `http://ai-service:8000`; port tidak dibuka ke host |
| Ketahanan | Adapter dengan feature flag `ADVISOR_AI_ENABLED` dan timeout; bila AI mati atau gagal, Advisor memakai fallback aturan (ADV-NF-07) |
| Data latih | Sintetis (keterbatasan dicatat di `app/Modules/Advisor/HANDOFF.md` dan evaluasi model (`app/Modules/Advisor/docs/evaluasi-model-a.md`, `evaluasi-model-b.md`)) |

## 8. Lingkungan dan deployment

| Lingkungan | Isi |
|---|---|
| Development | `docker compose up -d --build`: app (PHP 8.3-FPM), nginx, postgres, redis, queue, scheduler, ai-service; http://localhost:8080 |
| Deployment | Azure VM Ubuntu 24.04, Docker Compose yang sama; Caddy di host untuk HTTPS (Let's Encrypt) → nginx `127.0.0.1:8080`; Laravel mempercayai header proxy (`trustProxies`) agar URL memakai https. Runbook: `docs/deployment.md` |

## 9. Tampilan

Meneruskan prototipe Tahap 4 revisi 3: biru tua UB sebagai warna inti, oranye hanya untuk hal yang perlu
perhatian, Plus Jakarta Sans dan Bricolage Grotesque, radius 6/8/12 px, signage band sebagai judul halaman,
sulur batik di sidebar, dan papan pintu kode ruang. Token di `tailwind.config.js`, komponen di
`resources/views/components`. Aksesibilitas WCAG 2.1 AA diperiksa dengan axe-core dan Lighthouse.

## 10. Pengujian

| Suite | Lokasi |
|---|---|
| PHPUnit `Core`, `Facility`, `Portal`, `Advisor` | `tests/`; basis data uji PostgreSQL `filkomhub_test` |
| pytest `ai-service` | `ai-service/tests` |
| Uji antarmuka FAC (Playwright) | `tests/Modules/Facility/Browser/uji-antarmuka.mjs` |
| Konkurensi, aksesibilitas, kinerja FAC | `tests/Modules/Facility/Concurrency`, `Browser/aksesibilitas.mjs`, `Kinerja/ketersediaan.js` |
| Uji beban ADV | `tests/Modules/Advisor/Kinerja/advisor.js` |

Hasil lengkap di `docs/testing-total-main.md`, `docs/fac/testing-report.md`, `app/Modules/Portal/docs/testing-report.md`, dan `app/Modules/Advisor/docs/testing-report.md`.
