# FilkomHub

Smart Campus FILKOM Universitas Brawijaya. Ini satu aplikasi web responsif dengan satu login SSO dan satu pusat notifikasi untuk tiga subsistem:

| Kode | Subsistem | Modul | Prefix URL | Schema DB |
|---|---|---|---|---|
| POR | Smart Portal Campus (pengumuman, notifikasi, helpdesk) | `Portal` | `/portal` | `portal` |
| FAC | Smart Facility (cari & booking ruang) | `Facility` | `/facility` | `facility` |
| ADV | Smart Student Advisor (dasbor & rencana studi) | `Advisor` | `/advisor` | `advisor` |

Repositori ini baru berisi **fondasi**: kerangka modul, login SSO dummy, kontrak antarmodul, dan satu dasbor placeholder per modul. Fitur bisnis dikerjakan paralel oleh tiga anggota tim, masing-masing di modulnya. Tampilan mengikuti prototipe Tahap 4 revisi 3 yang disalin ke [docs/prototype-revisi3](docs/prototype-revisi3).

## Teknologi

Laravel 11 (PHP 8.3 di Docker), Livewire 3, Tailwind CSS 3, PostgreSQL 16, Redis 7 (queue, cache, sesi), Docker Compose. Hanya web responsif.

> **Catatan keamanan:** dukungan keamanan Laravel 11 sudah berakhir, dan semua rilis 11.x terkena advisori yang tidak ditambal (antara lain XSS di halaman error mode debug). Karena itu proyek ini **memakai Laravel 12** (`laravel/framework ^12.0`). Struktur folder dan API yang dipakai di sini identik dengan Laravel 11.

## Menjalankan dengan Docker

Prasyarat: Docker Desktop (backend WSL2) dan Git.

```bash
git clone <url-repo> FilkomHub
cd FilkomHub
docker compose up -d --build
```

Saat pertama kali start, container `app` menyalin `.env.example` ke `.env`, menjalankan `composer install`, membuat `APP_KEY`, mem-build aset (`npm ci && npm run build`), lalu menjalankan `migrate --seed`. Proses ini butuh beberapa menit. Pantau dengan `docker compose logs -f app`.

| Layanan | Alamat |
|---|---|
| Aplikasi | http://localhost:8080 |
| PostgreSQL | `localhost:5432`, user `filkomhub` / `secret`, database `filkomhub` (tes: `filkomhub_test`) |
| Redis | `localhost:6379` |

Service di `docker-compose.yml`: `app` (PHP-FPM), `nginx`, `postgres`, `redis`, dan `queue` (worker `queue:work redis`).

### Masuk

Buka http://localhost:8080, tekan **Masuk dengan SSO UB**, lalu pilih akun demo. Semua data adalah data sintetis.

| Akun | Peran | Halaman awal | Akses modul |
|---|---|---|---|
| Rani Putri Lestari | `mahasiswa` | `/portal` | Portal, Facility, Advisor |
| Budi Santoso | `dosen` | `/portal` | Portal, Facility, Advisor |
| Sari Wulandari | `admin_fasilitas` | `/facility` | Portal, Facility |
| Yoga Pratama | `admin_portal` | `/portal` | Portal |

### Perintah harian

```bash
docker compose exec app php artisan test                 # semua tes (PostgreSQL filkomhub_test)
docker compose exec app php artisan test --testsuite=Facility   # tes satu modul: Core|Facility|Advisor|Portal
docker compose exec app vendor/bin/pint                  # rapikan gaya kode (PSR-12), wajib sebelum commit
docker compose exec app php artisan migrate:fresh --seed # reset database development
docker compose exec app npm run build                    # build ulang aset setelah mengubah Blade/Tailwind
docker compose logs -f queue                             # pantau worker antrean
```

Untuk hot reload Tailwind saat mengubah tampilan, jalankan `npm install && npm run dev` di host (Vite di port 5173).

Volume PostgreSQL dibuat sekali. Jika database `filkomhub_test` belum ada (misalnya volume lama), buat manual:

```bash
docker compose exec postgres createdb -U filkomhub filkomhub_test
```

## Struktur proyek

```text
app/
├── Core/                       milik bersama, diubah lewat PR terpisah (lihat CONTRIBUTING.md)
│   ├── Contracts/              interface & event antarmodul (satu-satunya jalur komunikasi modul)
│   │   ├── AcademicSystem.php, NotificationInbox.php, SsoProvider.php
│   │   ├── Data/ClassSchedule.php
│   │   └── Events/NotificationRequested.php, EscalationTicketRequested.php
│   ├── Http/Controllers/       AuthController (login SSO)
│   ├── Http/Middleware/        EnsureRole (alias `role:`)
│   ├── Models/                 User, Role (schema core)
│   └── Services/               DummySsoProvider, NavigationRegistry
└── Modules/
    └── Facility | Advisor | Portal/
        ├── Models/  Services/  Livewire/  Events/  Listeners/  Http/Controllers/  Adapters/
        ├── Database/Migrations/
        ├── resources/views/    namespace view: facility:: / advisor:: / portal::
        ├── routes/web.php      prefix /facility, /advisor, /portal
        └── {Nama}ServiceProvider.php
resources/views/layouts/app.blade.php   layout bersama: header, sidebar per modul, navigasi bawah mobile
tests/Core, tests/Modules/{Facility,Advisor,Portal}
docker/{nginx,php,postgres}, docker-compose.yml
docs/                           arsitektur, prototipe Tahap 4 revisi 3
```

Penjelasan lapisan, schema, dan kontrak ada di [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Aturan modul (ringkas)

1. **Berlapis:** Controller/Livewire → Service → Model. Logika bisnis di Service, bukan di komponen Livewire.
2. **Satu schema per modul.** Model memakai `$table = 'facility.rooms'` dan seterusnya. **Dilarang join atau foreign key antar schema modul.** Simpan `user_id` sebagai angka biasa.
3. **Modul tidak boleh `use App\Modules\<ModulLain>\...`.** Komunikasi hanya lewat event atau interface di `app/Core/Contracts`. Aturan ini diperiksa `tests/Core/ModuleBoundaryTest.php`.
4. **Notifikasi** ke pengguna selalu lewat event `NotificationRequested`; Portal yang menyimpan dan menampilkannya.
5. **Tampilan** memakai token di `tailwind.config.js` dan komponen di `resources/views/components` (`x-page-header`, `x-card`, `x-button`, `x-tag`, `x-kode`, `x-icon`, `x-empty-state`). Jangan menambah warna atau font baru.
6. Tanpa QR check-in dan tanpa fitur AI pada fondasi ini.

## Aturan branch

| Branch | Isi | Siapa |
|---|---|---|
| `main` | rilis stabil untuk demo/penilaian | hanya merge dari `develop` |
| `develop` | integrasi semua modul | merge dari branch fitur lewat PR |
| `feature/fac` | modul Facility | anggota FAC |
| `feature/adv` | modul Advisor | anggota ADV |
| `feature/por` | modul Portal | anggota POR |

Alur kerja: buat cabang kecil dari branch modul Anda bila perlu, commit, lalu PR ke `develop`. Tes harus hijau dan Pint harus lolos sebelum merge. Format commit: `<tipe>(<modul>): <ringkasan>`, contoh `feat(fac): form booking ruang`. Rincian ada di [CONTRIBUTING.md](CONTRIBUTING.md).
