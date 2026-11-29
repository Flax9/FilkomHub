# Dokumentasi Teknis Modul Smart Portal Campus (`POR`)

Dokumen ringkas arsitektur teknis modul **Portal** pada `app/Modules/Portal` FilkomHub (Laravel 12 Modular Monolith, PostgreSQL 16, Livewire 3, Redis).

---

## 1. Struktur Folder Modul (`app/Modules/Portal/`)

| Direktori / Berkas | Peran |
| :--- | :--- |
| `Console/Commands/` | 4 perintah Artisan terjadwal (`SendEventRemindersCommand`, `CheckTicketSlaCommand`, `PruneExpiredTicketsCommand`, `PublishScheduledAnnouncementsCommand`) |
| `Database/Migrations/` | 3 berkas migrasi skema `portal.*` |
| `Database/Seeders/PortalSeeder.php` | Seeder idempoten: 13 unit layanan ber-metadata, 34 topik HaloFILKOM, aturan routing & prodi, 24 FAQ di 9 grup, 5 pengumuman, 5 kegiatan, 3 tiket contoh |
| `Domain/` | 10 kelas logika domain murni PHP (`AudienceResolver`, `CalendarGridBuilder`, `FaqMatcher`, `GoogleCalendarUrlBuilder`, `IcsBuilder`, `NotificationChannelResolver`, `ServiceReportAggregator`, `TicketRouter`, `TicketStatePolicy`, `TopicRecommender`) |
| `Http/Controllers/` | `AttachmentController` (unduh lampiran pengumuman/tiket/FAQ privat), `CalendarIcsController`, `ServiceReportCsvController` |
| `Jobs/` & `Mail/` | `DeliverNotificationEmailJob` (retry 3×) & `PortalNotificationMail` |
| `Listeners/` | `StoreRequestedNotification` & `CreateEscalationTicket` |
| `Livewire/` & `resources/views/` | 14 komponen Livewire + tampilan Blade (`Dashboard`, `AnnouncementDetail`, `AnnouncementManager`, `Calendar`, `NotificationCenter`, `NotificationPreferences`, `HelpCenter`, `KnowledgeBaseIndex`, `FaqDetail`, `TicketCreate`, `TicketList`, `TicketDetail`, `TicketQueue`, `TicketTriage`, `RoutingAndFaqAdmin`, `ServiceReport`) |
| `Models/` | 18 model Eloquent seluruhnya berprefiks `$table = 'portal.<nama>'` |
| `Services/` | 11 layanan aplikasi (`AnnouncementService`, `AuditLogService`, `CalendarService`, `ChatbotService`, `KnowledgeBaseService`, `NotificationPreferenceService`, `NotificationService`, `RoutingAdminService`, `ServiceReportService`, `TicketRetentionService`, `TicketService`) |
| `PortalServiceProvider.php` & `routes/web.php` | Registrasi binding `NotificationInbox`, komponen Livewire, event listener, jadwal Artisan, menu navigasi, dan rute `/portal/*` (`Role::ALL` / `admin_portal`) |

---

## 2. Skema Basis Data (`portal.*` — 21 Tabel)

Seluruh tabel berada pada skema PostgreSQL `portal` (tanpa foreign key lintas skema; `user_id`/`actor_id` disimpan sebagai `unsignedBigInteger`):

- **Pengumuman:** `portal.publishers`, `portal.announcements`, `portal.announcement_audiences`, `portal.announcement_reads` (PK komposit).
- **Kalender:** `portal.events`, `portal.event_reminders`.
- **Notifikasi:** `portal.notifications` (kolom `level`, `category`, `idempotency_key` unik), `portal.notification_preferences`, `portal.notification_deliveries`.
- **Helpdesk & Basis Pengetahuan:** `portal.service_units` (13 unit + metadata lokasi/jam/kontak), `portal.service_unit_members`, `portal.ticket_categories` (34 topik + `group_name` + `redirect_url` + `route_by_prodi`), `portal.routing_rules`, `portal.tickets` (`ticket_number`, `service_type`, `requester_prodi`, `sla_due_at`, `sla_breached_at`, `first_responded_at`, `resolved_at`, `reopened_until`), `portal.ticket_comments`, `portal.ticket_histories`, `portal.ticket_attachments` (mendukung `comment_id` untuk lampiran komentar sekaligus retensi penuh via `ticket_id`), `portal.ratings`, `portal.faqs` (`slug`, `is_featured`, `reference_links`, lampiran PDF, counter view/helpful), `portal.chatbot_logs` (`converted_to_ticket_id`).
- **Audit:** `portal.audit_logs`.

---

## 3. Kontrak Antar-Modul

| Kontrak | Arah | Deskripsi |
| :--- | :--- | :--- |
| `App\Core\Contracts\NotificationInbox` | Core → Portal | Diikat ke `NotificationService` untuk akses notifikasi terpusat |
| `App\Core\Contracts\Events\NotificationRequested` | FAC / ADV → Portal | Ditangani `StoreRequestedNotification` (`ShouldQueue`, `$afterCommit = true`), menyimpan notifikasi secara idempoten berdasarkan `idempotency_key` dan meneruskan ke `DeliverNotificationEmailJob` |
| `App\Core\Contracts\Events\EscalationTicketRequested` | ADV → Portal | Ditangani `CreateEscalationTicket`, memanggil `TicketService::createFromEscalation()` untuk membuat tiket triase dengan SLA sadar libur & notifikasi admin |
| `App\Core\Contracts\FacilityLinks` | FAC ↔ Portal | Diinjeksi ke `TicketService` dan `HelpCenter` untuk mengarahkan kategori `ruang`/`kerusakan` ke formulir Facility (`?asal=helpdesk`, opsional `?ruang=`) tanpa membuat tiket ganda |

---

## 4. Job Antrean, Penjadwalan & Konfigurasi

| Mekanisme | Nama / Perintah | Jadwal / Ketentuan |
| :--- | :--- | :--- |
| **Queue Job** | `DeliverNotificationEmailJob` | `$tries = 3`, `$backoff = [10, 30, 60]`; mencatat status `antre` → `terkirim` / `gagal` ke `portal.notification_deliveries` |
| **Scheduler** | `portal:send-event-reminders` | `hourly()` — pengingat H-1 kegiatan yang ditandai pengguna |
| **Scheduler** | `portal:check-ticket-sla` | `hourly()` — menandai tiket melewati `sla_due_at` & mengirim notifikasi ke koordinator unit / admin |
| **Scheduler** | `portal:prune-expired-tickets` | `daily()` — menghapus tiket & lampiran fisik yang melampaui retensi 2 tahun (`POR-NF-15`) + audit log agregat |
| **Scheduler** | `portal:publish-scheduled-announcements` | `everyFiveMinutes()` — menerbitkan pengumuman `Terjadwal` yang telah mencapai `published_at` |

**Konfigurasi Terkait:** `QUEUE_CONNECTION=redis` (dijalankan kontainer `queue`), `MAIL_MAILER` (gunakan SMTP kampus/aplikasi pada deployment agar email notifikasi terkirim keluar), dan `FILESYSTEM_DISK=local` untuk berkas lampiran privat pengumuman, tiket, serta panduan FAQ.
