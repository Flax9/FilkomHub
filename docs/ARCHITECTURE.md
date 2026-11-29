# Arsitektur fondasi FilkomHub

## Gaya arsitektur

FilkomHub adalah **modular monolith berlapis**. Ada satu aplikasi Laravel dan satu unit deploy, tetapi kodenya terbagi menjadi tiga modul yang saling terisolasi. Masing-masing dimiliki satu anggota tim.

```text
            ┌──────────────────── app/Core ─────────────────────┐
            │ Models: User, Role          Services: SSO, Nav    │
            │ Contracts: SsoProvider, AcademicSystem,           │
            │            NotificationInbox, Events/*            │
            └───────▲──────────────▲───────────────▲────────────┘
                    │ hanya lewat Contracts (interface / event)
     ┌──────────────┴───┐  ┌───────┴──────────┐  ┌─┴───────────────┐
     │ Modules/Facility │  │ Modules/Advisor  │  │ Modules/Portal  │
     │ schema facility  │  │ schema advisor   │  │ schema portal   │
     └──────────────────┘  └──────────────────┘  └─────────────────┘
```

Di dalam setiap modul berlaku alur berlapis:

```text
Http/Controllers atau Livewire  ->  Services  ->  Models (Eloquent, schema modul)
                                       │
                                       ├─ Adapters   (implementasi kontrak ke sistem luar)
                                       └─ Events / Listeners
```

## Database

Ada satu database PostgreSQL 16 dengan empat schema, dibuat oleh `database/migrations/0001_01_01_000000_create_module_schemas.php`.

| Schema | Pemilik | Tabel fondasi |
|---|---|---|
| `core` | bersama | `roles`, `users` (nim_nip, name, email, role), `failed_jobs` |
| `facility` | FAC | `rooms` |
| `advisor` | ADV | `study_plans` |
| `portal` | POR | `notifications`, `tickets` |

Aturannya:

- Model selalu memakai nama ber-schema: `protected $table = 'facility.rooms';`.
- Foreign key hanya boleh di dalam schema yang sama. Rujukan ke pengguna disimpan sebagai `user_id` atau `student_id` biasa tanpa foreign key.
- **Dilarang join antar schema modul.** Bila butuh data modul lain, minta lewat kontrak.
- Migrasi modul ada di `app/Modules/<Modul>/Database/Migrations` dan didaftarkan ServiceProvider modul (`loadMigrationsFrom`).
- `search_path` koneksi berisi semua schema hanya agar `migrate:fresh` ikut membersihkan tabelnya. Kode tetap wajib memakai nama ber-schema.

## Kontrak antarmodul (`app/Core/Contracts`)

| Kontrak | Jenis | Arah | Implementasi saat ini |
|---|---|---|---|
| `SsoProvider` | interface | Core | `Core\Services\DummySsoProvider` (pilih akun seed) |
| `AcademicSystem` | interface | sistem akademik → FAC (dan ADV nanti) | `Facility\Adapters\AkademikDummyAdapter` |
| `NotificationInbox` | interface | Portal → layout (jumlah belum dibaca) | `Portal\Services\NotificationService` |
| `Events\NotificationRequested` | event | FAC, ADV → POR | listener `Portal\Listeners\StoreRequestedNotification` → `portal.notifications` |
| `Events\EscalationTicketRequested` | event | ADV → POR | listener `Portal\Listeners\CreateEscalationTicket` → `portal.tickets` |

Payload event:

```php
NotificationRequested::dispatch(
    user_id: $userId,              // penerima
    source_module: 'facility',     // facility | advisor | portal
    title: 'Booking disetujui',
    message: 'Booking F2.3 hari Senin 07.00 disetujui.',
    url: route('facility.dashboard'),
    level: NotificationRequested::LEVEL_PENTING,          // opsional, bawaan 'Info'
    idempotency_key: "facility:booking-approved:{$id}:1", // opsional; <modul>:<event>:<id>:<versi>
);

EscalationTicketRequested::dispatch(
    student_id: $studentId,
    topic: 'Cuti akademik',
    description: 'Ringkasan kasus dari Advisor',
);
```

Portal menyimpan `idempotency_key` dengan unique index, sehingga event yang dikirim ulang tidak menghasilkan notifikasi ganda. Listener Portal berjalan di antrean Redis (`ShouldQueue`, `afterCommit`), dan diproses service `queue`. Di pengujian, `QUEUE_CONNECTION=sync`.

Binding ditempatkan di ServiceProvider pemilik implementasinya: `SsoProvider` di `AppServiceProvider`, `AcademicSystem` di `FacilityServiceProvider`, `NotificationInbox` di `PortalServiceProvider`. Untuk mengganti SSO dummy dengan SSO UB asli, buat kelas baru yang mengimplementasikan `SsoProvider`, lalu tambahkan driver di `AppServiceProvider` dan setel `SSO_DRIVER`.

## ServiceProvider modul

Setiap `{Nama}ServiceProvider` (didaftarkan di `bootstrap/providers.php`) melakukan hal berikut:

1. `loadMigrationsFrom(__DIR__.'/Database/Migrations')`
2. `loadViewsFrom(__DIR__.'/resources/views', '<modul>')` → `view('facility::...')`
3. Mendaftarkan `routes/web.php` dengan middleware `web`, `auth`, prefix `/<modul>`, dan nama route `<modul>.*`
4. Mendaftarkan komponen Livewire modul
5. Menambah menu sidebar lewat `NavigationRegistry`, sehingga layout bersama tidak perlu mengenal isi modul
6. (Portal) mendengarkan event antarmodul; (Facility) mem-binding `AcademicSystem`

## Autentikasi dan peran

- Alurnya: `/login` → tombol SSO → `SsoProvider::redirectUrl()` → (dummy) `/sso/dummy` pilih akun → `POST /sso/callback` → `SsoProvider::resolveUser()` → `Auth::login` → halaman awal sesuai peran.
- Tidak ada kata sandi di database.
- Ada delapan peran: `mahasiswa`, `dosen`, `pengurus_organisasi`, `admin_fasilitas`, `admin_portal`, `petugas_keamanan`, `petugas_pemeliharaan`, `pimpinan`. Middleware `role:a,b` (`Core\Http\Middleware\EnsureRole`) membalas 403 untuk peran lain.
- `core.users.unit` menyimpan unit kerja (`sarpras`, `lab`; daftar di `config/filkomhub.php`). Admin fasilitas hanya mengelola ruang milik unitnya.
- Penjadwal (`schedule:work`) berjalan di service `scheduler`. Modul mendaftarkan jadwalnya sendiri di ServiceProvider.

| Route | Peran |
|---|---|
| `/portal` | semua peran |
| `/facility` | semua peran kecuali admin_portal (lihat `Facility\FacilityAccess`) |
| `/advisor` | mahasiswa, dosen |

## Tampilan

Tampilan meneruskan prototipe Tahap 4 revisi 3 ([docs/prototype-revisi3](prototype-revisi3)): biru tua UB `brand-800` sebagai warna inti, oranye FILKOM hanya untuk hal yang perlu perhatian, Plus Jakarta Sans dan Bricolage Grotesque, radius 6/8/12 px, signage band sebagai judul halaman, sulur batik di sidebar, dan "papan pintu" untuk kode ruang. Token ada di `tailwind.config.js`, CSS di `resources/css/app.css`, dan komponen di `resources/views/components`.

## Pengujian

| Suite | Isi |
|---|---|
| `Core` | login SSO dummy, redirect tamu, logout; `ModuleBoundaryTest` (tanpa DB) memastikan modul tidak saling `use` dan model memakai schema sendiri |
| `Facility` | `/facility` 200 untuk peran yang tepat dan 403 untuk admin_portal; adapter akademik; tombol uji notifikasi |
| `Advisor` | `/advisor` 200/403; eskalasi uji menjadi tiket dan notifikasi Portal |
| `Portal` | `/portal` 200 untuk semua peran; `NotificationRequested` tersimpan; `EscalationTicketRequested` menjadi tiket |

Tes yang memakai database berjalan di PostgreSQL sungguhan (`filkomhub_test`), karena schema per modul tidak bisa ditiru SQLite.
