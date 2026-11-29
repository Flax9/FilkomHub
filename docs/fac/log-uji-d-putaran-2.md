# Log uji antarmuka FAC (uji D otomatis), putaran 2 dan verifikasi

Dicatat 29 Nov 2026 oleh Claude Code. Berkas ini merekam putaran kedua uji antarmuka otomatis
(setelah perbaikan dari `docs/fac/draf-perbaikan-uji-d.md`) beserta putaran ketiga yang memverifikasi
perbaikan skrip atas temuan putaran kedua. Hasil akhir per skenario juga sudah diisikan ke kolom Hasil
di `docs/fac/uji-antarmuka.md`.

## 1. Ringkasan

| Putaran | Waktu (WIB) | Lulus | Lulus dengan catatan | Gagal | Diblokir | Keterangan |
|---|---|---|---|---|---|---|
| 1 | 29 Nov, ±01.05–01.25 | 52 | 6 | 54 | – | Mayoritas bug skrip (selektor menu, tombol kirim, jeda Livewire) dan efek berantai. Dianalisis di `draf-perbaikan-uji-d.md` |
| 2 | 29 Nov, 01.54–02.14 | 100 | 8 | 4 | 0 | Setelah perbaikan skrip, DEF-03, DEF-04. Sisa 4 gagal dibahas di bagian 2 |
| 3 | 29 Nov, 02.15–02.35 | **104** | **8** | **0** | **0** | Setelah 3 perbaikan skrip; tidak ada perubahan kode aplikasi di antara putaran 2 dan 3 |

Total 112 pemeriksaan: 105 skenario UI (UI-FAC-01 s.d. 105) dan 7 pemeriksaan database (DB-FAC-01 s.d. 07).
Setiap putaran diawali `php artisan migrate:fresh --seed` di database development.

| Atribut | Isi |
|---|---|
| Penguji | Claude Code, otomatis lewat Playwright 1.65.1 dengan Chromium 1248 (headless) |
| Skrip | `tests/Modules/Facility/Browser/uji-antarmuka.mjs` dan `lib.mjs`; jalankan dengan `cd tests/Modules/Facility/Browser`, `npm install`, `node uji-antarmuka.mjs` |
| Lingkungan | Docker Compose lokal, http://localhost:8080, branch `FAC` |
| Hari uji | Minggu, sehingga "besok" jatuh di Senin 30 Nov (lihat catatan hari Minggu di buku uji) |
| Bukti | Screenshot JPG (kualitas 55) per skenario, `UI-FAC-92.csv`, `UI-FAC-93.xlsx`, dan `hasil.json` di `docs/fac/bukti-uji/` (121 berkas, ±7,6 MB) |
| Batasan | Bukan UAT pengguna. Penilaian visual hanya dari screenshot. Berkas CSV/XLSX diperiksa secara program, belum dibuka di Excel. Kontrol bawaan browser tampil berformat Inggris/AS di Chromium headless |

## 2. Kegagalan putaran 2 dan penanganannya

| ID | Gejala | Akar penyebab (terverifikasi) | Jenis | Penanganan |
|---|---|---|---|---|
| UI-FAC-53 | Pengajuan Arif tidak menjadi Kedaluwarsa dalam 100 detik (status tetap Diajukan) | `php artisan schedule:list` menunjukkan `facility:expire-bookings` "Has Mutex" sejak 01.58.04, tepat saat UI-FAC-27 mematikan PostgreSQL lalu me-restart container scheduler. Kunci `withoutOverlapping()` tanpa batas berlaku 24 jam di Redis, sehingga perintah dilewati terus | **Bug aplikasi (DEF-05)**, dipicu oleh uji | Dicatat sebagai DEF-05 (status Baru, belum diperbaiki sesuai arahan). Skrip menjalankan `php artisan schedule:clear-cache` setelah restart di UI-FAC-27 agar skenario berikutnya tetap menguji kedaluwarsa |
| DB-FAC-01 | Baris audit `booking.expire` tidak ada | Efek berantai dari UI-FAC-53 | Efek berantai | Ikut UI-FAC-53 |
| UI-FAC-62 | F2.3 tidak kembali "Kosong 15.00–17.00" setelah diaktifkan | Skrip UI-FAC-53 hanya menggeser `starts_at` pengajuan Arif ke sekarang, tanpa `ends_at`. Karena tidak kedaluwarsa, pengajuan membentang dari 29 Nov 02.01 sampai 30 Nov 19.30 dan menutupi slot Senin 15–17 | Bug skrip + efek berantai | Skrip menggeser `ends_at` juga (sekarang + 89 menit) |
| UI-FAC-99 | `getByRole('button', { name: 'Batal' })` cocok 3 tombol | Pencocokan nama sebagian juga mengenai "Batalkan" dan "Batalkan seri ini dan seterusnya" | Bug skrip | Pakai `exact: true` |

## 3. Defect aplikasi dari uji D

| ID | Ringkasan | Severity | Status | Bukti |
|---|---|---|---|---|
| DEF-03 | Kode ruang huruf kecil di tautan (`?ruang=f2.3`) tidak dikenali di Lapor kerusakan, formulir booking (404), dan Verifikasi booking | Minor, P2 | **Diverifikasi** (UI-FAC-84 lulus di putaran 2 dan 3; 3 tes regresi PHPUnit lulus) | [UI-FAC-84.jpg](bukti-uji/UI-FAC-84.jpg) |
| DEF-04 | Kelola ruang bisa digulir mendatar di 360 px (lebar dokumen 700 px) | Minor, P2 | **Diverifikasi** (UI-FAC-65 lulus di putaran 2 dan 3) | [UI-FAC-65.jpg](bukti-uji/UI-FAC-65.jpg) |
| DEF-05 | Kunci penjadwal `withoutOverlapping()` berlaku 24 jam; bila penjadwal berhenti di tengah perintah, kedaluwarsa pengajuan dan pengingat berhenti sampai 24 jam | Major, P2 | **Diverifikasi** setelah uji D: `withoutOverlapping(5)` untuk perintah tiap menit dan `withoutOverlapping(30)` untuk sinkronisasi, plus tes (TESTING.md T-LOG-25) | `php artisan schedule:list` "Has Mutex" |

Rincian lengkap di `docs/fac/defect-log.md`.

## 4. Perubahan yang dibuat dalam putaran ini

| Jenis | Berkas | Isi |
|---|---|---|
| Aplikasi (DEF-03) | `app/Modules/Facility/Livewire/DamageReportPage.php`, `BookingForm.php`, `SecurityVerification.php` | Kode ruang dari URL dinormalkan ke huruf besar di `mount()` |
| Aplikasi (DEF-04) | `app/Modules/Facility/resources/views/livewire/room-management.blade.php` | Pembungkus tabel `scroll-x relative` |
| Tes regresi | `tests/Modules/Facility/BookingFlowTest.php`, `SecurityVerificationTest.php`, `DamageReportTest.php` | Satu tes per halaman untuk kode huruf kecil; ketiga berkas lulus (14, 7, 12 tes) |
| Skrip uji | `tests/Modules/Facility/Browser/lib.mjs`, `uji-antarmuka.mjs` | Selektor menu `<aside>`, tombol kirim dalam `<main>`, menunggu unggahan dan respons Livewire, status Diblokir, `UPDATE` harus tepat 1 baris, info dipisah dari catatan, `ends_at` di UI-FAC-53, `exact` di UI-FAC-99, `schedule:clear-cache` di UI-FAC-27 |
| Buku uji | `docs/fac/uji-antarmuka.md` | Harapan UI-FAC-19, 46, 51, 66, 70 diperbarui; kolom Hasil dan Catatan diisi |
| Catatan tertunda | `docs/fac/catatan-tertunda.md` | T-11: `position: relative` di `.scroll-x` bersama (`app.css`) |

## 5. Catatan "lulus dengan catatan" (putaran 3)

| ID | Catatan | Tindak lanjut |
|---|---|---|
| UI-FAC-26 | Dijalankan 02.19 WIB, di luar jam operasional; panel menampilkan "Belum ada ruang kosong saat ini" (benar) | Jalankan satu skenario di hari kerja 07.00–09.59 bila perlu bukti "Kosong sekarang sampai 10.00" |
| UI-FAC-36, 39, 49 | Penyesuaian jam karena hari uji Minggu, sesuai catatan buku uji | Tidak perlu |
| UI-FAC-46, 51 | Pengajuan dari UI-FAC-35 dan 36 ikut tampil di antrean karena dijalankan berurutan; sudah sesuai buku uji yang diperbarui | Bisa diubah menjadi keterangan (info) di skrip berikutnya |
| UI-FAC-92, 93 | Isi berkas diperiksa secara program | Buka `bukti-uji/UI-FAC-92.csv` dan `UI-FAC-93.xlsx` di Excel (pengecekan manual) |

## 6. Pengamatan visual (bukan defect)

| Pengamatan | Lokasi | Catatan |
|---|---|---|
| Kontrol pilih berkas ("Choose File"), tanggal (12/02/2026), dan jam (12:00 PM) tampil berformat Inggris/AS | Lapor kerusakan, formulir booking, Jadwal perawatan | Kontrol bawaan browser mengikuti bahasa browser; Chromium headless mengabaikan locale id-ID. Periksa di browser berbahasa Indonesia saat UAT |
| Kolom nama ruang di tabel Kelola ruang sempit pada 360 px (metadata terlipat per kata) | [UI-FAC-65.jpg](bukti-uji/UI-FAC-65.jpg) | Tetap terbaca dan tanpa gulir halaman; bisa ditinjau saat refinement (Langkah 3) |

## 7. Hasil per skenario

Kolom "Putaran 2" untuk perbandingan; kolom "Putaran 3" adalah hasil akhir. Keterangan memuat catatan
penyimpangan dan isi hasil pemeriksaan database.

| ID | Judul | Putaran 2 | Putaran 3 | Keterangan | Bukti |
|---|---|---|---|---|---|
| UI-FAC-01 | Pemilih akun SSO dummy | Lulus | Lulus | – | [UI-FAC-01.jpg](bukti-uji/UI-FAC-01.jpg) |
| UI-FAC-02 | Menu Ruang membuka Cari ruang | Lulus | Lulus | – | [UI-FAC-02.jpg](bukti-uji/UI-FAC-02.jpg) |
| UI-FAC-03 | C1.2 nonaktif dengan alasan | Lulus | Lulus | – | [UI-FAC-03.jpg](bukti-uji/UI-FAC-03.jpg) |
| UI-FAC-04 | Jadwal kuliah memblokir F2.3 Senin 10–12 | Lulus | Lulus | – | [UI-FAC-04.jpg](bukti-uji/UI-FAC-04.jpg) |
| UI-FAC-05 | Perawatan F4.8 hari ini | Lulus | Lulus | – | [UI-FAC-05.jpg](bukti-uji/UI-FAC-05.jpg) |
| UI-FAC-06 | F2.3 besok terpakai | Lulus | Lulus | – | [UI-FAC-06.jpg](bukti-uji/UI-FAC-06.jpg) |
| UI-FAC-07 | A2.5 lusa menunggu persetujuan | Lulus | Lulus | – | [UI-FAC-07.jpg](bukti-uji/UI-FAC-07.jpg) |
| UI-FAC-08 | Di luar jam operasional E3.2 dan G1.4 | Lulus | Lulus | – | [UI-FAC-08.jpg](bukti-uji/UI-FAC-08.jpg) |
| UI-FAC-09 | Filter kapasitas 40 dan Sound system | Lulus | Lulus | – | [UI-FAC-09.jpg](bukti-uji/UI-FAC-09.jpg) |
| UI-FAC-10 | Filter tanpa hasil dan reset | Lulus | Lulus | – | [UI-FAC-10.jpg](bukti-uji/UI-FAC-10.jpg) |
| UI-FAC-11 | Jam selesai sebelum mulai | Lulus | Lulus | – | [UI-FAC-11.jpg](bukti-uji/UI-FAC-11.jpg) |
| UI-FAC-12 | URL filter bisa dibagikan | Lulus | Lulus | – | [UI-FAC-12.jpg](bukti-uji/UI-FAC-12.jpg) |
| UI-FAC-13 | Garis waktu dan legenda | Lulus | Lulus | – | [UI-FAC-13.jpg](bukti-uji/UI-FAC-13.jpg) |
| UI-FAC-14 | Detail G1.4 | Lulus | Lulus | – | [UI-FAC-14.jpg](bukti-uji/UI-FAC-14.jpg) |
| UI-FAC-15 | Grid per jam G1.4 hari Senin | Lulus | Lulus | – | [UI-FAC-15.jpg](bukti-uji/UI-FAC-15.jpg) |
| UI-FAC-16 | Tautan kembali ke Cari ruang | Lulus | Lulus | – | [UI-FAC-16.jpg](bukti-uji/UI-FAC-16.jpg) |
| UI-FAC-17 | Tombol booking muncul (I2) | Lulus | Lulus | – | [UI-FAC-17.jpg](bukti-uji/UI-FAC-17.jpg) |
| UI-FAC-18 | Admin portal ditolak dari Facility | Lulus | Lulus | – | [UI-FAC-18.jpg](bukti-uji/UI-FAC-18.jpg) |
| UI-FAC-19 | Petugas keamanan masuk | Lulus | Lulus | – | [UI-FAC-19.jpg](bukti-uji/UI-FAC-19.jpg) |
| UI-FAC-20 | Unit admin di menu profil | Lulus | Lulus | – | [UI-FAC-20.jpg](bukti-uji/UI-FAC-20.jpg) |
| UI-FAC-21 | Cari ruang di 360 px | Lulus | Lulus | – | [UI-FAC-21.jpg](bukti-uji/UI-FAC-21.jpg) |
| UI-FAC-22 | Regresi beranda Portal | Lulus | Lulus | – | [UI-FAC-22.jpg](bukti-uji/UI-FAC-22.jpg) |
| UI-FAC-23 | Halaman masuk sesuai prototipe | Lulus | Lulus | – | [UI-FAC-23.jpg](bukti-uji/UI-FAC-23.jpg) |
| UI-FAC-24 | Simulasi SSO down | Lulus | Lulus | – | [UI-FAC-24.jpg](bukti-uji/UI-FAC-24.jpg) |
| UI-FAC-25 | Pulihkan SSO | Lulus | Lulus | – | [UI-FAC-25.jpg](bukti-uji/UI-FAC-25.jpg) |
| UI-FAC-26 | Panel Hari ini di FILKOM | Lulus dengan catatan | Lulus dengan catatan | Dijalankan pukul 02:19 WIB di luar jam operasional, sehingga kotak ruang menampilkan "Belum ada ruang kosong saat ini" (perilaku benar). Kasus "Kosong sekarang sampai …" teruji di tes otomatis RoomSearchTest. | [UI-FAC-26.jpg](bukti-uji/UI-FAC-26.jpg) |
| UI-FAC-27 | Halaman masuk saat database mati | Lulus | Lulus | – | [UI-FAC-27.jpg](bukti-uji/UI-FAC-27.jpg) |
| UI-FAC-28 | Pilih ruang ini membuka formulir | Lulus | Lulus | – | [UI-FAC-28.jpg](bukti-uji/UI-FAC-28.jpg) |
| UI-FAC-29 | Kolom wajib kosong | Lulus | Lulus | – | [UI-FAC-29.jpg](bukti-uji/UI-FAC-29.jpg) |
| UI-FAC-30 | Bentrok jadwal kuliah | Lulus | Lulus | – | [UI-FAC-30.jpg](bukti-uji/UI-FAC-30.jpg) |
| UI-FAC-31 | Batas pengajuan H-2 | Lulus | Lulus | – | [UI-FAC-31.jpg](bukti-uji/UI-FAC-31.jpg) |
| UI-FAC-32 | Di luar jam operasional E3.2 | Lulus | Lulus | – | [UI-FAC-32.jpg](bukti-uji/UI-FAC-32.jpg) |
| UI-FAC-33 | Melebihi kapasitas F4.8 | Lulus | Lulus | – | [UI-FAC-33.jpg](bukti-uji/UI-FAC-33.jpg) |
| UI-FAC-34 | Booking berhasil dalam tiga layar | Lulus | Lulus | – | [UI-FAC-34.jpg](bukti-uji/UI-FAC-34.jpg) |
| UI-FAC-37 | Notifikasi Penting di Portal | Lulus | Lulus | – | [UI-FAC-37.jpg](bukti-uji/UI-FAC-37.jpg) |
| UI-FAC-35 | Ruang perlu persetujuan | Lulus | Lulus | – | [UI-FAC-35.jpg](bukti-uji/UI-FAC-35.jpg) |
| UI-FAC-36 | Booking organisasi selalu lewat persetujuan | Lulus dengan catatan | Lulus dengan catatan | Hari uji Minggu: memakai 18.00–19.30 sesuai catatan buku uji, karena 15.30–17.00 bentrok dengan booking contoh F2.3 hari Senin. | [UI-FAC-36.jpg](bukti-uji/UI-FAC-36.jpg) |
| UI-FAC-38 | Ubah waktu ke jam bentrok | Lulus | Lulus | – | [UI-FAC-38.jpg](bukti-uji/UI-FAC-38.jpg) |
| UI-FAC-39 | Ubah waktu berhasil | Lulus dengan catatan | Lulus dengan catatan | Hari uji Minggu: memakai 19.30–21.00, karena 17.00–19.00 bentrok dengan pengajuan Arif 18.00–19.30 dari UI-FAC-36. | [UI-FAC-39.jpg](bukti-uji/UI-FAC-39.jpg) |
| UI-FAC-40 | Batalkan booking | Lulus | Lulus | – | [UI-FAC-40.jpg](bukti-uji/UI-FAC-40.jpg) |
| UI-FAC-41 | Tautan notifikasi menyorot booking | Lulus | Lulus | – | [UI-FAC-41.jpg](bukti-uji/UI-FAC-41.jpg) |
| UI-FAC-42 | Petugas keamanan tidak bisa membooking | Lulus | Lulus | – | [UI-FAC-42.jpg](bukti-uji/UI-FAC-42.jpg) |
| UI-FAC-43 | Formulir dan Booking saya di 360 px | Lulus | Lulus | – | [UI-FAC-43.jpg](bukti-uji/UI-FAC-43.jpg) |
| UI-FAC-44 | Hendra masuk ke antrean | Lulus | Lulus | – | [UI-FAC-44.jpg](bukti-uji/UI-FAC-44.jpg) |
| UI-FAC-45 | Penanda bentrok dan prioritas akademik | Lulus | Lulus | – | [UI-FAC-45.jpg](bukti-uji/UI-FAC-45.jpg) |
| UI-FAC-46 | Antrean Sari hanya unit Sarpras | Lulus dengan catatan | Lulus dengan catatan | Antrean berisi 3 pengajuan, bukan hanya A2.5 milik Arif: pengajuan dari skenario I2 (UI-FAC-35 dan 36) ikut tampil karena dijalankan berurutan. Pengajuan unit Lab (G1.4) tetap tidak tampil, sesuai AC-04.2. | [UI-FAC-46.jpg](bukti-uji/UI-FAC-46.jpg) |
| UI-FAC-47 | Pemesan bersaing pada pengajuan menunggu | Lulus | Lulus | – | [UI-FAC-47.jpg](bukti-uji/UI-FAC-47.jpg) |
| UI-FAC-48 | Prioritas akademik di antrean Sari | Lulus | Lulus | – | [UI-FAC-48.jpg](bukti-uji/UI-FAC-48.jpg) |
| UI-FAC-49 | Ruang langsung disetujui tidak bisa bersaing | Lulus dengan catatan | Lulus dengan catatan | Hari uji Minggu: pengajuan Arif F2.3 Senin 18.00–19.30 sudah dibuat di UI-FAC-36, jadi dipakai ulang (tidak dibuat ganda). | [UI-FAC-49.jpg](bukti-uji/UI-FAC-49.jpg) |
| UI-FAC-50 | Tolak wajib beralasan | Lulus | Lulus | – | [UI-FAC-50.jpg](bukti-uji/UI-FAC-50.jpg) |
| UI-FAC-51 | Setujui tanpa penolakan otomatis | Lulus dengan catatan | Lulus dengan catatan | Antrean tersisa 2 pengajuan (dari UI-FAC-35 dan 36), bukan 0: data skenario I2 ikut tampil karena dijalankan berurutan. | [UI-FAC-51.jpg](bukti-uji/UI-FAC-51.jpg) |
| UI-FAC-52 | Setujui dengan penolakan otomatis | Lulus | Lulus | – | [UI-FAC-52.jpg](bukti-uji/UI-FAC-52.jpg) |
| UI-FAC-53 | Pengajuan kedaluwarsa | Gagal | Lulus | – | [UI-FAC-53.jpg](bukti-uji/UI-FAC-53.jpg) |
| UI-FAC-54 | Notifikasi keputusan ke pemesan | Lulus | Lulus | – | [UI-FAC-54.jpg](bukti-uji/UI-FAC-54.jpg) |
| UI-FAC-55 | Akses antrean dan tampilan 360 px | Lulus | Lulus | – | [UI-FAC-55.jpg](bukti-uji/UI-FAC-55.jpg) |
| DB-FAC-01 | Audit keputusan I3 | Gagal | Lulus | Hasil: booking.reject\|Sari Wulandari; booking.approve\|Sari Wulandari; booking.approve\|Hendra Kurniawan; booking.auto_reject\|Hendra Kurniawan; booking.expire\|sistem | – |
| UI-FAC-56 | Kelola ruang unit Sarpras | Lulus | Lulus | – | [UI-FAC-56.jpg](bukti-uji/UI-FAC-56.jpg) |
| UI-FAC-57 | Validasi tambah ruang | Lulus | Lulus | – | [UI-FAC-57.jpg](bukti-uji/UI-FAC-57.jpg) |
| UI-FAC-58 | Tambah ruang F3.7 | Lulus | Lulus | – | [UI-FAC-58.jpg](bukti-uji/UI-FAC-58.jpg) |
| UI-FAC-59 | Ubah aturan F4.8 | Lulus | Lulus | – | [UI-FAC-59.jpg](bukti-uji/UI-FAC-59.jpg) |
| UI-FAC-60 | Nonaktifkan F2.3 | Lulus | Lulus | – | [UI-FAC-60.jpg](bukti-uji/UI-FAC-60.jpg) |
| UI-FAC-61 | Pemesan terdampak penonaktifan | Lulus | Lulus | – | [UI-FAC-61.jpg](bukti-uji/UI-FAC-61.jpg) |
| UI-FAC-62 | Aktifkan kembali F2.3 | Gagal | Lulus | – | [UI-FAC-62.jpg](bukti-uji/UI-FAC-62.jpg) |
| UI-FAC-63 | Kelola ruang unit Lab | Lulus | Lulus | – | [UI-FAC-63.jpg](bukti-uji/UI-FAC-63.jpg) |
| UI-FAC-64 | Akses kelola dan persetujuan ditolak | Lulus | Lulus | – | [UI-FAC-64.jpg](bukti-uji/UI-FAC-64.jpg) |
| UI-FAC-65 | Kelola ruang di 360 px | Lulus | Lulus | – | [UI-FAC-65.jpg](bukti-uji/UI-FAC-65.jpg) |
| DB-FAC-02 | Audit kelola ruang dan akses | Lulus | Lulus | Jumlah baris: 12 | – |
| UI-FAC-66 | Pengingat 1 jam sebelum mulai | Lulus | Lulus | – | [UI-FAC-66.jpg](bukti-uji/UI-FAC-66.jpg) |
| UI-FAC-67 | Pengingat tidak dikirim dua kali | Lulus | Lulus | – | [UI-FAC-67.jpg](bukti-uji/UI-FAC-67.jpg) |
| DB-FAC-03 | Penanda pengingat direset saat waktu diubah | Lulus | Lulus | Hasil: 2026-11-30 10:00\|kosong | [DB-FAC-03.jpg](bukti-uji/DB-FAC-03.jpg) |
| UI-FAC-68 | Keamanan masuk ke verifikasi | Lulus | Lulus | – | [UI-FAC-68.jpg](bukti-uji/UI-FAC-68.jpg) |
| UI-FAC-69 | Booking sah E3.2 dengan data minimum | Lulus | Lulus | – | [UI-FAC-69.jpg](bukti-uji/UI-FAC-69.jpg) |
| UI-FAC-70 | Pengajuan menunggu bukan booking sah | Lulus | Lulus | – | [UI-FAC-70.jpg](bukti-uji/UI-FAC-70.jpg) |
| UI-FAC-71 | Ruang nonaktif tanpa booking sah | Lulus | Lulus | – | [UI-FAC-71.jpg](bukti-uji/UI-FAC-71.jpg) |
| UI-FAC-72 | Verifikasi hanya untuk keamanan | Lulus | Lulus | – | [UI-FAC-72.jpg](bukti-uji/UI-FAC-72.jpg) |
| UI-FAC-73 | Verifikasi di 360 px | Lulus | Lulus | – | [UI-FAC-73.jpg](bukti-uji/UI-FAC-73.jpg) |
| DB-FAC-04 | Audit pemeriksaan keamanan | Lulus | Lulus | Pemeriksaan: E3.2\|1\|Joko Susilo; A2.5\|0\|Joko Susilo; A2.5\|0\|Joko Susilo; C1.2\|0\|Joko Susilo; E3.2\|1\|Joko Susilo | – |
| UI-FAC-74 | Lapor kerusakan dari detail ruang | Lulus | Lulus | – | [UI-FAC-74.jpg](bukti-uji/UI-FAC-74.jpg) |
| UI-FAC-75 | Validasi laporan | Lulus | Lulus | – | [UI-FAC-75.jpg](bukti-uji/UI-FAC-75.jpg) |
| UI-FAC-76 | Validasi berkas foto | Lulus | Lulus | – | [UI-FAC-76.jpg](bukti-uji/UI-FAC-76.jpg) |
| UI-FAC-77 | Laporan dengan foto terkirim | Lulus | Lulus | – | [UI-FAC-77.jpg](bukti-uji/UI-FAC-77.jpg) |
| UI-FAC-78 | Antrean perbaikan | Lulus | Lulus | – | [UI-FAC-78.jpg](bukti-uji/UI-FAC-78.jpg) |
| UI-FAC-79 | Proses laporan | Lulus | Lulus | – | [UI-FAC-79.jpg](bukti-uji/UI-FAC-79.jpg) |
| UI-FAC-80 | Selesai dan tutup laporan | Lulus | Lulus | – | [UI-FAC-80.jpg](bukti-uji/UI-FAC-80.jpg) |
| UI-FAC-81 | Akses laporan dan antrean | Lulus | Lulus | – | [UI-FAC-81.jpg](bukti-uji/UI-FAC-81.jpg) |
| UI-FAC-82 | Laporan dan antrean di 360 px | Lulus | Lulus | – | [UI-FAC-82.jpg](bukti-uji/UI-FAC-82.jpg) |
| DB-FAC-05 | Riwayat laporan kerusakan | Lulus | Lulus | Hasil: Selesai\|t\|t\|Baru\|Rani Putri Lestari; Selesai\|t\|t\|Diproses\|Agus Setiawan; Selesai\|t\|t\|Selesai\|Agus Setiawan | – |
| UI-FAC-83 | Tamu dari helpdesk kembali ke formulir | Lulus | Lulus | – | [UI-FAC-83.jpg](bukti-uji/UI-FAC-83.jpg) |
| UI-FAC-84 | Kode ruang huruf kecil dari tautan | Lulus | Lulus | – | [UI-FAC-84.jpg](bukti-uji/UI-FAC-84.jpg) |
| UI-FAC-85 | Asal helpdesk diteruskan dari pencarian | Lulus | Lulus | – | [UI-FAC-85.jpg](bukti-uji/UI-FAC-85.jpg) |
| UI-FAC-86 | Tanpa asal tidak ada banner | Lulus | Lulus | – | [UI-FAC-86.jpg](bukti-uji/UI-FAC-86.jpg) |
| UI-FAC-87 | Pimpinan bukan pelapor | Lulus | Lulus | – | [UI-FAC-87.jpg](bukti-uji/UI-FAC-87.jpg) |
| UI-FAC-88 | Laporan utilisasi pimpinan | Lulus | Lulus | – | [UI-FAC-88.jpg](bukti-uji/UI-FAC-88.jpg) |
| UI-FAC-89 | Filter unit Laboratorium | Lulus | Lulus | – | [UI-FAC-89.jpg](bukti-uji/UI-FAC-89.jpg) |
| UI-FAC-90 | Periode tidak valid | Lulus | Lulus | – | [UI-FAC-90.jpg](bukti-uji/UI-FAC-90.jpg) |
| UI-FAC-91 | Angka utilisasi satu minggu | Lulus | Lulus | Periode 2026-12-07 s.d. 2026-12-13; baris F2.3: F2.3 Ruang Kelas 48 98,0 12,5 0,0 12,5 0 12,8% | [UI-FAC-91.jpg](bukti-uji/UI-FAC-91.jpg) |
| UI-FAC-92 | Unduh CSV | Lulus dengan catatan | Lulus dengan catatan | Isi berkas diperiksa secara program (BOM, 11 kolom, titik koma, desimal koma, baris sama dengan layar); pembukaan langsung di Excel perlu dicek manual. Berkas disimpan sebagai UI-FAC-92.csv. | [UI-FAC-92.jpg](bukti-uji/UI-FAC-92.jpg) |
| UI-FAC-93 | Unduh XLSX | Lulus dengan catatan | Lulus dengan catatan | Arsip ZIP utuh, 5 bagian SpreadsheetML, XML valid, angka tersimpan sebagai angka; pembukaan langsung di Excel perlu dicek manual. Berkas disimpan sebagai UI-FAC-93.xlsx. | [UI-FAC-93.jpg](bukti-uji/UI-FAC-93.jpg) |
| UI-FAC-94 | Laporan admin hanya unitnya | Lulus | Lulus | – | [UI-FAC-94.jpg](bukti-uji/UI-FAC-94.jpg) |
| UI-FAC-95 | Akses laporan ditolak | Lulus | Lulus | – | [UI-FAC-95.jpg](bukti-uji/UI-FAC-95.jpg) |
| UI-FAC-96 | Laporan di 360 px | Lulus | Lulus | – | [UI-FAC-96.jpg](bukti-uji/UI-FAC-96.jpg) |
| DB-FAC-06 | Audit unduhan laporan | Lulus | Lulus | Hasil: csv\|Prof. Wahyu Hidayat; xlsx\|Prof. Wahyu Hidayat | – |
| UI-FAC-97 | Halaman jadwal perawatan | Lulus | Lulus | – | [UI-FAC-97.jpg](bukti-uji/UI-FAC-97.jpg) |
| UI-FAC-98 | Jadwalkan perawatan F4.8 | Lulus | Lulus | – | [UI-FAC-98.jpg](bukti-uji/UI-FAC-98.jpg) |
| UI-FAC-99 | Validasi jadwal perawatan | Gagal | Lulus | – | [UI-FAC-99.jpg](bukti-uji/UI-FAC-99.jpg) |
| UI-FAC-100 | Bentrok dengan booking dikonfirmasi | Lulus | Lulus | – | [UI-FAC-100.jpg](bukti-uji/UI-FAC-100.jpg) |
| UI-FAC-101 | Pemesan terdampak perawatan | Lulus | Lulus | – | [UI-FAC-101.jpg](bukti-uji/UI-FAC-101.jpg) |
| UI-FAC-102 | Perawatan mingguan dan pembatalan | Lulus | Lulus | – | [UI-FAC-102.jpg](bukti-uji/UI-FAC-102.jpg) |
| UI-FAC-103 | Akhiri perawatan sekarang | Lulus | Lulus | – | [UI-FAC-103.jpg](bukti-uji/UI-FAC-103.jpg) |
| UI-FAC-104 | Petugas pemeliharaan bukan admin perawatan | Lulus | Lulus | – | [UI-FAC-104.jpg](bukti-uji/UI-FAC-104.jpg) |
| UI-FAC-105 | Formulir perawatan di 360 px | Lulus | Lulus | – | [UI-FAC-105.jpg](bukti-uji/UI-FAC-105.jpg) |
| DB-FAC-07 | Audit jadwal perawatan | Lulus | Lulus | Jumlah baris: 11 | – |

## 8. Yang dibutuhkan dari ketua dev

| No | Hal | Keterangan |
|---|---|---|
| 1 | Tinjau commit uji D di branch `FAC`, lalu push | Commit sudah dibuat; belum di-push |
| 2 | ~~Keputusan DEF-05~~ | Selesai: diperbaiki dengan masa kunci 5 dan 30 menit (T-LOG-25) |
| 3 | Buka CSV/XLSX di Excel | Untuk menutup catatan UI-FAC-92 dan 93 |
| 4 | (Opsional) UI-FAC-26 di hari kerja 07.00–09.59 | Satu skenario saja |
| 5 | Panduan integrasi | Draf di `docs/fac/panduan-integrasi.md` |
