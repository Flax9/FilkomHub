# Instruksi untuk rekan POR setelah integrasi FAC dan POR

Dari ketua dev, 29 November 2026. Modul Facility (FAC) dan Portal (POR) sudah digabung ke `main`
lewat PR #1 dan PR #2. Dokumen ini menjelaskan apa yang berubah di branch `feature/por`, langkah
wajib sebelum lanjut bekerja, dan sisa pekerjaan di modul Portal.

## 1. Yang berubah di branch `feature/por`

Saat menggabungkan `main` (sudah berisi FAC) ke `feature/por`, ketua dev menyelesaikan konflik di
commit `a18adf3`. Perubahan pada kode Portal:

| Berkas | Perubahan | Alasan |
|---|---|---|
| `app/Modules/Portal/Models/Notification.php`, `Services/NotificationService.php`, `resources/views/livewire/dashboard.blade.php` | Tetap **versi POR** | Versi POR sudah idempoten dan membaca `level` serta `idempotency_key` dari event |
| `app/Modules/Portal/routes/web.php` | 16 route `role:mahasiswa,dosen,admin_fasilitas,admin_portal` diganti `'role:'.implode(',', Role::ALL)`, ditambah `use App\Core\Models\Role;` | FAC menambah 4 peran (pengurus organisasi, petugas keamanan, petugas pemeliharaan, pimpinan). Tanpa perubahan ini mereka mendapat 403 di Portal, termasuk pusat notifikasi |
| `app/Modules/Portal/Database/Migrations/2026_11_28_100001_add_level_and_idempotency_to_portal_notifications.php` (milik FAC) | Dihapus | Kolom `level` dan `idempotency_key` sudah dibuat migrasi POR `2026_11_28_100100_create_portal_full_schema.php`; bila keduanya ada, `migrate:fresh` gagal |

Hasil verifikasi di `main`: 253 tes lulus (1007 assertion), uji antarmuka FAC 112/112, email
notifikasi Penting dari FAC terkirim lewat `DeliverNotificationEmailJob`, dan keempat peran baru bisa
membuka semua halaman Portal. Rincian di `docs/fac/panduan-integrasi.md` bagian 4a dan 5a.

## 2. Langkah wajib sebelum lanjut bekerja

`feature/por` di laptopmu tertinggal dari `main`. Jalankan sekali:

```bash
git checkout feature/por
git pull origin feature/por
git pull origin main
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan test
```

Hasil yang diharapkan: pull kedua *fast-forward* tanpa konflik, dan tes **253 passed**.
`migrate:fresh` mengosongkan database development.

Bila ada pekerjaan lokal yang belum di-push, commit dulu sebelum `git pull`. Bila muncul konflik di
`routes/web.php`, pertahankan `Role::ALL` (lihat bagian 3).

## 3. Yang tidak boleh diubah kembali

| Hal | Akibat bila diubah |
|---|---|
| `Role::ALL` di route Portal untuk semua peran | Peran baru mendapat 403 di Portal |
| Migrasi FAC `..._100001_...` jangan dibuat ulang | `migrate:fresh` gagal: kolom sudah ada |
| Properti event `NotificationRequested`: `level` dan `idempotency_key` (nama persis) | Notifikasi dari Facility kehilangan tingkat Penting dan bisa tercatat ganda |
| Listener `StoreRequestedNotification` tetap `ShouldQueue` dengan `$afterCommit = true` | FAC-AC-03.4: booking tidak boleh gagal atau menunggu saat Portal bermasalah |
| Kategori helpdesk `ruang` dan `kerusakan` tidak membuat tiket | FAC-AC-02.7 dan POR-F-38 |

## 4. Sisa pekerjaan di modul Portal

### T-09 · Tautan helpdesk ke formulir Facility (FAC-AC-02.7, POR-F-38)

**Kondisi sekarang.** `PortalSeeder` baris 107–108 mengisi `redirect_url` kategori `ruang` dan
`kerusakan` dengan `/facility`. Tombol "Lanjut ke formulir Facility" di `ticket-create.blade.php`
baris 52 membuka halaman awal Facility, bukan formulirnya, dan tanpa banner "Diarahkan dari helpdesk".

**Yang diminta.** Pakai kontrak Core `App\Core\Contracts\FacilityLinks` (sudah terdaftar di container;
panduan lengkap di `docs/fac/kontrak-portal.md`):

| Kategori | Panggil | Hasil |
|---|---|---|
| `ruang` | `$links->bookingForm($kodeRuang, FacilityLinks::SOURCE_HELPDESK)` | `/facility/booking/baru?ruang=F2.3&asal=helpdesk`; tanpa kode ruang ke pencarian ruang |
| `kerusakan` | `$links->damageReportForm($kodeRuang, FacilityLinks::SOURCE_HELPDESK)` | `/facility/kerusakan?ruang=F2.3&asal=helpdesk` |

`$kodeRuang` boleh `null` bila helpdesk tidak menanyakan ruang.

Salah satu cara: di `TicketCreate::render()` (dan bila perlu `HelpCenter`), setelah
`previewRouting()`, ganti `redirect_url` untuk dua slug itu dengan hasil `FacilityLinks`:

```php
use App\Core\Contracts\FacilityLinks;

$links = app(FacilityLinks::class);
$url = match ($category->slug) {
    'ruang' => $links->bookingForm(null, FacilityLinks::SOURCE_HELPDESK),
    'kerusakan' => $links->damageReportForm(null, FacilityLinks::SOURCE_HELPDESK),
    default => $routing['redirect_url'],
};
```

`$category` adalah `TicketCategory` yang dipilih (kolom `slug` diisi `PortalSeeder`). Bila memakai
`FacilityLinks`, isian `redirect_url` kedua kategori di seeder boleh dibiarkan sebagai penanda
"kategori pengalihan". Jangan `use App\Modules\Facility\...`, karena
`tests/Core/ModuleBoundaryTest.php` akan gagal; cukup kontrak di `App\Core\Contracts`.

**Tes yang diminta** (di `tests/Modules/Portal/`):

1. Memilih kategori `ruang` menghasilkan tautan `/facility/booking/baru?asal=helpdesk` (atau dengan `ruang=` bila diisi).
2. Memilih kategori `kerusakan` menghasilkan tautan `/facility/kerusakan?asal=helpdesk`.
3. Untuk kedua kategori, tidak ada baris baru di `portal.tickets`.

### T-13a · Tingkat Penting di beranda hanya ditandai warna

`dashboard.blade.php` baris 134: tag sumber ("Facility") berubah merah bila `level === 'Penting'`,
tanpa tulisan. Aturan aksesibilitas proyek (WCAG 1.4.1) melarang informasi hanya lewat warna.

Saran: kembalikan tag sumber ke warnanya sendiri, lalu tambahkan tag bertulisan, misalnya
`@if ($notification->level === 'Penting') <x-tag tone="bad">Penting</x-tag> @endif` di samping judul,
seperti di pusat notifikasi.

### T-13b · Titik tengah di "Kegiatan terdekat"

`dashboard.blade.php` baris 171 menampilkan `13.00 WIB · Ruang Seminar A2.5`. Aturan desain
(CLAUDE.md, review prototipe 24 Nov) melarang metadata dirangkai dengan titik tengah.

Saran: jadikan dua item terpisah dengan `gap`, misalnya ikon jam + "13.00 WIB" dan ikon lokasi +
"Ruang Seminar A2.5", atau pasangan label–nilai `<dl>`.

### T-13c · `PortalSeeder` belum dipanggil dari `DatabaseSeeder`

`database/seeders/DatabaseSeeder.php` hanya memanggil `RoleSeeder`, `UserSeeder`, `FacilitySeeder`,
sehingga `migrate:fresh --seed` tidak mengisi pengumuman, kategori helpdesk, dan FAQ.

Saran: tambahkan `\App\Modules\Portal\Database\Seeders\PortalSeeder::class` setelah `FacilitySeeder`.
Seeder ini sudah dicoba dengan akun demo FAC dan berjalan normal. Karena `DatabaseSeeder` berkas
bersama, sebutkan perubahan ini di deskripsi PR.

## 5. Cara mengirim

1. Kerjakan di `feature/por`, tanpa branch baru.
2. Sebelum push:
   ```bash
   docker compose exec app php artisan test
   docker compose exec app vendor/bin/pint --test
   ```
   Semua tes lulus dan Pint bersih.
3. Bila mengubah view, bangun ulang aset dari host (bukan dari container): `npm run build`.
4. Push ke `feature/por`, lalu buka PR `feature/por` ke `main`. Di deskripsi PR, sebutkan T-09 dan
   T-13 yang dikerjakan.
5. Ketua dev menjalankan ulang uji antarmuka FAC (`tests/Modules/Facility/Browser/uji-antarmuka.mjs`)
   sebelum merge, karena beberapa skenario FAC memeriksa beranda dan pusat notifikasi Portal.

| Butir | Prioritas | Perkiraan |
|---|---|---|
| Langkah wajib (bagian 2) | Segera | 5 menit |
| T-09 | Tinggi (AC Facility belum tertutup) | Sekitar 1–2 jam termasuk tes |
| T-13a, T-13b | Sedang (aksesibilitas dan konsistensi desain) | Kurang dari 1 jam |
| T-13c | Sedang | 5 menit |
