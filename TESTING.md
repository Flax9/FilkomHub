# Log testing FilkomHub

Catatan kronologis semua pengujian yang sudah dijalankan: apa yang diuji, caranya, hasilnya, dan kapan. File ini menjadi bahan utama deliverable Phase 2 nomor 5 (*Testing Report*). Entri baru ditambahkan di bagian bawah **Log pengujian**; entri lama tidak diubah.

Dokumen terkait:

| Dokumen | Isi |
|---|---|
| [docs/fac/rencana-phase2-FAC.md](docs/fac/rencana-phase2-FAC.md) | Rencana iterasi FAC (I1–I6) dan strategi pengujian Langkah 2 |
| [docs/fac/uji-antarmuka.md](docs/fac/uji-antarmuka.md) | 105 skenario uji antarmuka (UI-FAC-01 s.d. 105) dan 7 pemeriksaan database (DB-FAC-01 s.d. 07) beserta kolom hasil |
| [docs/fac/kontrak-portal.md](docs/fac/kontrak-portal.md) | Kontrak tautan formulir Facility untuk helpdesk Portal (FAC-F-20) |
| [docs/fac/defect-log.md](docs/fac/defect-log.md) | Defect aplikasi (DEF-xx) dengan severity, priority, dan status |
| [docs/fac/catatan-tertunda.md](docs/fac/catatan-tertunda.md) | Pekerjaan yang ditunda (T-01 s.d. T-10), termasuk temuan lingkungan |

## Lingkungan uji

| Komponen | Versi / keterangan |
|---|---|
| Aplikasi | Laravel 12.74, Livewire 3.8, Tailwind CSS 3.4 |
| Runtime tes | PHP 8.3 di container `app` (Docker Compose); PHP 8.2 di host hanya untuk tes tanpa database |
| Basis data | PostgreSQL 16 (database `filkomhub` untuk aplikasi, `filkomhub_test` untuk tes), Redis 7 |
| Kerangka uji | PHPUnit 11.5, Livewire testing, `RefreshDatabase` (PostgreSQL sungguhan, bukan SQLite) |
| Host | Windows 11, Docker Desktop (WSL2); aset dibangun dari host dengan `npm run build` (lihat T-06) |
| Branch | `FAC` |

## Ringkasan status

Status per 30 November 2026, `main` @ `4bbd407` (PR #19), tes resmi 577 lulus dan uji kinerja resmi dari dalam server (T-LOG-32).

| Cakupan | Tes otomatis | Pengecekan manual A–C | Uji antarmuka (D) |
|---|---|---|---|
| Modul lain di `main` (Core 18, Portal 75, Advisor 298) | 391 tes, lulus (angka resmi 30 Nov, T-LOG-32) | – | – |
| Langkah 0 (prasyarat Core) | termasuk di atas dan di I1 | Lulus (bagian dari pengecekan I1) | Lulus (tercakup di UI-FAC-01 s.d. 27) |
| I1 katalog dan pencarian ruang | 33 tes, lulus | A1–A6, B1–B6, C1–C6 lulus | 27/27 lulus, 1 dengan catatan (UI-FAC-26 di luar jam operasional) |
| I2 booking inti | 43 tes, lulus (3 tes ditambah di I3 untuk KD-01, 1 untuk DEF-03, 2 untuk FAC-AC-03.4) | A1–A6, B1–B5, C1–C4 lulus | 16/16 lulus, 2 dengan catatan (penyesuaian jam hari Minggu) |
| I3 persetujuan admin | 20 tes, lulus (1 untuk DEF-05) | A1–A7, B1–B5, C1–C3 lulus; C4 ditunda (DB-FAC-01) | 12/12 lulus, 3 dengan catatan; DB-FAC-01 lulus |
| I4 kelola ruang dan hak akses | 23 tes, lulus (1 untuk FAC-AC-11.1, 4 untuk KD-12 akses staf) | A1–A5, B1–B4, C1–C2 lulus | 10/10 lulus (DEF-04 diperbaiki); DB-FAC-02 lulus |
| I5a pengingat 1 jam | 10 tes, lulus (4 kunci penjadwal untuk DEF-05) | A1–A4, B1–B3, C1–C2 lulus | 2/2 lulus; DB-FAC-03 lulus |
| I5b verifikasi keamanan | 7 tes, lulus (1 untuk DEF-03) | A1–A3, B1–B3, C1–C2 lulus | 6/6 lulus; DB-FAC-04 lulus |
| I5c laporan kerusakan | 12 tes, lulus (1 untuk DEF-03) | A1–A4, B1–B3, C1–C2 lulus | 9/9 lulus; DB-FAC-05 lulus |
| I5d tautan dari Portal | 6 tes, lulus | A1–A3, B1–B3, C1–C2 lulus | 5/5 lulus (DEF-03 diperbaiki) |
| I5e laporan utilisasi | 16 tes, lulus | A1–A3, B1–B4, C1–C2 lulus | 9/9 lulus, 2 dengan catatan (CSV/XLSX belum dibuka di Excel); DB-FAC-06 lulus |
| I6 jadwal perawatan | 13 tes, lulus | A1–A4, B1–B3, C1–C2 lulus | 9/9 lulus; DB-FAC-07 lulus |
| **Total** | **Facility 186 tes; seluruh suite `main` 577 tes, 3107 assertion, lulus** | | **105 dari 105 skenario dan 7 dari 7 pemeriksaan database lulus (8 dengan catatan), otomatis lewat Playwright** |

## Inventaris tes otomatis

Dijalankan dengan `docker compose exec app php artisan test`. Kolom DB menandai tes yang butuh PostgreSQL.

| Berkas tes | Jumlah | DB | Yang diuji | Rujukan |
|---|---|---|---|---|
| `tests/Core/ModuleBoundaryTest.php` | 6 | Tidak | Modul tidak saling `use`; model memakai schema modulnya sendiri | PLT-CON-01, FAC-NF-12 |
| `tests/Core/SsoLoginTest.php` | 7 | Ya | Tamu diarahkan ke login, SSO dummy, akun tak dikenal ditolak, logout, simulasi SSO down | FAC-AC-11.1, 11.2, 11.4 |
| `tests/Modules/Portal/PortalRouteTest.php` | 8 | Ya | Beranda Portal terbuka untuk 8 peran | FAC-AC-11.2 |
| `tests/Modules/Portal/NotificationRequestedTest.php` | 4 | Ya | Event notifikasi tersimpan, idempoten, tampil di beranda; eskalasi ADV jadi tiket | FAC-AC-03.1, 03.3; FAC-NF-10 |
| `tests/Modules/Advisor/AdvisorRouteTest.php` | 5 | Ya | Akses dasbor Advisor per peran, eskalasi uji | – |
| `tests/Modules/Facility/FacilityRouteTest.php` | 13 | Ya | Tamu dialihkan ke halaman masuk SSO dan tidak ada kolom kata sandi, akses halaman Ruang untuk 9 peran Facility (termasuk Staf ULT dan Staf Akademik, KD-12), staf bisa booking dan lapor tetapi 403 di halaman admin, 403 untuk admin portal, adapter akademik | FAC-AC-11.1, 11.3 |
| `tests/Modules/Facility/RoomAvailabilityServiceTest.php` | 14 | Tidak | Status Tersedia/Terpakai/Tidak tersedia beserta penyebab, garis waktu, grid per jam, "kosong sampai" | FAC-AC-01.1, 01.4 |
| `tests/Modules/Facility/RoomSearchTest.php` | 10 | Ya | Pencarian dan filter, saran saat kosong, detail ruang, sinkron jadwal kuliah, panel halaman masuk, exclusion constraint | FAC-AC-01.1–01.5, FAC-F-05, FAC-NF-07 |
| `tests/Modules/Facility/BookingRuleCheckerTest.php` | 8 | Tidak | Jam operasional, durasi, batas H-n, waktu lewat, kapasitas | FAC-AC-14.1, 14.2 |
| `tests/Modules/Facility/BookingServiceTest.php` | 20 | Ya | Status awal (termasuk Staf ULT dan Staf Akademik seperti dosen, KD-12), bentrok (kuliah, booking, perawatan, nonaktif), pengajuan bersaing di ruang perlu persetujuan (KD-01), aturan, pengaman database, ubah, batal, kepemilikan, audit, notifikasi | FAC-AC-02.1–02.5, 03.1, 04.1, 14.x; FAC-NF-07, 08 |
| `tests/Modules/Facility/BookingFlowTest.php` | 14 | Ya | Alur 3 layar, galat kolom, banner bentrok, tautan dari Portal (termasuk kode ruang huruf kecil), Booking saya (ubah, batal), 403 | FAC-AC-02.1–02.5, FAC-F-20, FAC-NF-09 |
| `tests/Modules/Facility/BookingApprovalServiceTest.php` | 12 | Ya | Antrean per unit, penanda bentrok dan prioritas akademik, setujui (dengan penolakan otomatis), tolak beralasan, unit lain dan bukan admin ditolak, periksa ulang bentrok, kedaluwarsa (termasuk dijalankan dua kali tanpa data ganda) | FAC-AC-04.1–04.4, 14.3; KD-01–KD-04 |
| `tests/Modules/Facility/RoomManagementServiceTest.php` | 10 | Ya | Daftar per unit, tambah (kode unik, lantai dari kode), ubah aturan tercatat nilai lama dan baru, aturan baru hanya untuk booking baru, unit lain dan bukan admin ditolak, nonaktifkan membatalkan booking mendatang, aktifkan | FAC-AC-05.1–05.4; KD-05, KD-06 |
| `tests/Modules/Facility/RoomManagementTest.php` | 8 | Ya | Layar Kelola ruang: tabel per unit, tambah dan validasi, ubah aturan, nonaktifkan dengan booking terdampak, unit lain 403 dan tercatat, akses halaman di luar peran 403 dan tercatat | FAC-AC-05.1–05.3, 11.3; KD-07 |
| `tests/Modules/Facility/NotificationDeliveryFailureTest.php` | 2 | Ya (juga Redis) | Notifikasi ke Portal lewat antrean sehingga booking tidak menunggu Portal; Portal tidak terjangkau: gagal dilaporkan ke log, dicoba ulang 3 kali lalu masuk `core.failed_jobs`, status booking tetap | FAC-AC-03.4 |
| `tests/Modules/Facility/SchedulerLockTest.php` | 4 | Tidak | Masa kunci `withoutOverlapping` perintah terjadwal (5, 5, 30 menit) dan kunci yang tertinggal lepas sendiri setelah 5 menit (DEF-05) | FAC-AC-04.4, FAC-F-19, FAC-NF-10 |
| `tests/Modules/Facility/BookingReminderTest.php` | 6 | Ya | Pengingat tepat 1 jam sebelum mulai berisi ruang, waktu, tautan; tidak terkirim dua kali; tidak untuk booking menunggu, dibatalkan, atau sudah mulai; ubah waktu menghasilkan pengingat baru; terjadwal tiap menit | FAC-AC-03.2, FAC-F-19, FAC-NF-10 |
| `tests/Modules/Facility/SecurityVerificationTest.php` | 7 | Ya | Akses hanya petugas keamanan (halaman awal ke verifikasi), kode ruang huruf kecil dinormalkan, booking sah dengan data minimum dan penanda sedang berlangsung, pengajuan menunggu tidak tampil, ruang tanpa booking, setiap pemeriksaan tercatat | FAC-AC-07.1–07.4, 11.3 |
| `tests/Modules/Facility/DamageReportTest.php` | 12 | Ya | Laporan dengan foto tercatat Baru dan pelapor diberi tahu, kode ruang huruf kecil tetap terpilih, deskripsi minimum, alur status dan notifikasi, status tidak mundur, tutup hanya untuk Selesai, hanya petugas pemeliharaan, urutan terbaru, formulir dari tautan ruang, validasi foto 5 MB, antrean sampai ditutup, akses | FAC-AC-08.1–08.4, FAC-F-20, 11.3 |
| `tests/Modules/Facility/FacilityLinksTest.php` | 6 | Ya | Kontrak tautan dengan ruang terisi, ruang kosong atau tak dikenal, tamu ke login lalu kembali ke formulir, banner helpdesk, tanpa banner bila bukan dari helpdesk, asal diteruskan dari pencarian | FAC-F-20, FAC-AC-02.7 |
| `tests/Modules/Facility/MinuteIntervalsTest.php` | 4 | Tidak | Gabungan, panjang tanpa hitung ganda, irisan, dan pengurangan rentang menit | KD-08 |
| `tests/Modules/Facility/UtilizationReportTest.php` | 12 | Ya | Jam tersedia, kuliah, booking, terpakai, persentase (dihitung manual); irisan tidak dihitung dua kali; perawatan dan akhir pekan; booking menunggu/dibatalkan tidak dihitung; cakupan unit admin dan pimpinan; halaman tanpa identitas pemesan; unduh CSV dan XLSX valid; audit unduhan; periode tidak valid | FAC-AC-10.1–10.4; KD-08, KD-10 |
| `tests/Modules/Facility/MaintenanceTest.php` | 13 | Ya | Jadwal tersimpan dan ruang tidak tersedia, bentrok menunggu konfirmasi, booking dibatalkan setelah konfirmasi dan pemesan diberi tahu, seri mingguan, batas 26 kejadian, tumpang tindih ditolak, validasi, unit lain ditolak, batalkan kejadian atau seri, akhiri sekarang, layar konfirmasi, akses | FAC-AC-09.1–09.4; KD-11 |
| `tests/Modules/Facility/Browser/uji-antarmuka.mjs` | 112 | Ya | Uji antarmuka (D) lewat browser Playwright: UI-FAC-01 s.d. 105 dan DB-FAC-01 s.d. 07; menyimpan screenshot dan `hasil.json` ke `docs/fac/bukti-uji/`. Dijalankan terpisah (`node uji-antarmuka.mjs`), mengosongkan database development | `docs/fac/uji-antarmuka.md` |
| `tests/Modules/Facility/ApprovalQueueTest.php` | 8 | Ya | Layar antrean: penanda, setujui, galat saat bentrok, tolak wajib beralasan, alasan tampil di Booking saya, 403, jalur pengajuan bersaing dari pencarian dan formulir | FAC-AC-04.1–04.3, 14.3, 11.3 |

## Log pengujian

### T-LOG-01 · 28 Nov 2026 · Fondasi (commit `4a36cd0`)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Struktur fondasi: route, SSO dummy, batas modul, tampilan layout |
| Cara | `php vendor/bin/phpunit --filter ModuleBoundary` di host; render halaman lewat HTTP kernel tanpa database |
| Hasil | Batas modul 6/6 lulus. Halaman masuk 200; tamu diarahkan ke `/login`; tiga dasbor modul tampil dengan data tiruan; peran yang salah mendapat 403 |
| Catatan | Docker Desktop di laptop belum bisa start, jadi tes yang butuh PostgreSQL **belum dijalankan** pada tahap ini |

### T-LOG-02 · 28 Nov 2026 · Langkah 0 dan I1 (commit `874c3a7`, `68d6471`)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Peran dan unit baru, event idempoten, katalog dan pencarian ruang (SCR-12, SCR-13) |
| Cara | Unit test di host; render layar Cari ruang dan Detail ruang dengan data tiruan |
| Hasil | 13 unit test ketersediaan lulus; 19 tes tanpa DB lulus; kedua layar menampilkan status, penyebab, garis waktu, papan kode ruang, dan aturan |
| Catatan | Tes fitur I1 (pencarian, sinkron, exclusion constraint) ditulis tetapi belum dijalankan karena PostgreSQL belum tersedia |

### T-LOG-03 · 28 Nov 2026 · Halaman masuk (commit `42978c7`, `3501afa`)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Halaman masuk sesuai prototipe revisi 3, simulasi SSO down, panel "Hari ini di FILKOM" |
| Cara | Render `/login` lewat HTTP kernel dalam tiga kondisi: ada data, tidak ada ruang kosong, penyedia data gagal |
| Hasil | Ketiganya tampil benar dengan satu `h1`; saat data gagal dimuat, halaman tetap bisa dipakai untuk masuk |

### T-LOG-04 · 28 Nov 2026 · Eksekusi pertama seluruh suite di PostgreSQL (commit `3501afa`)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Fondasi, Langkah 0, I1, halaman masuk |
| Cara | `docker compose exec app php artisan test` setelah Docker Desktop hidup |
| Hasil | **63 lulus (163 assertion)**, 0 gagal. Pertama kalinya tes database (pencarian, sinkron jadwal, halaman masuk, event idempoten, exclusion constraint) terbukti lulus |

### T-LOG-05 · 28 Nov 2026 · I2 booking inti (commit `d3f1125`)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Formulir booking, hasil, Booking saya; aturan ruang, bentrok, status awal, ubah, batal, notifikasi, audit |
| Cara | Tes per berkas lalu seluruh suite di container; Pint; uji asap lewat nginx (`curl`): masuk SSO dummy sebagai Rani, lalu buka pencarian, formulir, Booking saya, dan detail ruang |
| Hasil | BookingRuleChecker 8/8, BookingService 16/16, BookingFlow 13/13. Seluruh suite **100 lulus (271 assertion)**. Pint lulus. Keempat halaman 200 lewat nginx dengan tombol dan panel yang diharapkan |

### T-LOG-06 · 28 Nov 2026 · Pengecekan manual I1 oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | Langkah 0 dan I1 |
| Cara | Daftar pengecekan I1 bagian A (persiapan), B (tes otomatis), C (database dan perintah artisan) |
| Hasil | **A1–A6, B1–B6, C1–C6 lulus semua.** Termasuk 11 tabel schema facility, kolom `level` dan `idempotency_key` di `portal.notifications`, unit kerja pengguna, constraint `bookings_no_overlap`, sinkron 12 slot jadwal kuliah, dan jadwal tiap jam terdaftar |
| Catatan | Bagian D (uji antarmuka) belum dijalankan |

### T-LOG-07 · 28 Nov 2026 · Pengecekan manual I2 oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I2 booking inti |
| Cara | Daftar pengecekan I2 bagian A, B, dan C |
| Hasil | **A1–A6, B1–B5, C1–C4 lulus semua.** Database menolak booking ganda (`bookings_no_overlap`); riwayat status, audit log, dan notifikasi Portal tercatat dengan kunci idempotensi unik |
| Catatan | A4 dijalankan dari host (`npm run build`) karena build di container gagal (TMN-03). Bagian D belum dijalankan |

### T-LOG-08 · 28 Nov 2026 · I3 persetujuan admin (commit I3)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Antrean persetujuan per unit, penanda bentrok dan prioritas akademik, setujui dan tolak, penolakan otomatis, kedaluwarsa; penyesuaian I2 untuk KD-01 |
| Cara | Tes per berkas lalu seluruh suite di container; Pint; `schedule:list`; migrasi di database development; uji asap lewat nginx sebagai Sari (admin Sarpras) |
| Hasil | BookingApprovalService 11/11, ApprovalQueue 8/8, tes I1–I2 yang disesuaikan lulus. Seluruh suite **122 lulus (347 assertion)**. Jadwal `facility:expire-bookings` (tiap menit) dan `facility:sync-class-schedules` (tiap jam) terdaftar. `/facility` mengarahkan admin ke antrean; halaman antrean 200 dengan "Antrean (1)" |
| Catatan | Tes menemukan **DEF-01** (galat server saat menolak tanpa alasan) sebelum commit; sudah diperbaiki dan diberi tes regresi. Lima tes I1–I2 diperbarui karena KD-01 dan bertambahnya data contoh (3 menjadi 5 booking) |

### T-LOG-09 · 28 Nov 2026 · Pengecekan manual I3 oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I3 persetujuan admin dan penyesuaian KD-01 |
| Cara | Daftar pengecekan I3 bagian A, B, dan C1–C3 |
| Hasil | **A1–A7, B1–B5, C1–C3 lulus semua.** Constraint `bookings_no_overlap` kini hanya untuk status Disetujui (C1); dua pengajuan G1.4 yang bentrok boleh sama-sama Diajukan (C2); mengubah keduanya menjadi Disetujui ditolak database dengan *conflicting key value violates exclusion constraint* (C3), dan tidak ada baris yang berubah |
| Catatan | **C4 ditunda** karena membutuhkan data hasil uji antarmuka I3; dipindah ke `docs/fac/uji-antarmuka.md` sebagai DB-FAC-01 |

### T-LOG-10 · 28 Nov 2026 · I4 kelola ruang dan hak akses (commit I4)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Kelola ruang dan aturan per unit (tambah, ubah, nonaktifkan dengan pembatalan booking, aktifkan), pencatatan akses ditolak untuk Facility |
| Cara | Tes per berkas lalu seluruh suite di container; Pint; uji asap lewat nginx: Sari membuka Kelola ruang, Rani membuka halaman yang sama, lalu baris audit diperiksa langsung di PostgreSQL |
| Hasil | RoomManagementService 10/10, RoomManagement 8/8. Seluruh suite **140 lulus (431 assertion)**. Sari mendapat 200 dengan tombol Tambah ruang, Nonaktifkan, Aktifkan; Rani mendapat 403 dan tercatat `access.denied` dengan `object_id` `facility.manage.index`, peran, dan path |
| Catatan | Tes menemukan **DEF-02** (lantai salah untuk kode huruf kecil) sebelum commit; sudah diperbaiki. FAC-AC-11.5 (TLS dan enkripsi data) diukur di Langkah 4 |

### T-LOG-11 · 28 Nov 2026 · Pengecekan manual I4 oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I4 kelola ruang dan aturan, pencatatan akses ditolak |
| Cara | Daftar pengecekan I4 bagian A (persiapan), B (tes otomatis), C (database) |
| Hasil | **A1–A5, B1–B4, C1–C2 lulus semua.** Build aset dari host, data bersih lewat `migrate:fresh --seed`, 8 route Facility termasuk `facility/kelola-ruang`; RoomManagementService 10/10, RoomManagement 8/8, seluruh suite 140 lulus, Pint lulus; 7 ruang dengan unit dan status nonaktif C1.2 sesuai, belum ada catatan `access.denied` pada data bersih |
| Catatan | Bagian D (UI-FAC-56 s.d. 65) dan DB-FAC-02 belum dijalankan; tercatat di `docs/fac/uji-antarmuka.md` |

### T-LOG-12 · 28 Nov 2026 · I5a pengingat 1 jam (commit I5a)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Pengingat ke Portal 1 jam sebelum booking disetujui dimulai |
| Cara | Tes berkas lalu seluruh suite di container; migrasi di database development; `schedule:list`; uji ujung-ke-ujung di lingkungan development: booking sementara mulai 30 menit lagi, jalankan `facility:send-reminders`, tunggu worker antrean memproses, periksa `portal.notifications`, lalu hapus data uji |
| Hasil | BookingReminder 6/6; seluruh suite **146 lulus (446 assertion)**. Jadwal `facility:send-reminders` tiap menit terdaftar. Uji ujung-ke-ujung: "1 pengingat dikirim", notifikasi Info tersimpan lewat worker Redis dengan kunci `facility:booking-reminder:<id>:<waktu mulai>`, dan `reminder_sent_at` terisi |
| Catatan | Ditemukan TMN-05 (zona waktu database UTC); perintah SQL di buku uji disesuaikan |

### T-LOG-13 · 28 Nov 2026 · Pengecekan manual I5a oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I5a pengingat 1 jam sebelum booking dimulai |
| Cara | Daftar pengecekan I5a bagian A (persiapan), B (tes otomatis), C (database) |
| Hasil | **A1–A4, B1–B3, C1–C2 lulus semua.** Migrasi `reminder_sent_at` terpasang, jadwal `facility:send-reminders` tiap menit terdaftar; BookingReminder 6/6, seluruh suite 146 lulus, Pint lulus; kolom dan indeks pengingat ada di `facility.bookings`; perintah pengingat berjalan tanpa error |
| Catatan | Bagian D (UI-FAC-66, 67) dan DB-FAC-03 belum dijalankan; tercatat di `docs/fac/uji-antarmuka.md` |

### T-LOG-14 · 28 Nov 2026 · I5b verifikasi keamanan (commit I5b)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Layar verifikasi booking sah untuk petugas keamanan |
| Cara | Tes berkas lalu seluruh suite di container; Pint; uji asap lewat nginx sebagai Joko: halaman awal, pemeriksaan E3.2, lalu baris audit di PostgreSQL |
| Hasil | SecurityVerification 6/6; FacilityRoute disesuaikan (halaman awal keamanan); seluruh suite **152 lulus (467 assertion)**. Joko diarahkan ke `/facility/verifikasi`; pemeriksaan E3.2 menampilkan booking sah dan tercatat `booking.verify_view` dengan `{"date":"2026-11-28","approved_bookings":1}` |

### T-LOG-15 · 28 Nov 2026 · Pengecekan manual I5b oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I5b verifikasi booking oleh petugas keamanan |
| Cara | Daftar pengecekan I5b bagian A (persiapan), B (tes otomatis), C (database) |
| Hasil | **A1–A3, B1–B3, C1–C2 lulus semua.** Build aset dari host, 9 route Facility termasuk `facility/verifikasi`; SecurityVerification 6/6, seluruh suite 152 lulus, Pint lulus; daftar booking sah hari ini terbaca dari database dan jumlah awal catatan `booking.verify_view` tercatat sebagai pembanding DB-FAC-04 |
| Catatan | Bagian D (UI-FAC-68 s.d. 73) dan DB-FAC-04 belum dijalankan; tercatat di `docs/fac/uji-antarmuka.md` |

### T-LOG-16 · 28 Nov 2026 · I5c laporan kerusakan (commit I5c)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Lapor kerusakan dengan foto, antrean perbaikan petugas pemeliharaan, notifikasi status ke pelapor |
| Cara | Tes berkas lalu seluruh suite di container; Pint; uji asap lewat nginx sebagai Agus (pemeliharaan) dan Rani (pelapor); pemeriksaan tautan `public/storage` di container |
| Hasil | DamageReport 11/11; FacilityRoute disesuaikan (halaman awal pemeliharaan); seluruh suite **163 lulus (516 assertion)**. Agus diarahkan ke `/facility/pemeliharaan`; halaman Rani dari `?ruang=F2.3` terisi F2.3; `public/storage` tertaut ke `storage/app/public` |
| Catatan | TMN-06: ekstensi GD tidak ada di image container; tes memakai berkas PNG asli tanpa GD |

### T-LOG-17 · 29 Nov 2026 · Pengecekan manual I5c oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I5c laporan kerusakan dan antrean perbaikan |
| Cara | Daftar pengecekan I5c bagian A (persiapan), B (tes otomatis), C (database) |
| Hasil | **A1–A4, B1–B3, C1–C2 lulus semua** setelah dua temuan pada percobaan pertama diselesaikan. Build aset dari host; 11 route Facility termasuk `facility/kerusakan` dan `facility/pemeliharaan`; `public/storage` tertaut. DamageReport 11/11, seluruh suite 163 lulus, Pint lulus. Struktur `facility.damage_reports` sesuai dan jumlah awal laporan tercatat sebagai pembanding DB-FAC-05 |
| Catatan | Percobaan pertama: B1 sekali gagal karena tes kemungkinan berjalan bersamaan (TMN-07); B3 gagal karena gaya kode dan byte NUL di `DamageReportTest.php` (TMN-08, diperbaiki di commit `c91a0da` dan `8fecafc`). Bagian D (UI-FAC-74 s.d. 82) dan DB-FAC-05 belum dijalankan |

### T-LOG-18 · 29 Nov 2026 · I5d tautan formulir dari Portal (commit I5d)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Kontrak `FacilityLinks` untuk helpdesk Portal, banner "Diarahkan dari helpdesk", kembali ke formulir setelah login |
| Cara | Tes berkas lalu seluruh suite di container; Pint sebagai langkah terakhir; pemindaian byte NUL; uji asap lewat nginx: tamu membuka tautan kerusakan, masuk sebagai Rani, lalu formulir dibuka |
| Hasil | FacilityLinks 6/6; seluruh suite **169 lulus (537 assertion)**; Pint lulus tanpa perbaikan; tidak ada byte NUL. Tamu diarahkan ke `/login`, setelah masuk kembali ke `/facility/kerusakan?asal=helpdesk&ruang=F2.3` (200) dengan banner helpdesk |
| Catatan | Laravel mengurutkan parameter query saat menyimpan URL tujuan; tes membandingkan path dan isi parameter. Sisi Portal dicatat sebagai T-09 |

### T-LOG-19 · 29 Nov 2026 · Pengecekan manual I5d oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I5d tautan formulir Facility untuk helpdesk Portal |
| Cara | Daftar pengecekan I5d bagian A (persiapan), B (tes otomatis, dijalankan satu per satu), C (pemeriksaan tanpa browser) |
| Hasil | **A1–A3, B1–B3, C1–C2 lulus semua.** Kontrak `FacilityLinks` lewat tinker menghasilkan `/facility/booking/baru?ruang=F2.3&asal=helpdesk` untuk kode `f2.3` dan `/facility/ruang?asal=helpdesk` untuk ruang tidak dikenal; FacilityLinks 6/6, seluruh suite 169 lulus, Pint lulus; batas modul tetap terjaga (ModuleBoundary 6/6) |
| Catatan | Bagian D (UI-FAC-83 s.d. 87) belum dijalankan; tercatat di `docs/fac/uji-antarmuka.md` |

### T-LOG-20 · 29 Nov 2026 · I5e laporan utilisasi (commit I5e)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Laporan utilisasi per ruang, unit, dan periode; unduhan CSV dan XLSX; akses admin dan pimpinan |
| Cara | Unit test interval di host; tes laporan di container dengan angka yang dihitung manual; seluruh suite; Pint sebagai langkah terakhir; pemindaian byte NUL; uji asap lewat nginx sebagai pimpinan, lalu XLSX hasil unduhan diperiksa dengan pembaca ZIP Python yang independen |
| Hasil | MinuteIntervals 4/4, UtilizationReport 12/12 (F2.3 satu minggu: tersedia 98 jam, kuliah 12,5 jam, booking 2 jam, utilisasi 14,8%); FacilityRoute disesuaikan (halaman awal pimpinan); seluruh suite **185 lulus (588 assertion)**. Pimpinan diarahkan ke `/facility/laporan` (200, subtotal dua unit). XLSX: arsip ZIP utuh, 5 bagian SpreadsheetML, XML lembar kerja valid, berisi sel F2.3 dan baris Total |

### T-LOG-21 · 29 Nov 2026 · Pengecekan manual I5e oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I5e laporan utilisasi dan unduhan CSV/XLSX |
| Cara | Daftar pengecekan I5e bagian A (persiapan), B (tes otomatis, dijalankan satu per satu), C (database) |
| Hasil | **A1–A3, B1–B4, C1–C2 lulus semua.** Dua route laporan terdaftar; MinuteIntervals 4/4 di host, UtilizationReport 12/12, seluruh suite 185 lulus, Pint lulus; jadwal kuliah F2.3 di database berjumlah 5 slot atau 12,5 jam per minggu (pembanding UI-FAC-91); jumlah awal catatan `report.export` tercatat sebagai pembanding DB-FAC-06 |
| Catatan | Bagian D (UI-FAC-88 s.d. 96) dan DB-FAC-06 belum dijalankan; tercatat di `docs/fac/uji-antarmuka.md` |

### T-LOG-22 · 29 Nov 2026 · I6 jadwal perawatan (commit I6)

| Item | Isi |
|---|---|
| Penguji | Claude Code (otomatis) |
| Cakupan | Jadwal perawatan sekali dan mingguan, konfirmasi pembatalan booking bentrok, batalkan dan akhiri sekarang |
| Cara | Tes berkas lalu seluruh suite di container; migrasi `series_id` di database development; Pint sebagai langkah terakhir lalu tes berkas diulang; pemindaian byte NUL; uji asap lewat nginx sebagai Sari |
| Hasil | Maintenance 13/13; seluruh suite **198 lulus (626 assertion)**; Pint lulus; tidak ada byte NUL. Halaman `/facility/perawatan` 200 untuk Sari |

### T-LOG-23 · 29 Nov 2026 · Pengecekan manual I6 oleh ketua dev

| Item | Isi |
|---|---|
| Penguji | Ketua dev (pemilik FAC) |
| Cakupan | I6 jadwal perawatan |
| Cara | Daftar pengecekan I6 bagian A (persiapan), B (tes otomatis, dijalankan satu per satu), C (database) |
| Hasil | **A1–A4, B1–B3, C1–C2 lulus semua.** Migrasi `series_id` terpasang, aset dibangun dari host, route `facility/perawatan` terdaftar; Maintenance 13/13, seluruh suite 198 lulus, Pint lulus; kolom `series_id` dan indeksnya ada di `facility.maintenance_schedules`; perawatan contoh F4.8 "Perbaikan AC" terbaca tanpa seri |
| Catatan | Bagian D (UI-FAC-97 s.d. 105) dan DB-FAC-07 belum dijalankan; tercatat di `docs/fac/uji-antarmuka.md`. Dengan ini pengecekan A–C seluruh iterasi konstruksi (Langkah 0, I1–I6) lulus |

### T-LOG-24 · 29 Nov 2026 · Uji antarmuka (D) otomatis seluruh iterasi (commit uji D)

| Item | Isi |
|---|---|
| Penguji | Claude Code, otomatis lewat Playwright 1.65.1 (Chromium 1248, headless) atas permintaan ketua dev; bukan UAT pengguna |
| Cakupan | 105 skenario UI (UI-FAC-01 s.d. 105) dan 7 pemeriksaan database (DB-FAC-01 s.d. 07) di `docs/fac/uji-antarmuka.md`, Langkah 0 sampai I6 |
| Cara | Skrip `tests/Modules/Facility/Browser/uji-antarmuka.mjs` menjalankan skenario berurutan per akun demo di http://localhost:8080 setelah `migrate:fresh --seed`; screenshot JPG per skenario di `docs/fac/bukti-uji/`; pemeriksaan database lewat `psql`; CSV/XLSX diperiksa secara program. Tiga putaran: putaran 1 (52 lulus, 54 gagal, mayoritas bug skrip) dianalisis di `docs/fac/draf-perbaikan-uji-d.md`; putaran 2 (100 lulus, 8 dengan catatan, 4 gagal); putaran 3 setelah perbaikan skrip |
| Hasil | **Putaran 3: 112/112 lulus (104 lulus, 8 lulus dengan catatan, 0 gagal).** Defect aplikasi: DEF-03 (kode ruang huruf kecil di tautan) dan DEF-04 (gulir mendatar Kelola ruang di 360 px) diperbaiki dan diverifikasi; DEF-05 (kunci penjadwal 24 jam) ditemukan, belum diperbaiki. Seluruh suite PHPUnit setelah perbaikan **201 lulus (631 assertion)**; Pint lulus |
| Catatan | Log lengkap di `docs/fac/log-uji-d-putaran-2.md`. Hari uji Minggu, jadi beberapa jam disesuaikan (UI-FAC-36, 39, 49). Belum tertutup: UI-FAC-26 perlu putaran di hari kerja 07.00–09.59; UI-FAC-92/93 perlu dibuka di Excel; kontrol bawaan browser tampil berformat Inggris/AS di Chromium headless, perlu dilihat di browser berbahasa Indonesia saat UAT |

### T-LOG-25 · 29 Nov 2026 · Perbaikan DEF-05 kunci penjadwal (commit DEF-05)

| Item | Isi |
|---|---|
| Penguji | Claude Code atas persetujuan ketua dev (masa kunci 5 menit untuk perintah tiap menit, 30 menit untuk sinkronisasi per jam) |
| Cakupan | DEF-05: `withoutOverlapping()` tanpa angka memasang kunci 24 jam, sehingga kunci yang tertinggal saat penjadwal mati menghentikan kedaluwarsa dan pengingat sampai 24 jam |
| Cara | Tes ditulis dan dijalankan dulu pada kode lama (`SchedulerLockTest` 4 gagal: masa kunci 1440 dan kunci tidak lepas setelah 5 menit), lalu `FacilityServiceProvider` diubah dan tes dijalankan ulang satu per satu. Di Docker dengan Redis asli: kunci dipasang lewat `tinker`, TTL dibaca dengan `redis-cli`, dan kunci dipantau 90 detik selama penjadwal berjalan |
| Hasil | **Lulus.** Rincian di tabel di bawah. Seluruh suite **206 lulus (649 assertion)**; Pint lulus |
| Catatan | Lama perintah langsung: `expire-bookings` ±0,4 detik, `send-reminders` ±0,03 detik; lewat penjadwal ±7 detik (termasuk memulai PHP). Jadi masa kunci 5 menit jauh di atas lama kerja normal. Uji D tidak diulang; langkah `schedule:clear-cache` di skrip uji tetap ada |

| ID | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| TC-DEF05-01 | Masa kunci `facility:expire-bookings` | `withoutOverlapping` aktif, masa kunci 5 menit | Lulus (kode lama: 1440) |
| TC-DEF05-02 | Masa kunci `facility:send-reminders` | `withoutOverlapping` aktif, masa kunci 5 menit | Lulus (kode lama: 1440) |
| TC-DEF05-03 | Masa kunci `facility:sync-class-schedules` | `withoutOverlapping` aktif, masa kunci 30 menit | Lulus (kode lama: 1440) |
| TC-DEF05-04 | Kunci tertinggal (proses mati di tengah perintah), waktu dimajukan 4 lalu 5 menit 1 detik | Menit ke-4 perintah masih dilewati; setelah 5 menit perintah bisa jalan lagi | Lulus (kode lama: gagal, kunci masih ada) |
| TC-DEF05-05 | `facility:expire-bookings` dijalankan dua kali | Kedua kalinya 0 kedaluwarsa; 1 baris audit `booking.expire`, 1 notifikasi | Lulus |
| TC-DEF05-06 | `facility:send-reminders` dijalankan dua kali | Hanya 1 pengingat | Lulus (`BookingReminderTest::test_pengingat_tidak_dikirim_dua_kali`) |
| TC-DEF05-07 | Kunci di Redis asli (Docker) | TTL ≤ 300 detik; kunci dilepas setelah perintah selesai | Lulus: TTL 297–299 detik (sebelumnya 86.400); kunci hilang di antara putaran penjadwal |
| TC-DEF05-08 | Regresi seluruh suite dan Pint | Semua lulus | Lulus: 206 tes, 649 assertion |

### T-LOG-26 · 29 Nov 2026 · Matriks ketertelusuran AC dan pemeriksaan branch POR (commit matriks AC)

| Item | Isi |
|---|---|
| Penguji | Claude Code atas permintaan ketua dev, untuk menutup Langkah 1 |
| Cakupan | 51 acceptance criteria FAC; branch `origin/feature/por` (`dff8458`) terhadap `FAC` |
| Cara | Setiap AC dipetakan ke tes PHPUnit dan skenario uji antarmuka (`docs/fac/matriks-ac.md`). AC tanpa tes ditambahi tes: FAC-AC-03.4 (`NotificationDeliveryFailureTest`, worker antrean Redis sungguhan dengan `--tries=3`) dan FAC-AC-11.1 (`FacilityRouteTest`). Branch POR diperiksa tanpa mengubah working tree: `git merge-tree` untuk konflik, lalu membaca listener, layanan notifikasi, email, route, dan seeder |
| Hasil | **Matriks: 46 Teruji, 2 Sebagian (01.1 kinerja, 02.4 konkurensi sungguhan, keduanya Langkah 2), 2 Menunggu integrasi (02.7, 03.5), 1 Langkah 4 (11.5).** Seluruh suite **209 lulus (661 assertion)**; Pint lulus. Branch POR: 4 konflik teks, 1 konflik migrasi tersembunyi, 16 route Portal menolak peran baru FAC (rincian di `docs/fac/panduan-integrasi.md` bagian 4a) |
| Catatan | FAC-AC-03.5 (email) dipenuhi Portal: branch POR punya `DeliverNotificationEmailJob` dan tingkat Penting selalu ke email; diverifikasi setelah merge. Saat menulis tes 03.4, satu percobaan macet karena `tearDown` memanggil `clear()` pada antrean palsu; diperbaiki dan worker diberi `--max-time` |

### T-LOG-27 · 29 Nov 2026 · Verifikasi integrasi FAC dan POR di main

| Item | Isi |
|---|---|
| Penguji | Claude Code atas permintaan ketua dev |
| Cakupan | `main` setelah PR #1 (FAC, `a6ce66a`) dan PR #2 (POR, `264938c`); pemeriksaan V1 s.d. V10 di `docs/fac/panduan-integrasi.md` |
| Cara | Konflik POR diselesaikan di `feature/por` (versi POR untuk 4 berkas Portal, migrasi `..._100001_...` FAC dihapus, 16 route Portal memakai `Role::ALL`), lalu digabung lewat PR. Di `main`: `migrate:fresh --seed` dan `PortalSeeder`; skrip Playwright untuk akses Portal per peran; penolakan BK-DEMO-0003 lewat `BookingApprovalService` lalu periksa `portal.notification_deliveries` dan log mail; uji antarmuka penuh (`uji-antarmuka.mjs`) tiga putaran |
| Hasil | **Semua lulus.** V2: migrasi FAC, POR, ADV dan semua seeder tanpa galat. V3: **253 tes, 1007 assertion** (FAC + POR). V5: Pint lulus. V10: Arif, Joko, Agus, Wahyu (dan Rani) mendapat 200 di 7 halaman Portal, 403 di halaman admin Portal. V9: notifikasi Penting dari FAC punya kanal `in_app` dan `email` berstatus terkirim; email "[Penting] Booking ditolak: Seminar Karier BEM" beserta alasan tercatat di log mail (`MAIL_MAILER=log`). V6: `npm run build` dari host berhasil; CSS bertambah 31,3 kB menjadi 35,8 kB karena kelas Tailwind dari view POR. V7 putaran 1 (11.55): 111/112 (UI-FAC-37 gagal karena beranda Portal baru tidak menulis "Penting"); skrip disesuaikan; putaran 2 (12.15): 112/112, tetapi aset CSS belum dibangun ulang; **putaran 3 (12.36–12.56) dengan aset baru: 112/112 (105 lulus, 7 dengan catatan)**, bukti di `docs/fac/bukti-uji/` dari putaran ini |
| Catatan | Setiap kali view modul lain bertambah, aset harus dibangun ulang (`npm run build` dari host, T-06) sebelum uji antarmuka. Email belum dikirim lewat SMTP sungguhan (Langkah 5). Temuan di modul Portal untuk rekan POR dicatat sebagai T-13 di `docs/fac/catatan-tertunda.md`. FAC-AC-03.5 kini Teruji; FAC-AC-02.7 masih menunggu T-09 |

### T-LOG-28 · 29 Nov 2026 · Verifikasi ADV (PR #4) dan akses Facility untuk staf (KD-12)

| Item | Isi |
|---|---|
| Penguji | Claude Code atas permintaan ketua dev |
| Cakupan | PR #4 modul Advisor dan `ai-service` (fork `Rahmat14032003/filkomhub:feature/adv`); KD-12 Staf ULT dan Staf Akademik memakai Facility seperti dosen |
| Cara | Sebelum merge: PR #4 digabung lokal ke `main` dalam *detached HEAD*, `docker compose up -d --build`, `migrate:fresh --seed`, PHPUnit, pytest `ai-service`, Pint, `npm run build`, skrip akses per peran, uji antarmuka FAC. Setelah merge (`fd563e1`) dan FAC sinkron: KD-12 di `FacilityAccess` dengan 4 tes baru, skrip UI-FAC-01 disesuaikan, lalu PHPUnit dan uji antarmuka diulang |
| Hasil | **Lulus.** Sebelum merge: 513 tes, pytest 92 lulus 2 dilewati, uji antarmuka 111/112 (UI-FAC-01 mengharuskan tepat 9 akun, ADV menambah 3). Setelah KD-12: **517 tes, 2693 assertion** (Facility 183, Advisor 260, Portal 58, Core 16); Pint lulus; **uji antarmuka 112/112 (105 lulus, 7 dengan catatan), 14.22–14.42 WIB** |
| Catatan | Akses per peran: semua peran 200 di Portal; Staf ULT dan Staf Akademik 403 di Facility sebelum KD-12. Temuan untuk rekan ADV (kunci penjadwal pola DEF-05, pengurus organisasi seperti mahasiswa, halaman awal staf, uji peramban) di `docs/fac/instruksi-adv.md` dan T-14 |

### T-LOG-29 · 29 Nov 2026 · Verifikasi revisi ADV (PR #7) dan POR (PR #8); skrip uji tidak lagi bergantung jam

| Item | Isi |
|---|---|
| Penguji | Claude Code atas permintaan ketua dev |
| Cakupan | PR #7 ADV (A-1 s.d. A-4) dan PR #8 POR (T-09, T-13, basis pengetahuan, auto-routing, analitik defleksi); perbaikan skrip UI-FAC-31, 97, 103 |
| Cara | Tiap revisi digabung lokal ke `main` dalam *detached HEAD* (tanpa branch baru), `migrate:fresh --seed`, PHPUnit, Pint, akses per peran, `npm run build`, uji antarmuka FAC. Setelah PR #8 di-merge, isi `main` dipastikan identik dengan gabungan yang diuji (`git diff` 0 berkas) |
| Hasil | PR #7: **531 tes lulus**; Arif 200 di 4 halaman mahasiswa Advisor; Dewi dan Hendra W. diarahkan ke halaman kerjanya; uji antarmuka 109/112 (3 gagal karena skrip bergantung jam). PR #8: **548 tes, 2902 assertion** (Facility 183, Advisor 274, Portal 75, Core 16); Pint lulus; **uji antarmuka 112/112 (105 lulus, 7 dengan catatan), 17.28–17.50 WIB** |
| Catatan | Skrip UI-FAC-31 (aturan lain boleh ikut merah menjelang tutup), 97 (perawatan contoh hanya diperiksa sebelum 16.00), dan 103 (cari mulai jam penuh berikutnya) disesuaikan dengan buku uji; terbukti lulus saat dijalankan setelah 16.00. Satu putaran di antaranya gagal di UI-FAC-34, 35, 57, 58, DB-FAC-02 karena respons server melambat > 15 detik (nginx 499, data tetap tersimpan, laptop menjalankan container lain); putaran berikutnya lulus. FAC-AC-02.7 menjadi Teruji (48 dari 51 AC) |

### T-LOG-30 · 29 Nov 2026 · Langkah 2: konkurensi, aksesibilitas, UAT sintesis, dokumen pengujian FAC

| Item | Isi |
|---|---|
| Penguji | Claude Code atas permintaan ketua dev |
| Cakupan | FAC-AC-02.4 dan FAC-NF-07 (konkurensi), FAC-NF-05 (aksesibilitas), FAC-NF-09 (UAT U2, U5), FAC-NF-02/03 (skrip kinerja) |
| Cara | `tests/Modules/Facility/Concurrency/race.sh` (20 proses paralel); `tests/Modules/Facility/Browser/aksesibilitas.mjs` (axe-core, 12 halaman × 360/1280 px); `tests/UatSintesis/uat_sintesis.py` (simulasi dengan data sintesis atas izin dosen pengampu); `tests/Modules/Facility/Kinerja/ketersediaan.js` (k6) |
| Hasil | Konkurensi: 1 dari 20 disetujui, 0 booking disetujui bertumpuk. Aksesibilitas: DEF-06 dan DEF-07 ditemukan dan diperbaiki, audit ulang 0 pelanggaran, 548 tes lulus. UAT sintesis: U2 10/10 (SUS 74,5), U5 3/3 (SUS 84,2). Kinerja: di laptop satu permintaan ±2,2 s karena bind mount Windows dan mode debug, sehingga pengukuran resmi dipindah ke deployment |
| Catatan | Label NFR FAC disesuaikan dengan SRS (kegunaan NF-09, interoperabilitas NF-10). Dokumen: `docs/fac/test-plan.md`, `docs/fac/testing-report.md`, `docs/fac/user-manual.md`. Port 8080 IPv4 di laptop juga dipakai layanan PEMHTTPD-x64 (Apache bawaan PostgreSQL EDB); k6 dijalankan di jaringan Docker |

### T-LOG-31 · 30 Nov 2026 · Deployment Azure, verifikasi TLS, uji kinerja di server

| Item | Isi |
|---|---|
| Penguji | Claude Code atas permintaan ketua dev |
| Cakupan | Deployment `main` @ `fc551d3` ke Azure VM (B2s_v2, 2 vCPU burstable, 8 GiB) sesuai `docs/deployment.md`; PLT-NF-05 (TLS); FAC-NF-02/03 (kinerja) |
| Cara | Runbook langkah 1–9; `openssl s_client` TLS 1.1/1.2/1.3; uji asap Playwright 4 akun × 12 halaman; k6 `ketersediaan.js` dari laptop ke server pada 20, 100, dan 300 pengguna |
| Hasil | Deployment berhasil (7 service, HTTPS Let's Encrypt). TLS 1.2 dan 1.3 diterima, TLS 1.1 ditolak, HTTP dialihkan ke HTTPS, 0 aset `http://`. Halaman tersaji 136–211 ms; Joko tetap 403 di persetujuan. Kinerja: 100 pengguna (jeda 8–24 s) P95 0,69–0,83 s, 0% gagal (**lulus**); 300 pengguna P95 13–33 s (pengukuran awal dari laptop; **dikoreksi di T-LOG-32 dan TMN-11: tercemar jaringan, tidak dipakai; hasil resmi FAC 300 lulus**) |
| Catatan | Saat deploy: `.env` harus terbaca grup www-data (galat 500 tanpa itu), image dibangun sekali sebelum `up` (tabrakan build), jaringan laptop sempat memblokir port 22. Semua dicatat di runbook. PHP-FPM disetel 24 proses (belum permanen di image). Draf `docs/quality-evaluation.md` disusun. Uji antarmuka FAC pada `main` final (10.38–10.58): **112/112** (108 lulus, 4 dengan catatan); dua putaran sebelumnya gagal karena laptop melambat dan proses uji lama yang bertabrakan, bukan karena kode |

### T-LOG-32 · 30 Nov 2026 · Tes resmi 577 dan uji kinerja dari dalam server

| Item | Isi |
|---|---|
| Penguji | Claude Code atas permintaan ketua dev |
| Cakupan | Angka tes resmi `main` @ `4bbd407` (kode aplikasi sama sejak PR #17, `77c7ada`); uji kinerja resmi POR 200, FAC 300, ADV 100 dan 500 pengguna di server; chatbot POR-NF-14; bukti TLS dan tangkapan layar deployment |
| Cara | `php artisan test` setelah `optimize:clear`, Pint, pytest `ai-service`; k6 dijalankan di dalam VM lewat Caddy HTTPS lokal (`docker run --rm --network host --add-host <domain>:127.0.0.1 -v /tmp/k6:/k6 grafana/k6 run ...`), pola wajar jeda 8–24 s, ramp 1 menit, tahan 3 menit; chatbot lewat Playwright (1 pengguna, 20 pertanyaan) |
| Hasil | **577 tes PHPUnit lulus, 3107 assertion**, 335 s (Core 18, Facility 186, Portal 75, Advisor 298); Pint lulus (341 berkas); pytest 92 lulus, 2 dilewati; uji antarmuka FAC 112/112 (108 lulus, 4 dengan catatan). Kinerja di server: POR 200 pengguna P95 70–87 ms; **FAC 300 pengguna P95 137–148 ms (lulus)**; ADV 100 pengguna P95 94–103 ms, AI 177 ms; ADV 500 pengguna P95 10,2–10,4 s, AI 19,9 s, beban VM 18,6 (**tidak lulus**, CPU jenuh); semua 0% gagal dan pemeriksaan isi lulus 100%. Chatbot P95 384 ms (median 256 ms), tanpa beban bersamaan. TLS 1.2 dan 1.3 diterima (Verify 0), TLS 1.1 ditolak, HTTP ke HTTPS 308, sertifikat berlaku s.d. 28 Feb 2027 |
| Catatan | Hasil FAC 300 di T-LOG-31 (P95 13–33 s) dikoreksi: pengukuran dari laptop tercemar jaringan (TMN-11). k6 di dalam VM ikut memakai CPU 2 vCPU yang sama, sehingga hasil konservatif. UAT tetap simulasi dengan data sintesis, bukan peserta nyata (atas izin dosen pengampu). Defect: 43 total (FAC 8, POR 8, ADV 27), 0 terbuka |

## Temuan selama pengujian

Temuan yang **bukan** kesalahan logika aplikasi, tetapi memengaruhi pengujian. Defect aplikasi dicatat di [docs/fac/defect-log.md](docs/fac/defect-log.md) (sejauh ini: DEF-01 s.d. DEF-05 sudah diverifikasi).

| ID | Tanggal | Temuan | Dampak | Penanganan | Status |
|---|---|---|---|---|---|
| TMN-01 | 28 Nov 2026 | Docker Desktop tidak bisa start (VM tidak muncul, RAM hampir penuh) | Tes database tertunda sampai T-LOG-04 | Ditangani di laptop ketua dev; Docker hidup sebelum I2 | Selesai |
| TMN-02 | 28 Nov 2026 | Perintah C2–C4 di daftar pengecekan I1 ditulis dengan singkatan `...` sehingga tidak bisa disalin | Pengecekan C2 gagal dijalankan | Perintah lengkap diberikan; daftar berikutnya selalu memakai perintah utuh | Selesai |
| TMN-03 | 28 Nov 2026 | `npm run build` di container gagal: *Cannot find module @rollup/rollup-linux-x64-musl*, karena `node_modules` dipakai bersama host Windows dan container Linux | A4 tidak bisa dijalankan di container | Build dari host; perbaikan permanen dicatat sebagai T-06 | Sementara |
| TMN-05 | 28 Nov 2026 | PostgreSQL di container memakai zona waktu UTC, sedangkan aplikasi menyimpan waktu booking dalam WIB (kolom tanpa zona waktu) | Perintah SQL manual yang memakai `now()` menggeser waktu 7 jam lebih awal dari maksud | Semua perintah SQL di buku uji memakai `timezone('Asia/Jakarta', now())`; UI-FAC-53 diperbaiki | Selesai |
| TMN-06 | 28 Nov 2026 | Ekstensi PHP GD tidak terpasang di image container, sehingga `UploadedFile::fake()->image()` gagal di tes | Tiga tes unggah foto gagal saat pertama dijalankan | Aplikasi tidak memakai GD (validasi foto memeriksa jenis berkas lewat fileinfo); tes memakai berkas PNG asli dari byte. Menambah GD ke Dockerfile tidak diperlukan | Selesai |
| TMN-07 | 29 Nov 2026 | Saat pengecekan I5c, B1 sekali gagal: tabel `facility.rooms` hilang di tengah proses tes. Penyebab paling mungkin: dua perintah `php artisan test` berjalan bersamaan pada database `filkomhub_test`; `RefreshDatabase` proses kedua menghapus schema milik proses pertama | Satu tes gagal; tidak dapat diulang (3 kali dijalankan ulang, selalu lulus) | Jalankan perintah tes satu per satu. Bila perlu paralel di kemudian hari, pakai database tes terpisah per proses | Selesai |
| TMN-08 | 29 Nov 2026 | B3 (Pint) gagal pada `DamageReportTest.php`: berkas diubah setelah Pint terakhir dijalankan, dan berisi byte NUL mentah di dalam string (dari skrip penyunting) | Pint gagal; git menganggap berkas sebagai biner | Byte NUL diganti escape `"\0"`, Pint dijalankan ulang; seluruh berkas teks diperiksa, tidak ada byte NUL lain. Ke depan Pint selalu dijalankan sebagai langkah terakhir sebelum commit | Selesai |
| TMN-09 | 29 Nov 2026 | Putaran pertama uji D otomatis: 54 dari 112 gagal karena skrip uji, bukan aplikasi (selektor menu `<nav>` padahal label ada di `<aside>`, tombol kirim ikut menangkap tombol Keluar, skrip tidak menunggu respons Livewire), lalu merambat ke skenario berikutnya | Hasil putaran pertama tidak bisa dipakai sebagai bukti | Akar penyebab dianalisis di `docs/fac/draf-perbaikan-uji-d.md`; skrip diperbaiki dan diberi status Diblokir untuk efek berantai; putaran 3 lulus semua | Selesai |
| TMN-10 | 30 Nov 2026 | Uji kinerja pertama di server tidak valid: k6 menghapus cookie setiap iterasi, sehingga pengguna virtual yang hanya login di iterasi pertama kembali ke halaman masuk dan yang terukur adalah halaman masuk | Angka kinerja awal (P95 ±19 s) tidak bisa dipakai | Skrip diberi `noCookiesReset: true` dan pemeriksaan bahwa respons bukan halaman masuk; semua pengukuran diulang | Selesai |
| TMN-11 | 30 Nov 2026 | Uji kinerja dari laptop ke server Azure tercemar jaringan: k6 laptop melaporkan koneksi diputus (`wsarecv ... forcibly closed`) dan P95 13–33 s untuk FAC 300 dan timeout untuk Portal/Advisor, sementara server menganggur (beban 0,14–0,57) dan log Caddy mencatat 86 kali "aborting with incomplete response" | Angka P95 awal (FAC 300 "tidak lulus") menyesatkan dan sempat menyalahkan VM burstable | k6 dijalankan di dalam VM lewat Caddy HTTPS lokal; hasil resmi memakai pengukuran itu (FAC 300 lulus, ADV 500 tidak). Angka laptop hanya dicatat sebagai catatan metode | Selesai |
| TMN-04 | 28 Nov 2026 | Halaman masuk belum sama dengan prototipe revisi 3 (ornamen, teks bantuan, panel kiri) | Kesesuaian UI/UX | Diperbaiki di commit `42978c7` dan `3501afa`; diuji di UI-FAC-23 s.d. 27 (lulus, T-LOG-24) | Selesai |

## Belum diuji

| Jenis | Cakupan | Rencana |
|---|---|---|
| Sisa uji antarmuka | CSV/XLSX UI-FAC-92/93 dibuka di Excel; tampilan kontrol tanggal/jam/berkas di browser berbahasa Indonesia | Manual oleh ketua dev; uji otomatis lainnya sudah lulus (T-LOG-24) |
| Konkurensi sungguhan | Dua pengajuan bersamaan lewat dua koneksi database (FAC-AC-02.4, FAC-NF-07) | Langkah 2; saat ini yang teruji adalah pengaman database ketika pemeriksaan aplikasi terlewati |
| Kinerja | P95 ≤ 2 detik pada 300 pengguna (FAC-NF-02, 03) | k6, Langkah 2 |
| Aksesibilitas | WCAG 2.1 AA, 360–1920 px (FAC-NF-05) | Lighthouse atau axe, Langkah 2 |
| Cakupan kode | ≥ 70% logika bisnis (FAC-NF-12) | `php artisan test --coverage` (perlu Xdebug atau PCOV di container) |
| UAT | 10 peserta, SUS ≥ 70, 9/10 berhasil booking ≤ 3 menit (FAC-NF-09) | Langkah 2 |

## Templat entri baru

```markdown
### T-LOG-NN · <tanggal> · <cakupan> (commit `<hash>`)

| Item | Isi |
|---|---|
| Penguji | |
| Cakupan | |
| Cara | |
| Hasil | |
| Catatan | |
```
