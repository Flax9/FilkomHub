# Panduan integrasi FAC, POR, dan ADV ke main (draf)

Status: **DRAF**, disusun 29 Nov 2026 untuk langkah *Integrasi sistem* sebelum Langkah 2 (testing).
Belum ada merge, branch baru, atau push yang dilakukan. Semua perintah di bawah dijalankan oleh
pemilik branch masing-masing.

## 1. Kondisi awal

| Hal | Kondisi per 29 Nov 2026 |
|---|---|
| Titik cabang fondasi | `main` commit `4a36cd0` (fondasi Laravel 12) |
| Branch FAC | 27 commit di atas `4a36cd0`, sudah di-push ke `origin/FAC` sampai `2e9ddd7` (commit uji D menyusul) |
| Branch POR dan ADV | Dikerjakan rekan, belum di-push ke GitHub |
| Branch lokal tidak terpakai | `develop`, `feature/fac`, `feature/adv`, `feature/por` (isinya sama dengan `main`, lihat T-04) |
| Aturan branch | Tanpa branch tambahan; tiap anggota hanya di branch modulnya |

## 2. Prasyarat sebelum merge

| No | Prasyarat | Penanggung jawab | Cara memeriksa |
|---|---|---|---|
| 1 | Branch POR dan ADV berbasis `4a36cd0`, bukan fondasi lama `1adef48` | Rekan POR, ADV | `git merge-base --is-ancestor 4a36cd0 HEAD && echo ok` di branch masing-masing |
| 2 | Branch POR dan ADV sudah di-push | Rekan POR, ADV | `git ls-remote --heads origin` memuat kedua branch |
| 3 | Tes di branch masing-masing lulus dan Pint bersih | Semua | `docker compose exec app php artisan test` lalu `docker compose exec app vendor/bin/pint --test` |
| 4 | Tes batas modul lulus | Semua | `docker compose exec app php artisan test tests/Core/ModuleBoundaryTest.php` |
| 5 | Commit hasil uji D di FAC sudah di-push | Ketua dev | `git log origin/FAC -1` sama dengan `git log FAC -1` |

Bila prasyarat 1 tidak terpenuhi, rekan memindahkan pekerjaannya ke atas fondasi baru lebih dulu
(`git rebase --onto 4a36cd0 1adef48 <branch>`), karena isi fondasi lama berbeda jauh.

## 3. Urutan merge

FAC digabung lebih dulu karena memuat perubahan bersama (peran, kontrak, notifikasi, komponen)
yang dibutuhkan modul lain.

| Urutan | Langkah | Oleh | Perintah atau cara |
|---|---|---|---|
| 1 | Buka PR `FAC` → `main` di GitHub, judul `feat(fac): modul Facility I1–I6 dan perubahan Core pendukung` | Ketua dev | Lewat situs GitHub (disarankan, ada jejak review) |
| 2 | Periksa PR: tidak ada konflik karena `main` belum berubah sejak `4a36cd0` | Ketua dev | Tampilan PR "This branch has no conflicts" |
| 3 | Merge PR (pilih *Create a merge commit* agar riwayat iterasi FAC tetap terbaca) | Ketua dev | Tombol merge di GitHub |
| 4 | Rekan POR menarik `main` ke branch-nya | Rekan POR | `git checkout POR` lalu `git pull origin main` |
| 5 | Selesaikan konflik memakai tabel bagian 4, jalankan tes, push | Rekan POR | `docker compose exec app php artisan test` lalu `git push origin POR` |
| 6 | PR `POR` → `main`, merge | Ketua dev | Lewat GitHub |
| 7 | Rekan ADV menarik `main` (sudah berisi FAC dan POR), selesaikan konflik, push | Rekan ADV | `git checkout ADV`, `git pull origin main`, tes, `git push origin ADV` |
| 8 | PR `ADV` → `main`, merge | Ketua dev | Lewat GitHub |
| 9 | Branch FAC menarik `main` agar sejajar untuk Langkah 2 | Ketua dev | `git checkout FAC` lalu `git pull origin main` |
| 10 | Verifikasi integrasi (bagian 5) | Ketua dev | Lihat bagian 5 |

Nama branch rekan (`POR`, `ADV`) menyesuaikan nama sebenarnya.

## 4. Berkas bersama yang diubah FAC dan cara menyelesaikan konflik

Semua perubahan FAC di luar modul Facility bersifat **aditif**. Konflik yang mungkin muncul umumnya
"dua orang menambah baris di tempat yang sama"; penyelesaiannya mempertahankan keduanya.

| Berkas | Isi perubahan FAC | Risiko bentrok | Cara menyelesaikan |
|---|---|---|---|
| `app/Core/Models/Role.php`, `config/filkomhub.php` | 4 peran baru (pengurus organisasi, keamanan, pemeliharaan, pimpinan), konstanta `Role::ALL`, daftar unit | Tinggi bila POR/ADV menambah peran | Gabungkan kedua daftar; `Role::ALL` harus memuat semua peran |
| `database/seeders/UserSeeder.php`, `database/factories/UserFactory.php` | 9 akun demo, kolom `unit`, state `role($role, $unit)` | Tinggi | Gabungkan daftar akun; nama akun FAC dipakai buku uji, jangan diubah |
| `database/migrations/2026_11_28_000001_add_unit_to_core_users.php`, `app/Core/Models/User.php` | Kolom `core.users.unit`, `unitLabel()`, dan halaman awal peran keamanan/pemeliharaan diarahkan ke Facility | Sedang (bila rekan mengubah peta halaman awal per peran) | Pertahankan; gabungkan peta halaman awal; kolom baru di `core.users` lewat migrasi terpisah |
| `app/Core/Contracts/Events/NotificationRequested.php` | Parameter opsional `level`, `idempotency_key` | Sedang | Pemanggilan lama tetap berlaku; jangan hapus parameter baru |
| `app/Modules/Portal/Services/NotificationService.php`, `Models/Notification.php`, migrasi `..._add_level_and_idempotency_to_portal_notifications.php` | Simpan `level` dan `idempotency_key` dengan `createOrFirst` | Tinggi dengan POR | Pertahankan logika idempoten; tambahkan perubahan POR di sekitarnya; jangan dobel kolom |
| `app/Modules/Portal/resources/views/livewire/dashboard.blade.php` | Tag "Penting" pada notifikasi | Tinggi dengan POR (beranda akan diganti) | Boleh diganti total oleh POR, asal tingkat Penting tetap tampil |
| `app/Modules/Portal/routes/web.php` | Beranda memakai `Role::ALL` | Sedang dengan POR | Pertahankan `role:'.implode(',', Role::ALL)` dan route baru POR |
| `app/Core/Contracts/SsoProvider.php`, `SsoUnavailable.php`, `app/Core/Services/DummySsoProvider.php`, `app/Core/Http/Controllers/AuthController.php`, `routes/web.php`, `resources/views/auth/login.blade.php` | Halaman masuk sesuai prototipe, simulasi SSO down, panel "Hari ini di FILKOM" | Rendah | Pertahankan versi FAC |
| `app/Core/Contracts/RoomSnapshotProvider.php`, `UpcomingEventProvider.php`, `FacilityLinks.php`, `Data/RoomSnapshot.php`, `Data/UpcomingEvent.php` | Kontrak baru (berkas baru) | Tidak ada | – |
| `resources/views/layouts/app.blade.php` | 3 baris: keterangan unit admin di menu profil | Sedang | Pertahankan baris FAC dan perubahan rekan |
| `resources/views/components/icon.blade.php` | Ikon tambahan | Sedang | Gabungkan daftar ikon |
| `resources/views/components/page-header.blade.php`, `banner.blade.php`, `dayline.blade.php`, `dayline-legend.blade.php`, `sulur-pojok.blade.php` | Prop `back`, slot `heading`, komponen baru | Rendah | Pertahankan prop dan komponen baru |
| `docker-compose.yml`, `docker/php/entrypoint.sh` | Service `scheduler`, `storage:link` | Rendah | Pertahankan keduanya |
| `tests/Core/SsoLoginTest.php`, `tests/Modules/Portal/NotificationRequestedTest.php` | Tes tambahan | Rendah | Pertahankan semua tes |
| `docs/ARCHITECTURE.md` | Catatan kontrak baru (sebagian; sisanya T-10) | Rendah | Gabungkan |
| `TESTING.md` (root) | Log pengujian FAC | Rendah bila modul lain punya log sendiri | Sepakati: satu berkas bersama dengan bagian per modul, atau berkas per modul |

Setelah konflik diselesaikan, selalu jalankan `docker compose exec app php artisan migrate:fresh --seed`
di lingkungan lokal untuk memastikan urutan migrasi dari ketiga modul tidak saling bertabrakan.

## 5. Verifikasi integrasi di main

| No | Pemeriksaan | Perintah | Lulus bila |
|---|---|---|---|
| V1 | Stack bisa dibangun dari nol | `docker compose up -d --build` | Semua service Up |
| V2 | Migrasi dan seeder ketiga modul | `docker compose exec app php artisan migrate:fresh --seed` | Tanpa galat |
| V3 | Seluruh tes | `docker compose exec app php artisan test` | Semua lulus |
| V4 | Batas modul | `docker compose exec app php artisan test tests/Core/ModuleBoundaryTest.php` | Lulus |
| V5 | Gaya kode | `docker compose exec app vendor/bin/pint --test` | Bersih |
| V6 | Aset | `npm run build` (dari host, lihat T-06) | Berhasil |
| V7 | Uji antarmuka FAC | `cd tests/Modules/Facility/Browser` lalu `npm install` lalu `node uji-antarmuka.mjs` | Hasil sama dengan putaran terakhir di `docs/fac/log-uji-d-putaran-2.md` |
| V8 | Alur lintas modul | Manual: notifikasi Facility muncul di beranda Portal; menu tiap peran tidak saling hilang; helpdesk Portal mengarah ke formulir Facility (bila T-09 sudah) | Sesuai |

## 6. Setelah integrasi

Item di `docs/fac/catatan-tertunda.md` yang menunggu berkas bersama bisa dikerjakan setelah main stabil:
T-03 (README/CONTRIBUTING), T-05 (varian tombol), T-06 (node_modules), T-07 (badge menu), T-08 (log 403
semua modul), T-10 (ARCHITECTURE.md), T-11 (`.scroll-x`). T-01 dan T-09 dikerjakan rekan POR. T-04
(hapus branch lokal) bisa langsung setelah merge FAC.

## 7. Keputusan yang dibutuhkan

| No | Keputusan | Pilihan |
|---|---|---|
| 1 | Tambahkan langkah *Integrasi sistem* ke `docs/fac/rencana-phase2.md` sebelum Langkah 2 | Setuju / tidak |
| 2 | Cara merge | PR di GitHub (disarankan) / merge lokal lalu push |
| 3 | Urutan POR dan ADV setelah FAC | POR dulu (paling banyak bersinggungan dengan FAC) / ADV dulu / siapa yang siap lebih dulu |
| 4 | `TESTING.md` | Satu berkas bersama per modul / berkas terpisah per modul |
| 5 | Jadwal koordinasi dengan rekan untuk push branch | Ditentukan ketua dev |
