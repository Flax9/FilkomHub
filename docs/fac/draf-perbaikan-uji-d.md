# Draf rencana perbaikan uji antarmuka FAC (putaran D)

Status: **DILAKSANAKAN** 29 Nov 2026 (semua keputusan disetujui ketua dev; UI-FAC-65 diperbaiki di view,
UI-FAC-84 dinormalkan di semua halaman yang menerima `?ruang=`). Hasilnya di `docs/fac/log-uji-d-putaran-2.md`.
Isi di bawah adalah draf asli saat disusun, ketika belum ada kode, skrip, atau dokumen lain yang diubah. Disusun 29 Nov 2026 dari
`uji-log.txt`, `docs/fac/bukti-uji/hasil.json`, screenshot `docs/fac/bukti-uji/*.jpg`, skrip
`tests/Modules/Facility/Browser/{uji-antarmuka,lib}.mjs`, kode modul Facility, log nginx, dan query
SELECT ke database setelah uji.

Penanda keyakinan: **V** = sudah diverifikasi dari kode/screenshot/log/DB; **D** = dugaan yang masuk akal
tetapi belum dibuktikan dengan menjalankan ulang.

## 1. Ringkasan angka dan metode

| Hasil putaran D | Jumlah |
|---|---|
| Lulus | 52 |
| Lulus dengan catatan | 6 |
| Gagal | 54 |
| **Total** | 112 (105 UI + 7 DB) |

| Klasifikasi 54 kegagalan | Jumlah | ID |
|---|---|---|
| Bug skrip (akar) | 20 | 02, 18, 34, 35, 36, 42, 44, 47, 56, 66, 68, 70, 74, 76, 77, 89, 94, 97, 100, 104 |
| Efek berantai | 32 | 03, 37, 38, 39, 40, 41, 48, 49, 50, 51, 53, 54, DB-01, 57–62, DB-02, 67, DB-03, DB-04, 78, 79, 80, DB-05, 98, 99, 101, 103, DB-07 |
| Dugaan bug aplikasi | 2 | 65, 84 |
| Perlu dicek manual (murni) | 0 | (76 diberi catatan cek manual tambahan, lihat tabel) |

Metode:
1. Pesan galat tiap skenario dicocokkan ke baris skrip yang melempar (mis. `locator.innerText` timeout di
   akhir skenario = `navText()`; `strict mode violation` = `submitBooking()`).
2. Selektor/teks diverifikasi ke Blade dan komponen Livewire (`resources/views/layouts/app.blade.php`,
   `app/Modules/Facility/resources/views/livewire/*`, `app/Modules/Facility/Livewire/*`).
3. Screenshot skenario gagal dibaca untuk melihat keadaan halaman saat gagal.
4. Query SELECT pascauji: tabel `facility.bookings` **hanya berisi 5 booking seed (BK-DEMO-0001..0005)**.
   Artinya tidak satu pun booking dari skenario UI berhasil dibuat, yang menjelaskan seluruh rantai
   I2/I3/I5a/I6. Audit yang ada: `booking.approve` 1, `booking.reject` 1, `booking.auto_reject` 1,
   `booking.verify_view` 3, `maintenance.create` 4, `maintenance.cancel` 3, `report.export` 2,
   `access.denied` 18 (V).
5. Log nginx dipakai untuk mengukur waktu respons Livewire (unggah foto, filter laporan).

### Tiga akar penyebab utama (semuanya V)

| # | Akar | Bukti | Dampak |
|---|---|---|---|
| A | `nav[aria-label="Navigasi utama"]` tidak ada. Atribut `aria-label="Navigasi utama"` ada di `<aside>`, `<nav>` di dalamnya tanpa label | `resources/views/layouts/app.blade.php:26` dan `:35` | 11 skenario akar (02, 18, 42, 44, 56, 68, 74, 94, 97, 104) + rantainya |
| B | `form button[type=submit]` cocok 2 elemen: tombol formulir + tombol **Keluar** di menu profil (`<form method="POST" action="logout">`, selalu ada di DOM walau `<details>` tertutup) | `app.blade.php:88-93`; log: "resolved to 2 elements" | 34, 35, 36, 47, 66, 70, 100 → tidak ada booking UI yang tercipta |
| C | `settle()` tidak menunggu permintaan Livewire. `waitForLoadState('networkidle')` langsung selesai bila halaman sudah pernah mencapai networkidle, jadi sesudah aksi Livewire yang ditunggu hanya `waitForTimeout(ms)` | `lib.mjs:52-55`; log nginx: respons filter laporan selesai ±2 s setelah pilihan, unggah 6 MB selesai ±7 s | 76, 77, 89 |

## 2. Tabel 54 kegagalan

Singkatan: BS = Bug skrip; EB(x) = Efek berantai dari x; BA = Dugaan bug aplikasi.
Baris skrip mengacu ke `tests/Modules/Facility/Browser/uji-antarmuka.mjs` (U) dan `lib.mjs` (L).

| ID | Gejala singkat | Klasifikasi | Akar penyebab (terverifikasi) | Usulan perbaikan | Yakin |
|---|---|---|---|---|---|
| UI-FAC-02 | click timeout pada menu Ruang | BS (A) | Selektor `nav[aria-label=…]` tidak ada | U:72 ganti ke `page.getByRole('complementary', { name: 'Navigasi utama' })` atau `aside[aria-label="Navigasi utama"]`; jadikan konstanta `NAV` | V tinggi |
| UI-FAC-03 | `card('C1.2').innerText` timeout | EB(02) + kelemahan skrip | Skenario tidak membuka halaman sendiri; halaman Rani masih di `/portal` karena 02 gagal | U:81 tambahkan `await go(page, search(MON,'13:00','15:00'), 'rani')` sebelum `card()` | V tinggi |
| UI-FAC-18 | innerText timeout | BS (A) | 403 sudah lulus; gagal di `navText()` (U:24) | Perbaiki `navText` → `aside[aria-label="Navigasi utama"]` | V tinggi |
| UI-FAC-34 | strict mode, 2 tombol submit | BS (B) | `submitBooking` U:36 | Ganti ke `page.locator('main form button[type=submit]')` atau `page.getByRole('button', { name: /^(Booking sekarang|Ajukan booking)$/ })` (label dari `booking-form.blade.php:120-122`) | V tinggi |
| UI-FAC-37 | notifikasi "Booking disetujui: Belajar kelompok RPL" tidak ada | EB(34) | Booking tidak pernah dibuat (DB: 0 booking UI) | Tidak perlu ubah; ikut 34 | V tinggi |
| UI-FAC-35 | strict mode | BS (B) | sama dengan 34 | sama dengan 34 | V tinggi |
| UI-FAC-36 | strict mode | BS (B) | sama dengan 34 | sama dengan 34 | V tinggi |
| UI-FAC-38 | click "Ubah waktu" timeout | EB(34) | `state.rani34` undefined → `#bk-undefined` | ikut 34; tambahkan guard `need(state.rani34, 'Diblokir UI-FAC-34')` | V tinggi |
| UI-FAC-39 | `fill #edit-start` timeout | EB(38←34) | Form ubah waktu tidak terbuka | ikut 34; guard | V tinggi |
| UI-FAC-40 | click Batalkan timeout | EB(34) | `#bk-undefined` | ikut 34; guard | V tinggi |
| UI-FAC-41 | "Tab Riwayat tidak terbuka otomatis" | EB(34) | URL `?booking=undefined`. Aplikasi sudah mendukung: `MyBookings::mount()` (`Livewire/MyBookings.php:42-50`) pindah ke tab riwayat bila booking bukan mendatang; baris disorot `bg-brand-50` (`my-bookings.blade.php:36`) | ikut 34; guard. **Bukan bug aplikasi** | V tinggi |
| UI-FAC-42 | innerText timeout | BS (A) | 403 dan cek tombol lulus; gagal di `navText()` | perbaikan `navText` | V tinggi |
| UI-FAC-44 | innerText timeout | BS (A) | Teks "Unit Laboratorium: 2 pengajuan menunggu" sudah lulus; gagal di `navText()` U:521 | perbaikan `navText` | V tinggi |
| UI-FAC-47 | strict mode | BS (B) | `submitBooking` (kartu A2.5 dan teks bersaing sudah lulus) | sama dengan 34 | V tinggi |
| UI-FAC-48 | innerText timeout | EB(47) | `queueItem('Kuliah tamu RPL')` tidak ada | ikut 47; guard | V tinggi |
| UI-FAC-49 | "F2.3 tidak menampilkan pengajuan menunggu" | EB(36) | Hari Minggu: skrip memakai ulang `state.arif36` yang undefined; pengajuan Arif 18.00–19.30 tidak pernah dibuat | ikut 36 | V tinggi |
| UI-FAC-50 | innerText timeout di akhir | EB(47) | Tolak BK-DEMO-0003 **berhasil** (audit `booking.reject` Sari ada); gagal di U:605 `queueItem('Kuliah tamu RPL')` | ikut 47 | V tinggi |
| UI-FAC-51 | click Setujui timeout | EB(47) | Kartu "Kuliah tamu RPL" tidak ada | ikut 47 | V tinggi |
| UI-FAC-53 | kedaluwarsa tidak terjadi | EB(36/49) | `update … where code = 'undefined'` mengubah 0 baris. Penjadwal hidup (`docker compose ps`: scheduler Up; `FacilityServiceProvider.php:85` `facility:expire-bookings` everyMinute). **Bukan bug aplikasi** | ikut 36; tambahkan guard dan periksa jumlah baris hasil UPDATE (`UPDATE 1`) | V tinggi (sebab gagal); D untuk lulus setelah perbaikan |
| UI-FAC-54 | notifikasi "Booking disetujui: Kuliah tamu RPL" tidak ada | EB(47) | Bagian Arif (ditolak ×2, alasan) lulus; bagian Budi gagal karena booking 47 tidak ada | ikut 47 | V tinggi |
| DB-FAC-01 | `booking.approve` oleh Sari tidak ada | EB(51, 53) | Hanya 3 baris: reject Sari, approve Hendra, auto_reject Hendra. `booking.expire` juga belum ada (rantai 53) | ikut 47/36 | V tinggi |
| UI-FAC-56 | click menu Kelola ruang timeout | BS (A) | Selektor nav U:680 | perbaikan `NAV` | V tinggi |
| UI-FAC-57 | click "Tambah ruang" timeout | EB(56) | Halaman masih `/portal` | ikut 56 | V tinggi |
| UI-FAC-58 | `fill #code` timeout | EB(56/57) | Formulir tidak terbuka | ikut 56 | V tinggi |
| UI-FAC-59 | click "Ubah" timeout | EB(56) | `roomRow()` tidak ada di `/portal` | ikut 56 (opsional: `go('/facility/kelola-ruang')` di awal tiap skenario I4) | V tinggi |
| UI-FAC-60 | click "Nonaktifkan" timeout | EB(56) | sama | ikut 56 | V tinggi |
| UI-FAC-61 | notifikasi pembatalan tidak ada | EB(60) | F2.3 tidak pernah dinonaktifkan (tidak ada audit `room.deactivate`) | ikut 56 | V tinggi |
| UI-FAC-62 | click "Aktifkan" timeout | EB(56) | sama | ikut 56 | V tinggi |
| UI-FAC-65 | lebar dokumen 700 px di 360 px | **BA** | Lihat bagian 3. Tabel sudah di dalam `.scroll-x` (screenshot `UI-FAC-65b.jpg` terlihat benar), tetapi `<span class="sr-only">Aksi</span>` (`room-management.blade.php:122`) ber-`position:absolute` dan blok penampungnya adalah pembungkus `relative` di layout, bukan `.scroll-x`, sehingga lolos dari kliping dan memperlebar dokumen. Laporan utilisasi (tabel serupa, tanpa `sr-only` di `<th>`) lulus di 360 px (UI-FAC-96) | `room-management.blade.php:110` → `<div class="scroll-x relative">` | D kuat (mekanisme cocok dan pembanding lulus; belum dicek di DevTools) |
| DB-FAC-02 | `room.create F3.7` tidak ada | EB(56–62) | Tidak ada audit `room.*`. Baris `access.denied` yang diharapkan sudah ada (`facility.manage.index` Rani, `facility.approvals.index` Joko) | ikut 56 | V tinggi |
| UI-FAC-66 | strict mode | BS (B) | `submitBooking` | sama dengan 34 | V tinggi |
| UI-FAC-67 | jumlah pengingat 0 | EB(66) | `state.rem` undefined | ikut 66 | V tinggi |
| DB-FAC-03 | click "Ubah waktu" timeout | EB(66) | `#bk-undefined` | ikut 66 | V tinggi |
| UI-FAC-68 | innerText timeout | BS (A) | Pengalihan dan teks "Verifikasi booking" lulus; gagal di `navText()` U:878 | perbaikan `navText` | V tinggi |
| UI-FAC-70 | strict mode | BS (B) | `submitBooking` (bagian Arif) | sama dengan 34 | V tinggi |
| DB-FAC-04 | baris `A2.5\|0\|Joko` tidak ada | EB(70) | Joko tidak pernah memilih A2.5 karena 70 gagal sebelum langkah Joko. Baris E3.2 dan C1.2 ada | ikut 70 | V tinggi |
| UI-FAC-74 | innerText timeout | BS (A) | Ruang F2.3 terpilih (lulus); gagal di `navText()` U:957 | perbaikan `navText` | V tinggi |
| UI-FAC-76 | "Foto maksimal 5 MB" tidak ditemukan | BS (C), + cek manual | Screenshot masih "Mengunggah foto…". Log nginx: `_startUpload` 18:17:42, `upload-file` selesai 18:17:45, respons `_finishUpload` (9 KB) 18:17:49, sedangkan skrip hanya menunggu 1,5 s + 9 s sejak `setInputFiles`. Pesan di komponen benar: `DamageReportPage.php:61` "Foto maksimal 5 MB. Kecilkan ukurannya…", aturan `max:5120`, batas server cukup (nginx 12M, PHP 10M) | U:977-979: tunggu indikator `Mengunggah foto…` hilang (`page.getByText('Mengunggah foto').waitFor({ state: 'hidden', timeout: 30000 })`) lalu `see`; sama untuk PDF. Cek manual sekali di browser bahwa galat tampil dan indikator hilang (bagian PDF belum pernah terjangkau) | D sedang |
| UI-FAC-77 | pratinjau foto tidak tampil | BS (C) | Melanjutkan halaman dari 76 (masih mengunggah). Unggah kecil 18:17:53, `_finishUpload` 18:17:55, pratinjau diambil browser 18:17:57: pratinjau **memang** muncul, tetapi `isVisible()` (U:992) dicek sekali tanpa menunggu | U:992 ganti ke `await page.locator('img[alt="Pratinjau foto kerusakan"]').waitFor({ timeout: 30000 })`; sebelum 77 muat ulang `/facility/kerusakan?ruang=F2.3` agar galat dari 75/76 bersih | V sedang-tinggi |
| UI-FAC-78 | innerText timeout | EB(77) | Antrean Agus kosong (seeder tidak membuat laporan kerusakan; `maintenance-queue.blade.php:20` empty state) | ikut 77 | V tinggi |
| UI-FAC-79 | click "Proses" timeout | EB(77) | sama | ikut 77 | V tinggi |
| UI-FAC-80 | click "Tandai selesai" timeout | EB(77) | sama | ikut 77 | V tinggi |
| DB-FAC-05 | SQL `d.id = NaN` | EB(77) + kelemahan skrip | `state.dr` undefined → `Number(undefined)` | ikut 77; U:1061 guard `need(state.dr, 'Diblokir UI-FAC-77')` | V tinggi |
| UI-FAC-84 | ruang tidak terpilih untuk `f2.3` | **BA** | `DamageReportPage::$roomCode` diikat langsung ke `?ruang=` (`DamageReportPage.php:27-28`) tanpa normalisasi; `<option value>` huruf besar (`damage-report-page.blade.php:22`) | Tambah `mount()` yang menormalkan `strtoupper(trim(...))` (lihat bagian 3) | V tinggi |
| UI-FAC-89 | "Subtotal Sarana Prasarana" masih tampil | BS (C) | `wire:model.live="unit"` benar (`utilization-report.blade.php:35`), `scopeUnit()` benar untuk pimpinan. Log nginx: halaman 18:21:03, respons filter (8,6 KB vs 34 KB penuh) baru selesai 18:21:07, sedangkan skrip memeriksa `notSee` sekali setelah 900 ms. Screenshot menunjukkan pilihan Laboratorium tetapi tabel belum diperbarui | U:1138-1141: tunggu `tbody .kode` berjumlah 1 (`expect.poll`/loop seperti `see`) sebelum `notSee`; atau jadikan `notSee` berpolling | V tinggi |
| UI-FAC-94 | click menu Laporan utilisasi timeout | BS (A) | Selektor nav U:1210 | perbaikan `NAV` | V tinggi |
| UI-FAC-97 | click menu Jadwal perawatan timeout | BS (A) | Selektor nav U:1263 | perbaikan `NAV` | V tinggi |
| UI-FAC-98 | click "Jadwalkan perawatan" timeout | EB(97) | Halaman masih `/portal` | ikut 97 | V tinggi |
| UI-FAC-99 | click timeout | EB(97/98) | sama; langkah bentrok juga butuh "Ganti lampu" dari 98 | ikut 97 | V tinggi |
| UI-FAC-100 | strict mode | BS (B) | `submitBooking` (bagian Rani) | sama dengan 34 | V tinggi |
| UI-FAC-101 | notifikasi pembatalan perawatan tidak ada | EB(100) | Booking "Rapat himpunan" tidak pernah dibuat | ikut 100 | V tinggi |
| UI-FAC-103 | innerText timeout | EB(98) | `update … where note = 'Ganti lampu'` 0 baris; `mtItem('Ganti lampu')` tidak ada | ikut 97 | V tinggi |
| UI-FAC-104 | innerText timeout | BS (A) | 403 lulus; gagal di `navText()` U:1380 | perbaikan `navText` | V tinggi |
| DB-FAC-07 | `maintenance.create` Sari 0 | EB(98, 100, 103) | Hanya 4 create + 3 cancel milik Hendra (UI-FAC-102 lulus) | ikut 97/100 | V tinggi |

## 3. Dugaan bug aplikasi

| ID | Berkas terkait | Dampak | Usulan perbaikan | Risiko konflik Portal/Advisor |
|---|---|---|---|---|
| UI-FAC-65 | `app/Modules/Facility/resources/views/livewire/room-management.blade.php:110` (pembungkus tabel) dan `:122` (`<span class="sr-only">Aksi</span>`) | Halaman Kelola ruang bisa digulir mendatar ±340 px di 360 px; melanggar aturan "tanpa scroll horizontal di 360 px" (CLAUDE.md, FAC-NF-05) | Opsi a (disarankan): `<div class="scroll-x relative">` di baris 110. Opsi b: ganti `<span class="sr-only">` di `<th>` dengan `<th aria-label="Aksi">`. Verifikasi di DevTools sebelum/ sesudah (`document.documentElement.scrollWidth`) | Opsi a/b hanya berkas modul Facility: **aman**. Opsi c (tambah `position: relative` ke `.scroll-x` di `resources/css/app.css:96`) menyentuh CSS bersama: **tunda ke catatan-tertunda** (catat juga bahwa tabel modul lain dengan `sr-only` di dalam `.scroll-x` berisiko sama) |
| UI-FAC-84 | `app/Modules/Facility/Livewire/DamageReportPage.php` (belum punya `mount()`; tambah sebelum `updatedPhoto()` baris ±66) | Tautan `?ruang=f2.3` (diketik manual/dari sumber lain) membuka formulir tanpa ruang terpilih; pengguna harus memilih ulang. Tautan dari Portal sendiri sudah huruf besar (`FacilityLinkProvider.php:30`) sehingga dampak nyata kecil | `public function mount(): void { $this->roomCode = strtoupper(trim($this->roomCode)); }`. Pertimbangkan hal serupa di `BookingForm::mount()` (`BookingForm.php:60-68`, saat ini `?ruang=f2.3` akan **404** karena `where('code', …)` peka huruf; D, belum diuji) dan `SecurityVerification` bila menerima `?ruang=` | Hanya modul Facility: **aman** |

Catatan: UI-FAC-41 dan UI-FAC-53 yang semula dicurigai bug aplikasi **terbukti efek berantai** (V):
aplikasi menangani `?booking=` dan penjadwal `facility:expire-bookings` berjalan tiap menit; skrip
mengirim kode `undefined`.

## 4. Tinjauan 6 "lulus dengan catatan"

| ID | Catatan | Wajar? | Usulan |
|---|---|---|---|
| UI-FAC-19 | Petugas keamanan diarahkan ke Verifikasi booking, bukan Ruang | Wajar; perilaku sesuai I5b (UI-FAC-68 mengharapkan hal yang sama). Buku uji baris 61 usang | Perbarui harapan UI-FAC-19 di buku uji → lalu jadi Lulus biasa |
| UI-FAC-26 | Dijalankan di luar jam operasional, kotak menampilkan "Belum ada ruang kosong saat ini" | Wajar; prasyarat buku uji (hari kerja 07.00–09.59) tidak terpenuhi pada hari Minggu | Biarkan sebagai catatan, atau jalankan sekali di hari kerja pagi untuk kasus "Kosong sekarang sampai 10.00" |
| UI-FAC-91 | Hanya informasi periode dan isi baris F2.3 (98,0 dan 12,5 sesuai) | Wajar, tetapi sebenarnya Lulus penuh | Skrip: pisahkan `ctx.info` (informasi) dari `ctx.notes` (penyimpangan) agar tidak dihitung "dengan catatan" |
| UI-FAC-92 | Isi CSV diperiksa program; pembukaan di Excel perlu cek manual | Wajar | Tetap catatan sampai dibuka manual di Excel |
| UI-FAC-93 | XLSX valid; pembukaan di Excel perlu cek manual | Wajar | sama dengan 92 |
| DB-FAC-06 | Hanya isi hasil query (csv dan xlsx oleh Prof. Wahyu) | Wajar, sebenarnya Lulus penuh | Pindahkan ke `ctx.info` |

Catatan tambahan: UI-FAC-46 lulus tanpa catatan padahal skrip menyiapkan catatan jumlah antrean; karena
35/36 gagal, antrean Sari kebetulan hanya berisi A2.5. Setelah perbaikan B, 46 dan 51 kemungkinan menjadi
"lulus dengan catatan" (jumlah antrean ≠ yang tertulis di buku uji) (D).

## 5. Urutan langkah yang diusulkan

| Langkah | Isi | Berkas | Butuh persetujuan? |
|---|---|---|---|
| 1 | Perbaikan A: konstanta `NAV = page => page.getByRole('complementary', { name: 'Navigasi utama' })`; pakai di `navText` (U:24) dan klik menu (U:72, 680, 1210, 1263) | skrip uji | ya (skrip) |
| 2 | Perbaikan B: tombol submit `main form button[type=submit]` di `submitBooking` (U:36) | skrip uji | ya |
| 3 | Perbaikan C: helper `livewireIdle(page)` di `lib.mjs` (tunggu respons `/livewire/update` atau polling kondisi), dipakai di 76, 77, 89; `notSee` diberi opsi polling | skrip uji, `lib.mjs` | ya |
| 4 | Ketahanan: guard `need(state.x, 'Diblokir UI-FAC-…')` untuk skenario yang memakai `state.*` (38–41, 48–51, 53, 67, DB-03, 79–80, DB-05, 101, 103); `go()` eksplisit di awal 03 dan skenario I4/I6; periksa hasil `UPDATE n` pada `sql()` untuk 53/66/103; status baru "Diblokir" agar efek berantai terpisah dari gagal | skrip uji | ya |
| 5 | Pisahkan `ctx.info` vs `ctx.notes` (91, DB-06, DB-03, DB-02) | `lib.mjs` | ya |
| 6 | Jalankan ulang seluruh uji (catatan: skrip menjalankan `migrate:fresh --seed`, menghapus data dev) | – | ya |
| 7 | Tinjau hasil putaran baru; perkiraan: kegagalan turun ke 65 dan 84 saja, plus kemungkinan temuan baru di skenario yang selama ini tidak terjangkau (34–40, 47–54, 56–62, 66–67, 76 bagian PDF, 78–80, 98–103) | – | – |
| 8 | Perbaiki bug aplikasi 65 dan 84 (bila disetujui) + tes PHPUnit/Livewire kecil untuk `?ruang=f2.3`; jalankan `vendor/bin/pint` dan suite Facility | modul Facility | ya |
| 9 | Jalankan ulang skenario terkait (65, 84) atau seluruh uji untuk bukti akhir | – | ya |

Perubahan buku uji `docs/fac/uji-antarmuka.md` yang diperkirakan perlu (D, menunggu keputusan):

| Skenario | Masalah | Usulan teks |
|---|---|---|
| UI-FAC-19 (baris 61) | Harapan "diarahkan ke halaman Ruang" usang sejak I5b | "Langsung diarahkan ke Verifikasi booking; beranda Portal tetap bisa dibuka" |
| UI-FAC-46, 51 (baris 109, 114) | "hanya A2.5" dan "Antrean (0)" hanya benar bila I2 tidak dijalankan sebelumnya | Tambah catatan "bila dijalankan berurutan setelah UI-FAC-35/36, pengajuan itu ikut tampil" |
| UI-FAC-66 (baris 165) | F4.8 sudah diubah menjadi perlu persetujuan di UI-FAC-59, jadi tidak lagi "langsung disetujui" | Ganti ruang ke E3.2 (seperti yang dipakai skrip) |
| UI-FAC-70 (baris 182) | A2.5 08:00–10:00 bisa bentrok kuliah 09.30–12.00 tergantung hari | Ganti jam ke 13:00–15:00 atau tulis "jam tanpa kuliah" |
| UI-FAC-36 | Sudah ada catatan kasus hari Minggu (18:00–19:30) | Tidak perlu |

## 6. Pertanyaan keputusan

1. Setujui perbaikan skrip langkah 1–5 (hanya `tests/Modules/Facility/Browser/*`)?
2. Setujui jalankan ulang penuh (memanggil `migrate:fresh --seed`, data dev terhapus)?
3. UI-FAC-65: pakai opsi a (`scroll-x relative` di view modul, tanpa konflik) atau opsi c (CSS bersama, ditunda ke `docs/fac/catatan-tertunda.md`)?
4. UI-FAC-84: normalisasi hanya di Lapor kerusakan, atau juga di `BookingForm` (yang kini 404 untuk kode huruf kecil) dan halaman lain yang menerima `?ruang=`?
5. Boleh memperbarui buku uji untuk UI-FAC-19, 46, 51, 66, 70 seperti tabel di bagian 5?
6. Perlukah satu putaran tambahan di hari kerja pukul 07.00–09.59 untuk menutup catatan UI-FAC-26, dan siapa yang membuka CSV/XLSX di Excel (UI-FAC-92/93)?
