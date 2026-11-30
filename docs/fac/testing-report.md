# Testing report Modul Smart Facility (FAC)

FilkomHub, Project Phase 2. Disusun 29 November 2026 oleh pemilik modul FAC, berdasarkan rencana di
`docs/fac/test-plan.md`. Semua angka berasal dari pengujian yang benar-benar dijalankan, kecuali UAT yang
merupakan **simulasi dengan data sintesis** atas izin dosen pengampu.

## 1. Ringkasan

| Pengujian | Hasil | Kesimpulan |
|---|---|---|
| Tes otomatis PHPUnit modul Facility | **183 tes lulus**; seluruh suite `main` (FAC + POR + ADV + Core) **548 tes, 2902 assertion lulus** | Lulus |
| Uji antarmuka (Playwright) | **112/112**: 105 skenario UI + 7 pemeriksaan database (105 lulus, 7 lulus dengan catatan) | Lulus |
| Acceptance criteria | **48 dari 51 AC Teruji**; 2 Sebagian (01.1 kinerja, 02.4 konkurensi lewat UI), 1 di evaluasi kualitas (11.5 TLS) | Semua AC Must dan Should teruji |
| Konkurensi | 20 pengajuan bersamaan untuk slot yang sama: **1 disetujui, 19 ditolak**; 2 admin menyetujui pengajuan bentrok bersamaan: **1 disetujui, 1 otomatis ditolak**; **0** pasangan booking disetujui bertumpuk | Lulus (FAC-NF-07) |
| Aksesibilitas (axe-core, WCAG 2.1 A/AA) | 12 halaman × 2 lebar: awalnya 2 jenis pelanggaran (DEF-06, DEF-07), setelah perbaikan **0 pelanggaran**; **0** gulir mendatar di 360 px | Lulus (FAC-NF-05) |
| Kinerja (k6, di deployment Azure) | 100 pengguna: P95 ≤ 0,83 s, 0% gagal; 300 pengguna: P95 13–33 s | FAC-NF-02 lulus sampai 100 pengguna; FAC-NF-03 (300) tidak lulus pada VM 2 vCPU burstable |
| UAT (simulasi, data sintesis) | U2 booking: 10/10 berhasil, median 38,2 s, SUS 74,5; U5 persetujuan: 3/3, tanpa salah aksi, SUS 84,2 | Kriteria terpenuhi pada simulasi |
| Integrasi dengan Portal dan Advisor | V1–V10 lulus; notifikasi Penting ke aplikasi dan email; tautan helpdesk ke formulir Facility | Lulus |
| Defect | 7 defect (DEF-01 s.d. 07), **semuanya Diverifikasi**; 0 terbuka | – |

## 2. Lingkungan pengujian

| Komponen | Isi |
|---|---|
| Aplikasi | Docker Compose lokal di laptop pengembang: PHP 8.3-FPM, Laravel 12, nginx, PostgreSQL 16, Redis, worker antrean, penjadwal, `ai-service` |
| Basis data | `filkomhub_test` untuk PHPUnit (`RefreshDatabase`); `filkomhub` development untuk uji antarmuka, konkurensi, dan aksesibilitas (`migrate:fresh --seed`) |
| Browser | Chromium 1248 (Playwright 1.65.1), lebar 1280 dan 360 px |
| Versi kode | `main` setelah PR #8 (`22237f3`) dan perbaikan Langkah 2 di branch `FAC` |

## 3. Hasil per level

### 3.1 Unit dan integrasi (PHPUnit)

| Kelompok | Tes | Yang diuji |
|---|---|---|
| Katalog dan ketersediaan (I1) | 33 | Status tersedia/terpakai/tidak tersedia beserta alasan, filter, grid jam, panel "Hari ini" |
| Booking inti (I2) | 43 | Data minimum, bentrok tiga sumber, aturan ruang, exclusion constraint, ubah dan batal, notifikasi idempoten, Portal tidak terjangkau (FAC-AC-03.4) |
| Persetujuan admin (I3) | 20 | Antrean per unit, prioritas akademik, setujui dengan penolakan otomatis, tolak beralasan, kedaluwarsa |
| Kelola ruang dan hak akses (I4) | 23 | CRUD ruang per unit, nonaktif dengan konfirmasi, audit perubahan aturan, 403 tercatat, akses staf (KD-12) |
| Pengingat (I5a) | 10 | Pengingat 1 jam sebelum mulai, tanpa duplikat, kunci penjadwal (DEF-05) |
| Verifikasi keamanan (I5b) | 7 | Data minimum, akses tercatat |
| Laporan kerusakan (I5c) | 12 | Laporan dengan foto, status maju, tutup, notifikasi pelapor |
| Tautan dari Portal (I5d) | 6 | `FacilityLinks`, banner helpdesk, kode ruang huruf kecil |
| Laporan utilisasi (I5e) | 16 | Perhitungan jam terpakai/tersedia, batas unit, agregat pimpinan, CSV dan XLSX |
| Jadwal perawatan (I6) | 13 | Sekali/mingguan, bentrok dengan booking, akhiri dan batalkan |
| **Total Facility** | **183** | Ditambah tes Core dan Portal yang menguji titik integrasi FAC |

### 3.2 Sistem: uji antarmuka

Dijalankan dari sudut pengguna dengan akun demo per peran. Buku uji dan bukti tangkapan layar per
skenario ada di `docs/fac/uji-antarmuka.md` dan `docs/fac/bukti-uji/`.

| Putaran | Waktu (29 Nov 2026) | Hasil | Catatan |
|---|---|---|---|
| 1 | 01.05–01.25 | 52 lulus, 54 gagal | Mayoritas kesalahan skrip uji (TMN-09) |
| 3 | 02.15–02.35 | 112/112 | Setelah perbaikan DEF-03, DEF-04, dan skrip |
| Integrasi FAC + POR | 12.36–12.56 | 112/112 | UI-FAC-37 disesuaikan dengan beranda Portal baru |
| Integrasi + ADV | 14.22–14.42 | 112/112 | UI-FAC-01 disesuaikan dengan akun demo ADV |
| Revisi ADV dan POR | 17.28–17.50 | **112/112** | Skrip UI-FAC-31, 97, 103 tidak lagi bergantung jam |

Tujuh skenario "lulus dengan catatan": UI-FAC-36, 39, 49 (penyesuaian jam karena hari uji Minggu),
UI-FAC-46, 51 (data dari skenario sebelumnya ikut tampil di antrean), dan UI-FAC-92, 93 (berkas CSV dan
XLSX diperiksa secara program, belum dibuka langsung di Excel).

### 3.3 Konkurensi

`tests/Modules/Facility/Concurrency/race.sh` menjalankan banyak proses PHP terpisah, masing-masing dengan
koneksi PostgreSQL sendiri, yang dilepas pada mikrodetik yang sama. Bukti: `docs/fac/bukti-uji/konkurensi.txt`.

| Skenario | Hasil | Mekanisme yang terbukti |
|---|---|---|
| A. 20 pemesan, ruang F2.3 (langsung disetujui), slot sama | 1 Disetujui, 19 `BookingRejected` | Kunci baris ruang (`lockForUpdate`) dan pemeriksaan bentrok di dalam transaksi |
| B. 2 admin menyetujui 2 pengajuan bentrok di A2.5 bersamaan | 1 Disetujui dan pengajuan lawan otomatis Ditolak; admin kedua menerima "Booking ini sudah berstatus Ditolak" | Kunci baris pengajuan dan pemeriksaan ulang status (KD-03) |
| Seluruh basis data | 0 pasangan booking Disetujui yang bertumpuk | Exclusion constraint `btree_gist` sebagai pengaman terakhir |

Dijalankan tiga kali dengan hasil yang sama.

### 3.4 Aksesibilitas

`tests/Modules/Facility/Browser/aksesibilitas.mjs` (axe-core 4, tag `wcag2a`, `wcag2aa`, `wcag21a`,
`wcag21aa`). Bukti: `docs/fac/bukti-uji/aksesibilitas.json`.

| Putaran | Halaman × lebar | Pelanggaran | Gulir mendatar di 360 px |
|---|---|---|---|
| Sebelum perbaikan | 12 × 2 | `label-content-name-mismatch` di 22 kombinasi (layout bersama), `scrollable-region-focusable` di 2 kombinasi | 0 |
| Setelah DEF-06 dan DEF-07 | 12 × 2 | **0** | 0 |

Aturan yang lulus antara lain kontras warna (≥ 4,5:1), label form, nama tombol dan tautan, struktur
heading, dan atribut ARIA. Pengujian pembaca layar manual belum dilakukan.

### 3.5 Penerimaan: simulasi UAT dengan data sintesis

> **Simulasi dengan data sintesis, bukan peserta nyata**, atas izin dosen pengampu karena keterbatasan
> waktu Phase 2. Metode: Keystroke-Level Model dari langkah nyata di antarmuka, faktor persona Tahap 4,
> variasi log-normal, seed tetap. Rincian: `docs/uat-sintesis/hasil.md`.

| Tugas (Tahap 1 F.6) | Peserta sintesis | Berhasil | Median waktu | Terlama | SUS rata-rata | Kriteria |
|---|---|---|---|---|---|---|
| U2 Membooking ruang untuk 20 orang esok pukul 13.00 | 7 mahasiswa (2 baru), 3 dosen | 10/10 | 38,2 s | 52,3 s | 74,5 | ≥ 9/10 dalam ≤ 3 menit dan ≤ 3 layar, SUS ≥ 70: terpenuhi |
| U5 Menyetujui dan menolak dengan alasan | 3 admin | 3/3 | 17,9 s | 19,4 s | 84,2 | Tanpa salah aksi, alasan terisi: terpenuhi |

Batas "≤ 3 layar" untuk U2 juga terverifikasi oleh uji sungguhan UI-FAC-34 (pencarian → formulir → hasil).

## 4. Cakupan acceptance criteria

Rincian per AC di `docs/fac/matriks-ac.md`.

| Status | Jumlah | AC |
|---|---|---|
| Teruji | 48 | Semua AC kecuali tiga di bawah |
| Sebagian | 2 | 01.1 (fungsi teruji; P95 ≤ 2 detik diukur di deployment), 02.4 (konkurensi teruji di tingkat layanan dan basis data, bagian 3.3) |
| Diukur di evaluasi kualitas | 1 | 11.5 (TLS ≥ 1.2 dan enkripsi data pribadi; bergantung deployment) |

## 5. Defect

Rincian di `docs/fac/defect-log.md`.

| ID | Ringkasan | Ditemukan oleh | Severity | Status |
|---|---|---|---|---|
| DEF-01 | Tolak tanpa alasan memunculkan galat server | PHPUnit (I3) | Major | Diverifikasi |
| DEF-02 | Kode ruang huruf kecil tercatat di lantai yang salah | PHPUnit (I4) | Minor | Diverifikasi |
| DEF-03 | Kode ruang huruf kecil di tautan tidak dikenali | Uji antarmuka | Minor | Diverifikasi |
| DEF-04 | Gulir mendatar Kelola ruang di 360 px | Uji antarmuka | Minor | Diverifikasi |
| DEF-05 | Kunci penjadwal 24 jam setelah penjadwal mati | Uji antarmuka | Major | Diverifikasi |
| DEF-06 | Nama aksesibel logo dan menu profil tidak memuat teks terlihat | axe-core | Minor | Diverifikasi |
| DEF-07 | Area gulir tidak terjangkau keyboard | axe-core | Minor | Diverifikasi |

| Severity | Jumlah | Terbuka |
|---|---|---|
| Critical | 0 | 0 |
| Major | 2 | 0 |
| Minor | 5 | 0 |

Temuan lingkungan dan dokumen (bukan defect aplikasi) dicatat sebagai TMN-01 s.d. TMN-09 di `TESTING.md`.

## 6. Analisis

### 6.1 Yang terbukti

- **Nol double booking** pada beban bersamaan, dengan tiga lapis pengaman: kunci baris, pemeriksaan bentrok
  dalam transaksi, dan exclusion constraint.
- **Integrasi** dengan Portal (notifikasi bertingkat, idempoten, tetap aman saat Portal gagal) dan Advisor
  (peran bersama, akses staf) tidak merusak perilaku FAC: uji antarmuka tetap 112/112 setelah setiap PR.
- **Hak akses** per peran dan unit, termasuk percobaan akses ditolak yang tercatat.

### 6.2 Kinerja

Diukur 30 Nov 2026 terhadap deployment `https://filkomhub.indonesiacentral.cloudapp.azure.com` (Azure VM
B2s_v2: 2 vCPU burstable, 8 GiB; PHP-FPM 24 proses; cache config/route/view; HTTPS lewat Caddy) dengan
`tests/Modules/Facility/Kinerja/ketersediaan.js` dari laptop. Setiap pengguna virtual login SSO sekali, lalu
berulang membuka halaman cari ruang, detail ruang, dan formulir booking. Bukti: `docs/fac/bukti-uji/kinerja-*.json`.

| Skenario | Pengguna bersamaan | Jeda antar halaman | P95 cari / detail / formulir | Gagal | Target P95 ≤ 2 s |
|---|---|---|---|---|---|
| Ringan | 20 | 1–3 s | 0,50 / 0,40 / 0,38 s | 0,2% | Lulus |
| Pola wajar | **100** | 8–24 s | **0,83 / 0,69 / 0,75 s** | **0%** | **Lulus** |
| Pola wajar | **300** | 8–24 s | 32,98 / 12,96 / 15,63 s (median 0,42 s) | 0,3% | **Tidak lulus** |
| Beban berat | 300 | 1–3 s | 24,85 / 17,81 / 19,80 s | 1,7% | Tidak lulus |

Analisis:

- FAC-NF-02 (P95 ≤ 2 s) terpenuhi sampai sekitar 100 pengguna bersamaan; **FAC-NF-03 (300 pengguna) belum
  terpenuhi pada ukuran VM ini**. Pada 300 pengguna beban server mencapai 7,4 pada 2 vCPU: CPU jenuh dan VM
  seri B (burstable, kapasitas dasar sekitar 40% dari 2 vCPU) membatasi CPU setelah kredit habis.
- Tanpa beban, halaman tersaji 136–211 ms di server (di laptop pengembang ±2,2 s karena bind mount Windows,
  sehingga angka laptop tidak dipakai).
- Halaman cari paling berat karena menghitung ketersediaan semua ruang dari jadwal kuliah, booking, dan
  perawatan pada setiap permintaan.
- Langkah perbaikan yang diusulkan (Langkah 3/refinement): VM non-burstable dengan 4 vCPU atau lebih,
  cache hasil ketersediaan per tanggal-jam (invalidasi saat booking/perawatan berubah), `opcache.validate_timestamps=0`
  di produksi, dan penyetelan PHP-FPM yang permanen di image produksi.
- Catatan metode: pengukuran pertama tidak valid karena k6 menghapus cookie setiap iterasi sehingga pengguna
  virtual kembali ke halaman masuk (TMN-10). Skrip diperbaiki (`noCookiesReset`, pemeriksaan bukan halaman
  masuk) dan semua angka di atas berasal dari skrip yang sudah diperbaiki.

### 6.3 Keterbatasan

| Keterbatasan | Dampak |
|---|---|
| UAT memakai data sintesis | Tidak menangkap kebingungan nyata pengguna; perlu UAT dengan peserta bila waktu memungkinkan |
| Cakupan kode belum diukur (PCOV belum ada di image) | FAC-NF-12 hanya terpenuhi pada sisi batas modul (`ModuleBoundaryTest`) |
| Pengujian pembaca layar manual belum dilakukan | Aksesibilitas hanya dari pemeriksaan otomatis |
| CSV/XLSX belum dibuka langsung di Excel | Isi berkas sudah diperiksa secara program |
| Data akademik dummy | Sinkron jadwal teruji melalui kontrak, belum dengan Sistem Akademik sungguhan |

## 7. Kesimpulan

Modul FAC **lulus pengujian fungsional** untuk seluruh FR Must, Should, dan Could. 48 dari 51 AC teruji. Tidak ada
defect terbuka. Di deployment, HTTPS dengan TLS 1.2/1.3 terverifikasi dan kinerja memenuhi target sampai 100
pengguna bersamaan; target 300 pengguna (FAC-NF-03) belum terpenuhi pada VM 2 vCPU burstable dan menjadi bahan
refinement.
