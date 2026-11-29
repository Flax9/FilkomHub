# Instruksi untuk rekan ADV setelah integrasi ke main

Dari ketua dev, 29 November 2026. Modul Advisor (ADV) dan `ai-service` sudah digabung ke `main` lewat
PR #4 (`fd563e1`). Dokumen ini berisi hasil verifikasi ketua dev, langkah wajib setelah merge, dan
sisa pekerjaan di modul Advisor.

## 1. Hasil verifikasi PR #4

Diverifikasi sebelum merge pada hasil gabungan `main` (FAC + POR) dengan PR #4, lalu diulang di `main`
setelah merge.

| Pemeriksaan | Hasil |
|---|---|
| Konflik dengan `main` | Tidak ada, termasuk konflik yang tidak terdeteksi git (migrasi, peran, akun demo, event notifikasi) |
| Docker dan `ai-service` | Semua service menyala; `/health` memuat `risk-a-v2` dan `career-b-v2` |
| PHPUnit | 513 lulus sebelum merge; 517 lulus setelah perubahan akses staf di Facility (bagian 3) |
| pytest `ai-service` | 92 lulus, 2 dilewati |
| Pint | Lulus |
| Akses Portal | Semua peran, termasuk Staf ULT dan Staf Akademik, bisa membuka Portal |
| Uji antarmuka FAC (112 skenario) | Lulus setelah skrip UI-FAC-01 disesuaikan dengan 3 akun demo ADV |

Terima kasih: perubahan area bersama di PR #4 rapi dan aditif, dan bagian penyelesaian konflik di
deskripsi PR sangat membantu.

## 2. Langkah wajib setelah merge

```bash
git checkout feature/adv
git pull upstream main          # fork: sinkronkan dengan Flax9/FilkomHub main
git push origin feature/adv
docker compose up -d --build    # semua anggota: service ai-service baru
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan test
```

Hasil yang diharapkan: tes **517 passed**. Sampaikan juga ke anggota lain bahwa `app`, `queue`, dan
`scheduler` kini menunggu `ai-service` sehat, jadi start pertama setelah build lebih lama.

## 3. Perubahan dari FAC yang menyentuh peran ADV

Atas keputusan ketua dev (KD-12 FAC), **Staf ULT dan Staf Akademik boleh memakai Facility seperti
dosen**: mencari dan membooking ruang (langsung Disetujui bila ruang tidak perlu persetujuan) serta
melapor kerusakan. Mereka tetap tidak bisa membuka halaman admin, laporan utilisasi, atau verifikasi
keamanan. Perubahan hanya di `app/Modules/Facility/FacilityAccess.php`; menu Facility akan muncul di
sidebar kedua peran itu.

## 4. Sisa pekerjaan di modul Advisor

### A-1 · Kunci penjadwal `advisor:sync-akademik` bisa tertahan 24 jam

`app/Modules/Advisor/AdvisorServiceProvider.php:62`:

```php
$schedule->command('advisor:sync-akademik')->dailyAt('02:00')->withoutOverlapping();
```

`withoutOverlapping()` tanpa angka memasang kunci 1440 menit (24 jam). Bila penjadwal mati di tengah
sinkron (restart container, deploy, koneksi database putus), kunci tertinggal di Redis dan sinkron
berikutnya bisa terlewat. FAC mengalami hal yang sama (DEF-05, `docs/fac/defect-log.md`) saat container
scheduler di-restart.

Usulan: `->withoutOverlapping(60)` (masa kunci 60 menit, jauh di atas lama sinkron normal), lalu tambah
tes seperti `tests/Modules/Facility/SchedulerLockTest.php` yang memeriksa `expiresAt` dan bahwa kunci
yang tertinggal lepas sendiri.

### A-2 · Pengurus organisasi harus mendapat semua fitur mahasiswa di Advisor

Keputusan ketua dev: peran `pengurus_organisasi` (contoh akun demo: **Arif Nugroho**) adalah mahasiswa,
jadi diperlakukan **sama seperti mahasiswa** di Advisor: dasbor studi, rencana studi, portofolio, early
warning, prediksi risiko, dan rekomendasi.

Sekarang Arif mendapat 403 di semua halaman Advisor. Yang perlu disesuaikan:

| Tempat | Perubahan |
|---|---|
| `app/Modules/Advisor/routes/web.php` | Setiap `role:mahasiswa` dan `role:mahasiswa,dosen` ditambah `pengurus_organisasi` (route `/`, `/rencana-studi`, `/portofolio`, `/portofolio/{document}/berkas`, `/rekomendasi`) |
| Menu Advisor di `AdvisorServiceProvider` | Tampil untuk `pengurus_organisasi` |
| Pemeriksaan peran di komponen Livewire, layanan, dan kebijakan akses | Perlakukan `pengurus_organisasi` sebagai mahasiswa (misalnya lewat satu daftar konstanta, seperti `FacilityAccess` di FAC) |
| Sinkron data akademik, early warning, prediksi risiko | Ikut memproses `pengurus_organisasi` |
| Adapter data akademik dummy | Punya data untuk NIM Arif `225150700111014`, agar dasbornya tidak kosong |
| Tes | Akses semua halaman mahasiswa untuk `pengurus_organisasi`, dan early warning terkirim ke Arif bila kriterianya terpenuhi |

### A-3 · Halaman awal Staf ULT dan Staf Akademik

Setelah masuk, Dewi Anggraini (Staf ULT) dan Hendra Wijaya (Staf Akademik) diarahkan ke beranda Portal,
bukan ke halaman kerjanya. Usulan di `app/Core/Models/User.php`, `homeRoute()`:

| Peran | Halaman awal |
|---|---|
| `staf_ult` | `/advisor/verifikasi-portofolio` |
| `staf_akademik` | `/advisor/regulasi` |

`User.php` adalah berkas bersama (Core). FAC sudah memakai pola yang sama untuk petugas keamanan dan
pemeliharaan; tambahkan baris baru tanpa mengubah baris yang ada, dan sebutkan di deskripsi PR.

### A-4 · Uji peramban lintas modul untuk ADV

Deskripsi PR #4 bagian 5 menyebut uji peramban lintas modul setelah merge belum dijalankan. Jalankan
uji peramban ADV di `main` (dasbor, rencana studi, portofolio, rekomendasi, halaman Dosen PA, Staf ULT,
Staf Akademik) pada 360 px dan desktop, lalu catat hasilnya di dokumen uji ADV.

## 5. Cara mengirim

1. Kerjakan di `feature/adv` (fork), tanpa branch baru.
2. Sebelum push: `php artisan test` lulus semua, `vendor/bin/pint --test` bersih, `npm run build` dari
   host bila mengubah view.
3. Buka PR `feature/adv` ke `Flax9/FilkomHub:main`, sebutkan butir A-1 s.d. A-4 yang dikerjakan dan
   perubahan berkas bersama (A-3).
4. Ketua dev menjalankan ulang uji antarmuka FAC sebelum merge.

| Butir | Prioritas | Perkiraan |
|---|---|---|
| Langkah wajib (bagian 2) | Segera | 10 menit (termasuk build `ai-service`) |
| A-2 pengurus organisasi | Tinggi (keputusan ketua dev, memengaruhi akun demo saat presentasi) | 1–2 jam termasuk tes |
| A-1 kunci penjadwal | Sedang | 30 menit termasuk tes |
| A-3 halaman awal staf | Rendah | 15 menit |
| A-4 uji peramban | Sedang | Sesuai cakupan |
