# FilkomHub

Smart Campus FILKOM Universitas Brawijaya: satu aplikasi web responsif untuk sivitas FILKOM dengan satu login SSO dan satu pusat notifikasi. Aplikasi ini terdiri atas tiga subsistem:

| Kode | Subsistem | Modul |
|---|---|---|
| POR | Smart Portal Campus | `Portal` |
| FAC | Smart Facility | `Facility` |
| ADV | Smart Student Advisor | `Advisor` |

Ditambah dua modul bersama, yaitu `Auth` (SSO, peran, profil) dan `Notifikasi` (pengiriman email dengan retry).

Repositori ini adalah keluaran **Tahap 5: Software Construction & Implementation**. Rujukan rancangan ada di dokumen gabungan Tahap 1 sampai 4 (SRS, arsitektur, UML/ERD, UI/UX). Prototipe Tahap 4 disalin ke [docs/prototype-tahap4](docs/prototype-tahap4) sebagai acuan tampilan.

## Teknologi

Laravel 12 (PHP 8.3), Blade + Livewire 3 + Alpine.js, Tailwind CSS 3.4, PostgreSQL 16, Redis 7, Mailpit, Docker Compose, Pest 3.

## Menjalankan di lokal

Prasyarat: Docker Desktop dengan backend WSL2, Git, dan Node 22+ (opsional, bila tidak memakai container `node`).

```bash
git clone https://github.com/Flax9/FilkomHub.git
cd FilkomHub
cp .env.example .env

docker compose build
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed

# Aset front-end: build sekali, atau jalankan Vite dev server di container
npm ci && npm run build
# atau: docker compose --profile dev up -d node
```

| Layanan | Alamat |
|---|---|
| Aplikasi | http://localhost:8080 |
| Mailpit (email yang terkirim) | http://localhost:8025 |
| PostgreSQL | localhost:5432 (owner `filkomhub` / `filkomhub`) |
| Vite dev server | http://localhost:5173 |

Untuk masuk, tekan **Masuk dengan SSO UB** lalu pilih akun demo. SSO di lingkungan ini adalah dummy, dan semua nama serta NIM/NIP adalah data sintetis.

| Persona | Halaman awal |
|---|---|
| Mahasiswa (Rani) | Beranda |
| Pengurus LO/LSO (Arif) | Beranda |
| Dosen PA (Pak Budi) | Mahasiswa bimbingan |
| Admin Sarana Prasarana (Sari) | Persetujuan booking |
| Petugas Layanan Akademik (Dimas) | Antrean tiket |
| Humas/Penerbit | Buat pengumuman |
| Admin Portal (Yoga) | Triase tiket |
| Staf Akademik (Lestari) | Parameter regulasi |

### Perintah harian

```bash
docker compose exec app php artisan test           # semua pengujian (Pest)
docker compose exec app vendor/bin/pest --testsuite=Arch
docker compose exec app vendor/bin/pint             # rapikan gaya kode
docker compose exec app php artisan migrate:fresh --seed
docker compose logs -f queue                        # pantau worker antrean
```

## Struktur proyek

Arsitekturnya modular monolith, dan setiap modul berlapis (Bagian D):

```text
app/
├── Modules/
│   ├── Auth/  Notifikasi/  Portal/  Facility/  Advisor/
│   │   ├── Contracts/        antarmuka publik: satu-satunya yang boleh dipakai modul lain
│   │   ├── Presentation/     controller, komponen Livewire, Form Request, middleware
│   │   ├── Application/      use case (satu kelas per use case) dan port (interface)
│   │   ├── Domain/           aturan bisnis murni, tanpa Laravel
│   │   ├── Infrastructure/   model Eloquent, repository, adapter, job
│   │   ├── Database/         Migrations/ dan Seeders/ milik schema modul
│   │   ├── Providers/        service provider modul (binding, menu, rute)
│   │   ├── resources/views/  view Blade, dipanggil dengan namespace: view('portal::...')
│   │   └── routes/web.php    rute modul (otomatis memakai middleware web + auth)
└── Shared/                   kernel bersama: navigasi, StatusTone, audit, adapter akademik
resources/views/components/   komponen UI hasil port dari prototype/assets/ui.js
```

### Aturan yang ditegakkan otomatis

| Aturan | Penegak |
|---|---|
| Domain tidak memakai Laravel maupun lapisan lain | `tests/Arch` |
| Application tidak memakai Infrastructure/Presentation | `tests/Arch` |
| Modul hanya memakai `Contracts` modul lain yang diizinkan (Portal → Auth, Notifikasi; Facility → Auth, Portal; Advisor → Auth, Portal) | `tests/Arch` |
| Modul hanya membaca/menulis schema miliknya (PLT-NF-09) | role PostgreSQL `fh_<modul>` per koneksi |
| `audit_logs` hanya bisa ditambah (PLT-NF-06) | `REVOKE UPDATE, DELETE` di migrasi |
| Tidak ada double booking (FAC-NF-07) | exclusion constraint `facility_bookings_no_overlap` |
| Notifikasi tidak ganda (PLT-NF-10) | unique `portal.notifications.idempotency_key` |

Controller boleh membaca model Eloquent modulnya sendiri untuk query tampilan sederhana. Penulisan dan aturan bisnis selalu lewat use case di Application.

### Basis data

Basis datanya satu database PostgreSQL dengan lima schema (`auth`, `notifikasi`, `portal`, `facility`, `advisor`), dan setiap schema punya koneksi Laravel sendiri.

- Model Eloquent menetapkan `protected $connection = '<schema>'`.
- Migrasi dijalankan oleh role pemilik dengan nama tabel ber-schema, misalnya `Schema::create('portal.tickets', ...)`.
- Kolom `*_user_id` adalah REF ke `auth.users` tanpa foreign key lintas schema. Data pengguna dibaca lewat `IdentityContract`.

## Menambah fitur

Contoh langkah untuk fitur ajukan booking (FAC-UC-03):

1. Tulis aturan bisnis di `Facility/Domain` (misalnya `ConflictDetector`), lengkap dengan unit test.
2. Tulis use case `Facility/Application/AjukanBooking` beserta port repository yang dibutuhkan.
3. Implementasikan port tersebut di `Facility/Infrastructure`, lalu bind di `FacilityModuleServiceProvider`.
4. Buat controller atau komponen Livewire di `Facility/Presentation`, dan view di `Facility/resources/views`. Pakai komponen `<x-button>`, `<x-field>`, `<x-badge>`, `<x-card>`, dan seterusnya.
5. Ganti `Route::view(... 'placeholder' ...)` di `Facility/routes/web.php` dengan rute ke controller.
6. Kirim event notifikasi lewat `NotificationIntakeContract` setelah transaksi selesai, dengan kunci idempotensi `facility:<event>:<id>:<versi>`.
7. Tambahkan feature test di `tests/Feature/Facility`.

Status layar dari Tahap 4 yang belum diimplementasikan tetap tampil sebagai placeholder, tetapi rute, menu, dan RBAC-nya sudah aktif.

## Alur Git

- `main` hanya berisi kode yang lolos CI dan siap didemokan. `develop` adalah cabang integrasi.
- Cabang fitur diberi nama `feat/<modul>-<ringkas>`, misalnya `feat/facility-booking`. Cabang perbaikan diberi nama `fix/<modul>-<ringkas>`.
- Pesan commit memakai format `<tipe>(<modul>): <ringkasan>`, misalnya `feat(facility): ajukan booking dengan cek bentrok`.
- Pull request ke `develop` harus lolos CI (Pint, Pest Unit/Arch/Feature, migrasi dari nol) dan direview satu anggota lain.

## Keputusan yang masih terbuka

| Isu | Keputusan sementara |
|---|---|
| Nama status booking final | DB menyimpan `Diajukan`, UI menampilkan "Menunggu persetujuan" (F.7) |
| Logo dan warna resmi | Monogram "FH" dan token `brand` di `tailwind.config.js` |
| Adapter AI (ai-service Python) | Belum dibuat; `RuleOnlyAIAdapter` dipakai (ADV-NF-07) |
| SSO UB asli | Provider dummy di balik port `SsoProvider`; OIDC/SAML dipasang kemudian |
