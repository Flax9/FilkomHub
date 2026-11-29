# Panduan integrasi FAC, POR, dan ADV ke main (draf)

Status: **FAC, POR, dan ADV sudah di `main`** (29 Nov 2026): PR #1 FAC (`a6ce66a`), PR #2 POR (`264938c`),
PR #4 ADV (`fd563e1`), terverifikasi di bagian 5a dan 5b. Revisi pasca-integrasi: PR #7 ADV (`4dbe8b8`) dan
PR #8 POR (`22237f3`), terverifikasi di TESTING.md T-LOG-29. Semua perintah dijalankan oleh pemilik
branch masing-masing.

## 1. Kondisi awal

| Hal | Kondisi per 29 Nov 2026 |
|---|---|
| Titik cabang fondasi | `main` commit `4a36cd0` (fondasi Laravel 12) |
| Branch FAC | Di atas `4a36cd0`; `origin/FAC` baru sampai I4, sisanya (I5a sampai matriks AC) menunggu push ketua dev |
| Branch POR | **Sudah di-push** sebagai `origin/feature/por` (`dff8458`, 1 commit di atas `4a36cd0`). Diperiksa 29 Nov, lihat bagian 4a |
| Branch ADV | PR #4 dari fork `Rahmat14032003/filkomhub:feature/adv`, sudah memuat FAC + POR; di-merge 29 Nov (`fd563e1`) |
| Branch lokal tidak terpakai | `develop`, `feature/fac`, `feature/adv`, `feature/por` (isinya sama dengan `main`, lihat T-04) |
| Aturan branch | Tanpa branch tambahan; tiap anggota hanya di branch modulnya |

## 2. Prasyarat sebelum merge

| No | Prasyarat | Penanggung jawab | Cara memeriksa |
|---|---|---|---|
| 1 | Branch POR dan ADV berbasis `4a36cd0`, bukan fondasi lama `1adef48` (POR: **terpenuhi**) | Rekan POR, ADV | `git merge-base --is-ancestor 4a36cd0 HEAD && echo ok` di branch masing-masing |
| 2 | Branch POR dan ADV sudah di-push (POR: **terpenuhi**, `feature/por`) | Rekan POR, ADV | `git ls-remote --heads origin` memuat kedua branch |
| 3 | Tes di branch masing-masing lulus dan Pint bersih | Semua | `docker compose exec app php artisan test` lalu `docker compose exec app vendor/bin/pint --test` |
| 4 | Tes batas modul lulus | Semua | `docker compose exec app php artisan test tests/Core/ModuleBoundaryTest.php` |
| 5 | Semua commit FAC sudah di-push | Ketua dev | `git log origin/FAC -1` sama dengan `git log FAC -1` |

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

Nama branch rekan menyesuaikan nama sebenarnya: POR memakai `feature/por`.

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

## 4a. Hasil pemeriksaan branch POR (29 Nov 2026)

Diperiksa tanpa mengubah working tree: `git merge-tree --write-tree FAC origin/feature/por`, lalu membaca
berkas POR yang bersinggungan dengan FAC. Branch POR berbasis `4a36cd0` (prasyarat 1 terpenuhi).

**Konflik teks (4 berkas, semuanya di modul Portal)**

| Berkas | Isi bentrok | Cara menyelesaikan |
|---|---|---|
| `app/Modules/Portal/Services/NotificationService.php` | FAC: `store()` dengan `createOrFirst`. POR: `store()` + `create()` dengan kategori, preferensi, dan kanal email | **Ambil versi POR.** POR sudah idempoten (cek kunci dan tangkap pelanggaran unique `23505`) dan membaca `level` serta `idempotency_key` dari event, yang namanya sama persis dengan properti event versi FAC |
| `app/Modules/Portal/Models/Notification.php` | Daftar `$fillable` | Ambil versi POR (sudah memuat `level`, `category`, `idempotency_key`) |
| `app/Modules/Portal/resources/views/livewire/dashboard.blade.php` | FAC: tag Penting di kartu notifikasi. POR: beranda baru | Ambil versi POR, asal tingkat Penting tetap terlihat (POR punya tab dan hitungan "Penting") |
| `app/Modules/Portal/routes/web.php` | FAC: `use Role` dan `Role::ALL` di beranda. POR: route baru | Ambil versi POR, lalu terapkan baris di bawah (konflik peran) |

**Konflik yang tidak terdeteksi git (wajib diselesaikan saat merge)**

| No | Masalah | Akibat bila dibiarkan | Cara menyelesaikan |
|---|---|---|---|
| K1 | Migrasi FAC `2026_11_28_100001_add_level_and_idempotency_to_portal_notifications.php` dan migrasi POR `2026_11_28_100100_create_portal_full_schema.php` sama-sama menambah kolom `level` dan `idempotency_key` ke `portal.notifications` | `migrate:fresh` gagal: *column "level" already exists* | **Hapus migrasi FAC** `..._100001_...` saat merge; migrasi POR sudah mencakupnya (ditambah `category`) |
| K2 | 16 route Portal di POR menulis langsung `role:mahasiswa,dosen,admin_fasilitas,admin_portal` | Arif (pengurus organisasi), Joko (keamanan), Agus (pemeliharaan), Wahyu (pimpinan) mendapat 403 di Portal, termasuk pusat notifikasi. UI-FAC-19 dan UI-FAC-54 akan gagal | Ganti dengan `'role:'.implode(',', Role::ALL)` untuk route semua peran (T-12). Route `role:admin_portal` tetap |
| K3 | Beranda Portal diganti total oleh POR (pencarian pengumuman, filter, kartu baru), dan seeder Portal menambah pengumuman serta tiket contoh | Skenario uji antarmuka FAC yang memeriksa beranda Portal (UI-FAC-22, 37, 40, 53, 54, 61, 66, 67) bisa gagal karena letak lonceng atau daftar notifikasi berubah | Jalankan ulang V7; sesuaikan selektor dan harapan di skrip uji (bukan kode aplikasi) bila hanya tampilan yang berbeda |

**Yang sudah sesuai**

| Hal | Keterangan |
|---|---|
| Email notifikasi Penting (FAC-AC-03.5) | POR punya `DeliverNotificationEmailJob` dan `NotificationChannelResolver`: tingkat Penting selalu dikirim ke aplikasi dan email. Tidak perlu perubahan di FAC |
| Idempotensi (FAC-AC-03.3) | Unique index `idempotency_key` dan pengecekan kunci di `NotificationService::create()` |
| Listener antrean (FAC-AC-03.4) | `StoreRequestedNotification` tetap `ShouldQueue` dengan `afterCommit` |
| Seeder Portal | Mencari pengguna berdasarkan peran, tidak bergantung pada daftar akun demo |
| Helpdesk ke Facility (T-09) | Sudah ada pengalihan, tetapi ke `/facility` tanpa ruang dan banner; disempurnakan dengan `FacilityLinks` setelah merge |
| Kalender untuk halaman masuk (T-01) | Belum ada `UpcomingEventProvider` di POR; kotak kegiatan tetap "Belum ada kegiatan terjadwal" |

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
| V9 | Email notifikasi Penting dari FAC (FAC-AC-03.5) | Tolak satu pengajuan, lalu periksa `portal.notification_deliveries` (kanal `email`) dan log mail | Ada baris kanal email berstatus terkirim untuk penerima |
| V10 | Peran baru FAC bisa membuka Portal (K2) | Masuk sebagai Arif, Joko, Agus, Wahyu, lalu buka `/portal` dan pusat notifikasi | Tidak ada 403 |
| V8 | Alur lintas modul | Manual: notifikasi Facility muncul di beranda Portal; menu tiap peran tidak saling hilang; helpdesk Portal mengarah ke formulir Facility (bila T-09 sudah) | Sesuai |

## 5a. Hasil verifikasi FAC + POR (29 Nov 2026)

Konflik POR diselesaikan ketua dev di `feature/por` (`a18adf3`) sesuai bagian 4a: versi POR untuk 4 berkas
Portal, migrasi FAC `..._100001_...` dihapus (K1), 16 route Portal memakai `Role::ALL` (K2).

| No | Hasil | Keterangan |
|---|---|---|
| V1 | Lulus | Semua service Up |
| V2 | Lulus | `migrate:fresh --seed` tanpa galat (migrasi FAC, POR, ADV); `PortalSeeder` dijalankan terpisah juga lulus |
| V3 | Lulus | 253 tes, 1007 assertion |
| V4 | Lulus | Bagian dari V3 |
| V5 | Lulus | Pint bersih |
| V6 | Lulus | `npm run build` dari host; CSS 31,3 kB menjadi 35,8 kB karena kelas Tailwind dari view POR. **Wajib dijalankan sebelum V7** |
| V7 | Lulus | Putaran 1: 111/112 (UI-FAC-37, beranda baru tidak menulis "Penting", K3); skrip disesuaikan; putaran 2: 112/112; putaran 3 setelah V6: 112/112 (bukti final) |
| V8 | Lulus (setelah PR #8) | Notifikasi Facility tampil di beranda dan pusat notifikasi Portal; menu Portal dan Fasilitas tampil bersama; helpdesk ke formulir Facility lewat `FacilityLinks` (T-09 selesai) |
| V9 | Lulus | Notifikasi Penting dari FAC terkirim ke aplikasi dan email (log mail) |
| V10 | Lulus | Arif, Joko, Agus, Wahyu: 200 di 7 halaman Portal, 403 di halaman admin Portal |

## 5b. Hasil verifikasi ADV (PR #4, 29 Nov 2026)

Sebelum merge, PR #4 digabung lokal ke `main` dalam *detached HEAD* (tanpa branch baru) dan diuji; setelah
merge, verifikasi diulang di FAC yang sudah sinkron dengan `main`.

| No | Hasil | Keterangan |
|---|---|---|
| Konflik | Tidak ada | `git merge-tree` bersih; folder Facility dan Portal tidak diubah ADV; area bersama aditif (2 peran, 3 akun demo, kontrak `AcademicRecords`, `LEVELS`, `AdvisorSeeder`, service `ai-service`) |
| V1 | Lulus | `docker compose up -d --build`; `ai-service` sehat dengan model `risk-a-v2` dan `career-b-v2` |
| V2 | Lulus | `migrate:fresh --seed` termasuk `AdvisorSeeder` |
| V3 | Lulus | 513 tes sebelum merge; **517 tes, 2693 assertion** setelah KD-12 |
| V5 | Lulus | Pint bersih (314 berkas) |
| V6 | Lulus | CSS 39,3 kB |
| V7 | Lulus | Sebelum merge 111/112: UI-FAC-01 mengharuskan tepat 9 akun demo, ADV menambah 3; skrip diubah menjadi minimal 9. Putaran final di `main` + KD-12: **112/112** (14.22–14.42) |
| V10 | Lulus | Semua peran (termasuk Staf ULT dan Staf Akademik) 200 di Portal |
| pytest `ai-service` | Lulus | 92 lulus, 2 dilewati |

Catatan untuk rekan ADV ada di `docs/fac/instruksi-adv.md` (A-1 kunci penjadwal pola DEF-05, A-2
pengurus organisasi diperlakukan seperti mahasiswa, A-3 halaman awal staf, A-4 uji peramban).

## 6. Setelah integrasi

Item di `docs/fac/catatan-tertunda.md` yang menunggu berkas bersama bisa dikerjakan setelah main stabil:
T-03 (README/CONTRIBUTING), T-05 (varian tombol), T-06 (node_modules), T-07 (badge menu), T-08 (log 403
semua modul), T-10 (ARCHITECTURE.md), T-11 (`.scroll-x`). T-01 dan T-09 dikerjakan rekan POR. T-04
(hapus branch lokal) bisa langsung setelah merge FAC.

## 7. Keputusan yang dibutuhkan

| No | Keputusan | Pilihan |
|---|---|---|
| 1 | Tambahkan langkah *Integrasi sistem* ke `docs/fac/rencana-phase2-FAC.md` sebelum Langkah 2 | Setuju / tidak |
| 2 | Cara merge | PR di GitHub (disarankan) / merge lokal lalu push |
| 3 | Urutan POR dan ADV setelah FAC | POR dulu (sudah di-push dan paling banyak bersinggungan dengan FAC; disarankan) / ADV dulu / siapa yang siap lebih dulu |
| 4 | `TESTING.md` | Satu berkas bersama per modul / berkas terpisah per modul |
| 5 | Jadwal koordinasi dengan rekan untuk push branch | Ditentukan ketua dev |
| 6 | Siapa menyelesaikan konflik POR (bagian 4a) | Rekan POR saat menarik `main` (sesuai urutan bagian 3) / ketua dev bersama rekan POR |
