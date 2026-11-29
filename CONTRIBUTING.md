# Panduan kontribusi FilkomHub

Tiga anggota tim mengerjakan tiga modul secara paralel. Aturan di bawah menjaga agar pekerjaan satu orang tidak merusak pekerjaan orang lain.

## 1. Kepemilikan folder

| Anggota | Boleh mengubah | Branch |
|---|---|---|
| Pemilik FAC | `app/Modules/Facility/**`, `tests/Modules/Facility/**` | `feature/fac` |
| Pemilik ADV | `app/Modules/Advisor/**`, `tests/Modules/Advisor/**`, `ai-service/**` (layanan AI Advisor) | `feature/adv` |
| Pemilik POR | `app/Modules/Portal/**`, `tests/Modules/Portal/**` | `feature/por` |

**Setiap anggota hanya mengubah folder modulnya sendiri.** Jangan mengedit modul lain meskipun perubahannya kecil. Bila Anda butuh sesuatu dari modul lain, minta lewat kontrak (bagian 2).

## 2. Perubahan bersama (Core, Contracts, konfigurasi)

Yang termasuk bersama:

- `app/Core/**`, termasuk `app/Core/Contracts` (interface dan event antarmodul)
- `resources/views/layouts`, `resources/views/components`, `resources/css`, `tailwind.config.js`
- `database/migrations` (schema dan tabel core), `database/seeders`
- `config/`, `bootstrap/`, `routes/web.php`, `docker/`, `docker-compose.yml`, `composer.json`, `package.json`, `phpunit.xml`
  (termasuk definisi service `ai-service` di `docker-compose.yml`; isi folder `ai-service/` sendiri adalah wilayah ADV)

Aturannya:

1. Perubahan bersama dikirim sebagai **PR terpisah** dari PR fitur, dengan judul berawalan `core:`, misalnya `core: tambah field level di NotificationRequested`.
2. PR itu **wajib di-review dan disetujui minimal 1 anggota lain** sebelum merge.
3. Mengubah kontrak yang sudah dipakai (mengganti nama, menghapus field, mengubah tipe) harus disepakati semua modul pemakai. Lebih aman menambah field opsional daripada mengubah yang ada.
4. Setelah PR core masuk `develop`, setiap anggota me-rebase atau merge `develop` ke branch modulnya.

## 3. Aturan kode

- PSR-12, dirapikan dengan `vendor/bin/pint` sebelum commit.
- Alur berlapis: Controller/Livewire → Service → Model. Komponen Livewire hanya menangani input dan tampilan.
- Model memakai schema modulnya (`$table = 'portal.tickets'`). Dilarang join atau foreign key antar schema modul.
- Jangan `use App\Modules\<ModulLain>\...`. Kirim event dari `app/Core/Contracts/Events` atau pakai interface di `app/Core/Contracts`.
- Migrasi baru diletakkan di `app/Modules/<Modul>/Database/Migrations`, dengan nama tabel ber-schema.
- Route baru ditulis di `app/Modules/<Modul>/routes/web.php` dan selalu diberi middleware `role:...`.
- View modul dipanggil dengan namespace (`facility::...`) dan memakai layout `layouts.app`.
- Bahasa antarmuka, komentar, dan pesan commit: Indonesia.

## 4. Alur kerja Git

```bash
git checkout feature/fac && git pull
git checkout -b feature/fac-cari-ruang      # opsional: cabang kecil per fitur
# ... kerjakan, lalu:
docker compose exec app vendor/bin/pint
docker compose exec app php artisan test
git commit -m "feat(fac): pencarian ruang berdasarkan waktu"
git push -u origin feature/fac-cari-ruang   # lalu buka PR ke develop
```

- Format commit: `<tipe>(<modul>): <ringkasan>`. Tipe: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`. Modul: `fac`, `adv`, `por`, `core`.
- PR ke `develop` harus lolos tes dan Pint. `main` hanya menerima merge dari `develop` untuk demo atau rilis.
- Jangan commit `.env`, `vendor/`, `node_modules/`, atau `public/build/`.

## 5. Checklist PR

- [ ] Hanya mengubah folder modul sendiri (atau ini PR `core:` yang terpisah)
- [ ] Tidak ada join atau foreign key lintas schema, dan tidak ada `use` ke modul lain
- [ ] Route baru memakai middleware `role:`
- [ ] Ada tes untuk perilaku baru, dan `php artisan test` hijau
- [ ] `vendor/bin/pint` sudah dijalankan
- [ ] Tampilan memakai komponen dan token yang ada
