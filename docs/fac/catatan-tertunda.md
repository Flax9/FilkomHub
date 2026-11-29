# Catatan tertunda (branch FAC)

Aturan kerja (ketua dev, 28 November 2026): semua pekerjaan dilakukan di branch `FAC`, tanpa branch baru. Perubahan yang berisiko konflik dengan pekerjaan rekan POR dan ADV di branch mereka **ditunda** dan dicatat di sini, lalu dikerjakan setelah branch rekan digabung.

Status: `Tertunda` → `Siap dikerjakan` (setelah branch rekan masuk) → `Selesai` (tulis commit-nya).

## A. Pekerjaan yang ditunda

| ID | Dicatat | Pekerjaan | Alasan ditunda | File yang akan disentuh | Pemilik | Status |
|---|---|---|---|---|---|---|
| T-01 | 2026-11-28 | Isi kotak "kegiatan terdekat" di panel kiri halaman masuk: Portal mengimplementasikan `App\Core\Contracts\UpcomingEventProvider` dari kalender kegiatan, lalu mendaftarkan binding-nya di `PortalServiceProvider` | File modul Portal sedang dikerjakan rekan POR; kalender belum ada | `app/Modules/Portal/PortalServiceProvider.php`, service kalender Portal | Rekan POR | Tertunda |
| T-02 | 2026-11-28 | Tautan "Panduan alur" di halaman masuk (ada di prototipe) diarahkan ke user manual | User manual (deliverable 9) belum dibuat | `resources/views/auth/login.blade.php` | FAC | Tertunda |
| T-03 | 2026-11-28 | Perbarui README dan CONTRIBUTING: aturan branch diganti menjadi "kerja di branch modul masing-masing, tanpa branch tambahan" (develop dan feature/* tidak dipakai) | README dan CONTRIBUTING adalah berkas bersama yang mungkin juga diubah rekan | `README.md`, `CONTRIBUTING.md` | Ketua dev | Tertunda |
| T-05 | 2026-11-28 | Tambah varian `danger-soft` (prototipe `BTN.dangerSoft`: putih, teks dan garis merah) ke `x-button`, lalu pakai untuk tombol "Batalkan" di Booking saya dan "Tolak" di antrean persetujuan (sekarang `secondary`) | `resources/views/components/button.blade.php` adalah komponen bersama yang mungkin juga diubah rekan | `resources/views/components/button.blade.php`, `my-bookings.blade.php`, `approval-queue.blade.php` | FAC | Tertunda |
| T-06 | 2026-11-28 | `node_modules` dipakai bersama host Windows dan container Linux, sehingga binary Rollup tidak cocok (`npm run build` di container gagal: *Cannot find module @rollup/rollup-linux-x64-musl*). Perbaikan: volume terpisah untuk `/var/www/html/node_modules` di service `app` (dan `queue`, `scheduler`), lalu `npm ci` di container. Sementara itu build aset dari host: `npm run build` | `docker-compose.yml` adalah berkas bersama | `docker-compose.yml`, `README.md` (bagian perintah build) | Ketua dev | Tertunda |
| T-07 | 2026-11-28 | Badge jumlah pengajuan menunggu (oranye) pada menu "Persetujuan booking", seperti prototipe (`navCount`) | Butuh dukungan hitungan di `NavigationRegistry` (Core) dan `layouts/app.blade.php`, berkas bersama | `app/Core/Services/NavigationRegistry.php`, `resources/views/layouts/app.blade.php`, `FacilityServiceProvider` | Ketua dev | Tertunda |
| T-08 | 2026-11-28 | Catat percobaan akses ditolak (403) untuk **semua modul**, tidak hanya Facility (KD-07): pindahkan pencatatan ke `App\Core\Http\Middleware\EnsureRole` dengan tabel audit di schema core, lalu Facility memakai yang bersama | Mengubah middleware Core dan menambah tabel core, berkas bersama | `app/Core/Http/Middleware/EnsureRole.php`, migrasi core, `app/Modules/Facility/Http/Middleware/LogDeniedAccess.php` | Ketua dev | Tertunda |
| T-09 | 2026-11-29 | Helpdesk Portal: kategori "Peminjaman ruang atau gedung" dan "Kerusakan fasilitas" diarahkan ke formulir Facility lewat kontrak `FacilityLinks` (dengan `SOURCE_HELPDESK`), tanpa membuat tiket (POR-F-38, FAC-AC-02.7). Panduan: `docs/fac/kontrak-portal.md`. Pemeriksaan 29 Nov: branch POR (`dff8458`) sudah mengalihkan kedua kategori, tetapi ke `/facility` tanpa ruang dan banner; ganti dengan `FacilityLinks::bookingForm()` dan `damageReportForm()` setelah merge FAC | Pekerjaan di modul Portal milik rekan POR | `app/Modules/Portal/**` (`PortalSeeder`, `HelpCenter`, `TicketCreate`) | Rekan POR | Selesai (PR #8 `22237f3`; diverifikasi uji antarmuka UI-FAC-83, 84) |
| T-10 | 2026-11-29 | Perbarui `docs/ARCHITECTURE.md` (tabel kontrak antarmodul): tambahkan `RoomSnapshotProvider`, `UpcomingEventProvider`, `FacilityLinks`, `SsoUnavailable`, serta parameter `level` dan `idempotency_key` pada `NotificationRequested` | `docs/ARCHITECTURE.md` adalah dokumen bersama | `docs/ARCHITECTURE.md` | Ketua dev | Tertunda |
| T-12 | 2026-11-29 | Route Portal di branch POR menulis langsung `role:mahasiswa,dosen,admin_fasilitas,admin_portal` (16 route). Setelah merge, peran baru FAC (pengurus organisasi, keamanan, pemeliharaan, pimpinan) mendapat 403 di Portal, termasuk pusat notifikasi. Ganti dengan `'role:'.implode(',', Role::ALL)` untuk route semua peran | Berkas milik POR; diselesaikan saat merge (panduan integrasi bagian 4a) | `app/Modules/Portal/routes/web.php` | Rekan POR, saat merge | Selesai (`a18adf3`, PR #2; diverifikasi V10) |
| T-14 | 2026-11-29 | Temuan di modul Advisor saat verifikasi PR #4, untuk rekan ADV (rincian `docs/fac/instruksi-adv.md`): A-1 `advisor:sync-akademik` memakai `withoutOverlapping()` tanpa batas (pola DEF-05); A-2 `pengurus_organisasi` harus mendapat semua fitur mahasiswa di Advisor (keputusan ketua dev); A-3 halaman awal Staf ULT dan Staf Akademik; A-4 uji peramban lintas modul ADV | Berkas milik ADV (A-3 menyentuh `app/Core/Models/User.php`) | `app/Modules/Advisor/**`, `app/Core/Models/User.php` | Rekan ADV | Selesai (PR #7 `4dbe8b8`, 531 tes lulus) |
| T-13 | 2026-11-29 | Temuan di modul Portal saat verifikasi integrasi, untuk rekan POR: (a) beranda menandai notifikasi Penting hanya dengan warna tag (aturan proyek dan WCAG 1.4.1: informasi tidak boleh hanya lewat warna); (b) kartu "Kegiatan terdekat" merangkai metadata dengan titik tengah (`13.00 WIB · Ruang Seminar A2.5`), dilarang aturan desain 24 Nov; (c) `PortalSeeder` belum dipanggil dari `DatabaseSeeder`, sehingga `migrate:fresh --seed` tidak mengisi pengumuman, kategori helpdesk, dan FAQ | Berkas milik POR | `app/Modules/Portal/resources/views/livewire/dashboard.blade.php`, `database/seeders/DatabaseSeeder.php` | Rekan POR | Selesai (PR #8 `22237f3`) |
| T-11 | 2026-11-29 | Tambahkan `position: relative` pada kelas `.scroll-x` agar teks `sr-only` (absolute) di dalam tabel tidak memperlebar halaman di 360 px (penyebab DEF-04). Facility sudah memperbaikinya di view sendiri; tabel modul lain yang memakai `.scroll-x` dengan `sr-only` di dalamnya berisiko sama | `resources/css/app.css` adalah berkas bersama | `resources/css/app.css` (kelas `.scroll-x`) | Ketua dev | Tertunda |
| T-04 | 2026-11-28 | Hapus branch lokal `develop`, `feature/fac`, `feature/adv`, `feature/por` yang dibuat saat fondasi (belum pernah di-push, isinya sama dengan `main`) | Menunggu konfirmasi ketua dev | (git lokal) | Ketua dev | Tertunda |

## B. Perubahan bersama yang sudah ada di FAC (dikomunikasikan saat merge)

Perubahan ini terlanjur masuk sebelum aturan di atas berlaku. Semuanya **aditif**, jadi konflik yang mungkin muncul umumnya hanya berupa "dua orang menambah baris di tempat yang sama"; penyelesaiannya adalah mempertahankan keduanya.

| File | Isi perubahan FAC | Kemungkinan bentrok dengan | Cara menyelesaikan bila konflik |
|---|---|---|---|
| `app/Modules/Portal/routes/web.php` | Route beranda Portal memakai `Role::ALL` (agar peran baru tidak kena 403) | POR | Pertahankan `role:'.implode(',', Role::ALL)` dan route baru milik POR |
| `app/Modules/Portal/Services/NotificationService.php`, `Models/Notification.php` | Simpan `level` dan `idempotency_key` dengan `createOrFirst` | POR | Pertahankan logika idempoten; tambahkan perubahan POR di sekitarnya |
| `app/Modules/Portal/Database/Migrations/2026_11_28_100001_...` | Migrasi baru: kolom `level`, `idempotency_key` (unique) | POR (bila menambah kolom yang sama) | Pakai salah satu migrasi; jangan dobel kolom |
| `app/Modules/Portal/resources/views/livewire/dashboard.blade.php` | Tag "Penting" pada notifikasi | POR (beranda akan diganti) | Boleh diganti total oleh POR; cukup pertahankan tampilan tingkat Penting |
| `app/Core/Contracts/Events/NotificationRequested.php` | Parameter opsional `level`, `idempotency_key` | POR, ADV | Pemanggilan lama tetap berlaku; jangan hapus parameter baru |
| `app/Core/Models/Role.php`, `config/filkomhub.php` | 4 peran baru dan daftar unit | POR, ADV (bila menambah peran) | Gabungkan kedua daftar |
| `database/seeders/UserSeeder.php`, `database/factories/UserFactory.php` | 9 akun demo, kolom `unit` | POR, ADV | Gabungkan daftar akun |
| `resources/views/components/icon.blade.php` | Ikon tambahan | Siapa pun | Gabungkan daftar ikon |
| `resources/views/components/page-header.blade.php`, `banner.blade.php`, `sulur-pojok.blade.php`, `dayline*.blade.php` | Prop `back`, slot `heading`; komponen baru (garis waktu dipindah dari Facility ke komponen bersama) | Rendah | Pertahankan prop baru |
| `app/Core/Contracts/RoomSnapshotProvider.php`, `UpcomingEventProvider.php`, `FacilityLinks.php`, `Data/RoomSnapshot.php`, `Data/UpcomingEvent.php`, `SsoUnavailable.php` | Kontrak baru (file baru) | Tidak ada | – |
| `resources/views/auth/login.blade.php`, `app/Core/Http/Controllers/AuthController.php`, `app/Core/Services/DummySsoProvider.php`, `routes/web.php` | Halaman masuk sesuai prototipe, simulasi SSO down, panel "Hari ini di FILKOM" | Rendah | Pertahankan versi FAC |
| `docker-compose.yml`, `docker/php/entrypoint.sh` | Service `scheduler`, `storage:link` | Rendah | Pertahankan keduanya |

## C. Urutan merge yang disarankan

1. Rekan POR dan ADV memastikan branch mereka berbasis `origin/main` commit `4a36cd0` (fondasi baru), bukan `1adef48`.
2. Gabungkan `FAC` ke `main` lebih dulu karena berisi perubahan bersama (bagian B).
3. Rekan menarik `main` ke branch mereka (`git pull origin main`), selesaikan konflik memakai tabel B, lalu lanjut.
4. Kerjakan item bagian A yang statusnya berubah menjadi `Siap dikerjakan`.
