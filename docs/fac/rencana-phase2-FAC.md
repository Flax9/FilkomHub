# Rencana pengerjaan Modul Facility (FAC), Project Phase 2

Draf, 28 November 2026. Branch kerja: `FAC`.

> **Status 29 Nov 2026.** Langkah 0 dan Langkah 1 FAC selesai; FAC, POR, dan ADV sudah di `main`
> (PR #1 s.d. #5). Rencana lintas modul untuk Langkah 2 sampai 5 ada di
> [`docs/rencana-phase2.md`](../rencana-phase2.md); dokumen ini tetap menjadi rincian FAC. Penyebutan
> `develop` dan "branch kecil dari `FAC`" di bawah sudah tidak berlaku: semua pekerjaan di branch `FAC`
> lalu PR ke `main`. Penomoran NFR di bagian Langkah 4 perlu disesuaikan dengan SRS (lihat rencana
> lintas modul bagian 9).

Sumber acuan: dokumen gabungan Tahap 1–4 (`RPL-B-Project Phase-1-FilkomHub`). Bagian yang dipakai: 3.2 FR, 4.3 NFR, 5.2 UC/US, Bagian C (51 AC FAC), 7.1 MoSCoW, 7.2 sprint, ERD 7.4 schema facility, sequence 4.2, state 6.1, dan layar SCR-12 sampai SCR-18.

**Target Phase 2:** working software yang terintegrasi, teruji, kualitasnya terukur, dan siap dipresentasikan. Untuk FAC, artinya:

1. Fitur Must berjalan penuh dan terintegrasi dengan Portal lewat event.
2. Setiap AC punya test case dengan hasil yang tercatat.
3. NFR FAC diukur.
4. Modul bisa didemokan dari deployment.

## Kemajuan

| Langkah | Status | Catatan |
|---|---|---|
| Langkah 0 (prasyarat Core) | Selesai | C4 (paket XLSX) dipindah ke I5; C5 lewat `storage:link` |
| I1 katalog dan pencarian | Selesai | Termasuk panel "Hari ini di FILKOM" di halaman masuk |
| I2 booking inti | Selesai | Uji konkurensi dua koneksi sungguhan dijadwalkan di Langkah 2; disesuaikan di I3 (KD-01) |
| I3 persetujuan admin | Selesai | KD-01 s.d. KD-04 |
| I4 kelola ruang dan hak akses | Selesai | KD-05 s.d. KD-07; FAC-AC-11.5 (TLS, enkripsi) diukur di Langkah 4 |
| I5a pengingat 1 jam | Selesai | Penjadwal tiap menit; `reminder_sent_at` direset saat waktu diubah |
| I5b verifikasi keamanan | Selesai | Data minimum; setiap pemeriksaan tercatat |
| I5c laporan kerusakan | Selesai | KD-09; URL formulir `/facility/kerusakan?ruang=` |
| I5d tautan dari Portal | Selesai | Kontrak `FacilityLinks` di Core; panduan untuk POR di `kontrak-portal.md`; sisi Portal = T-09 |
| I5e laporan utilisasi | Selesai | KD-08, KD-10; CSV dan XLSX tanpa paket Composer baru |
| I6 jadwal perawatan | Selesai | KD-11; seluruh iterasi konstruksi (Langkah 1) selesai |

Pekerjaan yang ditunda karena berisiko konflik ada di [catatan-tertunda.md](catatan-tertunda.md).

## Keputusan desain

Keputusan yang menyimpang dari dokumen Tahap 1–4 atau mengisi hal yang belum diatur. Aturan di CLAUDE.md: bila ada konflik, SRS dan acceptance criteria menang.

| ID | Tanggal | Keputusan | Alasan | Dampak |
|---|---|---|---|---|
| KD-01 | 2026-11-28 | Pada ruang perlu persetujuan, atau bila pemesan pengurus organisasi, pengajuan **boleh bentrok** dengan pengajuan lain yang masih Diajukan; semuanya bersaing di antrean admin. Exclusion constraint hanya untuk status Disetujui. Booking yang langsung disetujui tetap ditolak bila bentrok dengan booking aktif apa pun | ERD 7.4 (constraint untuk Diajukan dan Disetujui) bertentangan dengan FAC-AC-14.3 dan layar persetujuan prototipe (dua pengajuan bentrok dengan penanda prioritas). AC menang | Menyimpang dari ERD 7.4. Nol double booking (FAC-NF-07) tetap dijamin karena dua booking Disetujui tidak mungkin bentrok. FAC-AC-02.4 ("hanya satu yang berhasil") ditafsirkan: hanya satu yang akhirnya **disetujui**, yang lain ditolak (KD-03) |
| KD-02 | 2026-11-28 | Prioritas akademik hanya **penanda**: tag "Prioritas: akademik" dan urutan tampil (akademik dulu, lalu yang diajukan lebih dulu). Admin tetap bebas memilih | Bunyi FAC-AC-14.3: "ditandai berprioritas lebih tinggi"; FAC-F-07 menempatkan keputusan di admin | Tidak ada keputusan otomatis oleh sistem |
| KD-03 | 2026-11-28 | Saat satu pengajuan disetujui, pengajuan lain yang bentrok **otomatis ditolak** dengan alasan "Waktu ini sudah disetujui untuk kegiatan lain…" dan pemesannya diberi notifikasi Penting | Admin cukup satu klik; pemesan segera tahu agar bisa mencari ruang lain | Tercatat di audit sebagai `booking.auto_reject` dengan admin sebagai pelaku |
| KD-05 | 2026-11-28 | Menonaktifkan ruang **membatalkan otomatis** booking mendatang (Diajukan/Disetujui) di ruang itu, dengan alasan "Ruang dinonaktifkan: …", dan pemesannya diberi notifikasi Penting | FAC-AC-05.3 hanya mewajibkan konfirmasi dan pemberitahuan; prototipe membiarkan status booking tetap Disetujui sehingga data tidak konsisten | Riwayat dan audit (`booking.cancel_room_inactive`) mencatat admin sebagai pelaku; booking yang sudah lewat tidak diubah |
| KD-06 | 2026-11-28 | Kode ruang **tidak bisa diubah** setelah dibuat; ruang **tidak dihapus**, cukup dinonaktifkan; ruang baru otomatis masuk unit admin pembuatnya | Kode ruang adalah identitas di URL dan tautan dari Portal (FAC-F-20); FAC-F-09 hanya menyebut tambah, ubah, nonaktifkan | Riwayat booking dan laporan utilisasi tetap utuh |
| KD-07 | 2026-11-28 | Percobaan akses di luar peran (403) dicatat ke `facility.audit_logs` hanya untuk halaman dan aksi **Facility** | Pencatatan untuk semua modul memerlukan perubahan middleware Core (`EnsureRole`), berkas bersama | Pencatatan lintas modul ditunda sebagai T-08 |
| KD-08 | 2026-11-28 | Laporan utilisasi: **jam terpakai** = booking Disetujui + jadwal kuliah; **jam tersedia** = jam operasional dikurangi perawatan; kolom kuliah dan booking ditampilkan terpisah | FAC-AC-10.1 tidak menjelaskan apakah kuliah dihitung; laporan dipakai untuk keputusan renovasi atau penambahan ruang (FAC-US-10), sehingga pemakaian fisik ruang lebih relevan | Persentase menggambarkan seberapa penuh ruang secara fisik |
| KD-09 | 2026-11-28 | Laporan kerusakan: pelapor semua peran Facility kecuali pimpinan; petugas pemeliharaan menangani **semua unit**; status hanya maju (Baru → Diproses → Selesai, Baru boleh langsung Selesai) lalu **Tutup**; foto opsional (JPG/PNG/WebP ≤ 5 MB) disimpan di disk `public` dengan nama acak | FAC-F-13 dan prototipe tidak membagi petugas per unit; AC-08.4 membedakan Selesai dan ditutup | Foto bisa dibuka siapa pun yang tahu URL-nya (nama acak); dievaluasi ulang di Langkah 4 (keamanan data) |
| KD-10 | 2026-11-29 | Laporan utilisasi menghitung **semua hari** termasuk Sabtu–Minggu. CSV: UTF-8 dengan BOM, pemisah titik koma, desimal koma. XLSX ditulis sendiri di modul Facility (SpreadsheetML lewat ZipArchive), tanpa paket Composer | Aturan ruang tidak membedakan hari dan booking akhir pekan diterima; format CSV mengikuti Excel berlokal Indonesia; `composer.json` adalah berkas bersama | Persentase lebih rendah karena akhir pekan jarang dipakai; XLSX hanya satu lembar tanpa gaya (cukup untuk AC-10.3) |
| KD-11 | 2026-11-29 | Jadwal perawatan: booking aktif yang bentrok **ditampilkan dulu**, lalu **dibatalkan** setelah admin mengonfirmasi, dengan notifikasi Penting ke pemesan. Pengulangan mingguan disimpan per kejadian dalam satu seri (maksimal 26); perawatan yang bertumpuk di ruang yang sama ditolak; perawatan bisa dibatalkan (satu kejadian atau seri selanjutnya) atau diakhiri sekarang bila berlangsung | AC-09.3 hanya menyebut "admin diminta menyelesaikannya"; konsisten dengan KD-05 | Booking yang dibatalkan tidak dipulihkan bila perawatan kemudian dibatalkan |
| KD-04 | 2026-11-28 | Notifikasi kedaluwarsa bertingkat **Penting** | SRS 2.4 tidak menyebut tingkatnya; dampaknya setara penolakan (pemesan tidak mendapat ruang) | Selalu dikirim ke aplikasi dan email |
| KD-12 | 2026-11-29 | Staf ULT dan Staf Akademik (peran dari modul Advisor) boleh mencari, membooking ruang, dan melapor kerusakan **seperti dosen**; tidak mendapat halaman admin, laporan utilisasi, atau verifikasi keamanan | Mereka pengguna kampus yang juga butuh ruang rapat dan bisa menemukan kerusakan; diputuskan ketua dev saat integrasi ADV | `FacilityAccess::PEMESAN`, `PELAPOR`, `ALL`; menu Facility tampil untuk kedua peran |

## Posisi saat ini (awal Phase 2)

| Sudah ada (fondasi) | Belum ada |
|---|---|
| Route `/facility`, dasbor placeholder, tabel `facility.rooms` sederhana | Semua fitur bisnis FAC |
| `AcademicSystem` + `AkademikDummyAdapter` (jadwal kuliah dummy) | Sinkronisasi jadwal ke `facility.class_schedules` |
| Event `NotificationRequested` ke Portal | Field tingkat (Info/Penting) dan kunci idempotensi (wajib menurut FAC-AC-03.1, 03.3, NF-11) |
| Peran `mahasiswa`, `dosen`, `admin_fasilitas` | Peran keamanan, pemeliharaan, pimpinan, pengurus LO/LSO, serta unit kerja admin |

## Langkah 0: PR `core:` yang harus masuk duluan

Daftar ini menyentuh `app/Core` atau berkas bersama. Sesuai CONTRIBUTING, kirim sebagai PR terpisah ke `develop` dengan review 1 anggota lain. Kerjakan paling awal karena fitur FAC bergantung padanya.

| # | Perubahan | Alasan (FR/AC) | Dampak ke modul lain |
|---|---|---|---|
| C1 | Tambah peran `petugas_keamanan`, `petugas_pemeliharaan`, `pimpinan`, `pengurus_organisasi`, dan kolom `unit` di `core.users` | F-07, F-09, F-12, F-13, F-15, F-16; AC-04.1, 05.2, 10.2 | POR dan ADV perlu tahu peran baru (menu) |
| C2 | `NotificationRequested`: tambah `level` (Info/Penting) dan `idempotency_key`; Portal menyimpan dengan unique index | AC-03.1, 03.3, 03.5; NF-11 | Butuh persetujuan pemilik POR (listener dan tabel di Portal) |
| C3 | Service `scheduler` (`schedule:work`) di `docker-compose.yml` | Pengingat 1 jam (F-19), kedaluwarsa (AC-04.4), sinkron jadwal tiap jam (F-05) | ADV juga butuh (early warning) |
| C4 | Paket ekspor XLSX (mis. `openspout/openspout`) di `composer.json` | F-15, AC-10.3 | Tidak ada |
| C5 | Disk penyimpanan foto laporan kerusakan (≤5 MB) | F-13, AC-08.1 | Tidak ada |

## Langkah 1: konstruksi dan integrasi fitur (per iterasi)

Urutan mengikuti MoSCoW 7.1: Must dulu (F-01–F-07, F-09, F-16), lalu Should (F-08, F-12, F-13, F-15, F-19, F-20), lalu Could (F-14). Setiap iterasi selesai dengan tes hijau, lalu di-merge ke `develop`.

### I1. Skema data dan katalog ruang (F-01, F-02)

- Migrasi schema `facility` sesuai ERD 7.4:
  - perluasan `rooms`: `jenis`, `unit_pengelola`, `perlu_persetujuan`, `aktif`
  - tabel baru: `room_rules`, `room_facilities`, `class_schedules`, `bookings`, `booking_status_histories`, `maintenance_schedules`, `damage_reports`, `damage_report_histories`, `audit_logs`
- Seeder ruang mengikuti data prototipe (F2.3, F4.8, A2.5, E3.2, G1.4, F1.1, C1.2).
- `RoomAvailabilityService`: status *tersedia*, *terpakai*, atau *tidak tersedia* beserta alasannya (kuliah, booking, perawatan, nonaktif).
- Layar SCR-12 (cari ruang, langkah 1 dari 3) dan SCR-13 (detail ruang dan grid ketersediaan per jam, garis waktu `.dayline`).
- AC: 01.1–01.6.

### I2. Booking inti (F-03, F-04, F-05, F-06, F-08)

- `ConflictDetector` memeriksa tiga sumber bentrok (booking aktif, jadwal kuliah, perawatan) di dalam transaksi dengan `lockForUpdate` pada baris ruang.
- Pengaman terakhir di database: **exclusion constraint** `btree_gist` pada `room_id` dan rentang waktu untuk status **Disetujui** (NF-07, nol double booking). Semula Diajukan dan Disetujui sesuai ERD; diubah di I3 karena keputusan KD-01.
- `BookingRuleChecker`: jam operasional, durasi maksimum, batas pengajuan (H-2), dan prioritas kegiatan akademik (F-08).
- `BookingService`: ajukan, ubah, batal; status awal Disetujui atau Diajukan sesuai aturan; slot langsung dilepas saat batal.
- Command `facility:sync-class-schedules` (dijadwalkan tiap jam) menyalin data `AcademicSystem` ke `class_schedules` (F-05).
- Setiap perubahan status mengirim `NotificationRequested` **setelah commit** dan mencatat riwayat di `booking_status_histories`.
- Layar SCR-14 (formulir, langkah 2 dari 3, validasi inline dan banner penyebab bentrok), SCR-15 (hasil, langkah 3 dari 3), SCR-16 (booking saya: ubah, batal, alasan penolakan).
- AC: 02.1–02.6, 03.1, 03.3, 03.4, 14.1–14.4.

### I3. Persetujuan admin (F-07)

- Routing ke antrean admin unit pemilik ruang bila ruang ditandai "perlu persetujuan" atau pemesannya pengurus organisasi.
- Layar SCR-17: antrean terbatas unit sendiri, penanda prioritas akademik saat konflik, alasan wajib bila menolak, keputusan dicatat.
- Penjadwal mengubah booking Diajukan yang waktunya sudah lewat menjadi Kedaluwarsa, lalu memberi tahu pemesan.
- AC: 04.1–04.4, 14.3.

### I4. Kelola ruang dan aturan (F-09) serta hak akses (F-16)

- Layar SCR-18: CRUD ruang, aktif/nonaktif, aturan; dibatasi unit admin; menonaktifkan ruang yang punya booking mendatang meminta konfirmasi dan memberi tahu pemesan terdampak; perubahan aturan masuk `audit_logs`.
- Akses di luar peran menghasilkan 403 dan dicatat di log.
- AC: 05.1–05.4, 11.1–11.4.

### I5. Fitur Should (F-12, F-13, F-15, F-19, F-20)

| Fitur | Isi | AC |
|---|---|---|
| F-19 pengingat | Penjadwal mengirim event 1 jam sebelum booking disetujui dimulai (ruang, waktu, tautan) | 03.2 |
| F-12 verifikasi keamanan | Pilih ruang, lalu tampil booking aktif dengan data minimum; akses dicatat | 07.1–07.4 |
| F-13 laporan kerusakan | Pengguna melapor (foto opsional ≤5 MB); petugas mengubah status Baru → Diproses → Selesai; event ke pelapor | 08.1–08.4 |
| F-20 tautan dari Portal | Kontrak `App\Core\Contracts\FacilityLinks`: `/facility/booking/baru?ruang=F2.3` dan `/facility/kerusakan?ruang=F2.3`, dengan `asal=helpdesk` untuk banner; panduan di `kontrak-portal.md` | 02.7 |
| F-15 laporan utilisasi | Agregat per ruang, unit, dan periode; unduh CSV/XLSX (penulis XLSX sendiri, KD-10); pimpinan hanya melihat agregat | 10.1–10.4 |

### I6. Could: jadwal perawatan (F-14)

- Perawatan sekali atau berulang; cek bentrok dengan booking; ruang ditandai tidak tersedia selama perawatan; pemesan terdampak diberi tahu.
- AC: 09.1–09.4.

### Integrasi end-to-end yang wajib diverifikasi

1. Cari ruang → booking → Portal menampilkan notifikasi "Booking diajukan".
2. Admin menyetujui atau menolak → notifikasi Penting di Portal, dengan alasan bila ditolak.
3. Jadwal kuliah tersinkron → ruang terblokir di jam kelas.
4. Event yang dikirim ulang tidak menghasilkan notifikasi ganda (idempotensi).
5. Tautan dari helpdesk Portal membuka formulir FAC yang sudah terisi, tanpa membuat tiket.

## Langkah 2: Software testing

| Level | Isi untuk FAC | Alat |
|---|---|---|
| Unit | `ConflictDetector`, `BookingRuleChecker`, `RoomAvailabilityService`, perhitungan utilisasi; cakupan logika bisnis ≥70% (NF-12) | PHPUnit + coverage |
| Integration | Event ke Portal (tersimpan, idempoten), `AcademicSystem` → `class_schedules`, exclusion constraint | PHPUnit + PostgreSQL |
| System | Alur Livewire per layar SCR-12 sampai SCR-18 sesuai AC (Given/When/Then menjadi satu test case) | PHPUnit + Livewire test |
| Konkurensi | Dua pengajuan bersamaan untuk ruang dan waktu yang sama, hanya satu yang lolos (AC-02.4, NF-07) | skrip paralel / dua koneksi DB |
| Kinerja | Halaman ketersediaan dan pengajuan P95 ≤2 s pada 300 pengguna (NF-02, NF-03) | k6 |
| Aksesibilitas | 360–1920 px tanpa gulir horizontal, WCAG 2.1 AA (NF-05, AC-01.6) | Lighthouse / axe |
| UAT | 10 peserta, target 9/10 berhasil booking tanpa panduan ≤3 menit, SUS ≥70 (NF-10) | skenario persona Tahap 4 F.6 |

**Keluaran:**

- `docs/fac/test-plan.md`
- `docs/fac/test-cases.md`: matriks AC → test case → nama tes otomatis → hasil
- `docs/fac/testing-report.md`

## Langkah 3: Defect management dan refinement

- Gunakan `docs/fac/defect-log.md` dengan kolom ID, temuan, AC/FR terkait, severity (Critical/Major/Minor/Trivial), priority (P1–P3), status (Baru → Diperbaiki → Diverifikasi), dan commit perbaikan.
- Setiap bug diperbaiki di branch kecil dari `FAC`, disertai tes regresi, lalu diuji ulang.
- Lakukan refactoring setelah tes hijau: Livewire tipis, logika di Service, dan Pint lolos.

## Langkah 4: Software quality evaluation (ISO/IEC 25010)

Isi `docs/fac/quality-evaluation.md`: satu baris per NFR berisi ukuran, cara ukur, hasil, dan lulus/tidak.

| NFR | Ukuran | Catatan |
|---|---|---|
| NF-02/03 kinerja dan kapasitas | P95 ≤2 s, 300 pengguna | k6 di lingkungan deployment |
| NF-07 integritas | nol double booking | tes konkurensi |
| NF-08 akuntabilitas | aksi penting tercatat di `facility.audit_logs` | inspeksi log |
| NF-05 kegunaan dan kompatibilitas | Lighthouse/axe, 360 px | |
| NF-09 kegunaan | SUS ≥70, 9/10 ≤3 menit | UAT |
| NF-10 interoperabilitas | sinkron ≤1 jam, event idempoten | tes integrasi |
| NF-12 keterpeliharaan | coverage ≥70%, `ModuleBoundaryTest` hijau | |
| NF-01 keamanan data | TLS 1.2+, enkripsi data pribadi | Perlu keputusan: TLS hanya di deployment; enkripsi kolom bisa memakai cast `encrypted` Laravel |
| NF-04 ketersediaan | 99,5% jam kampus | Hanya bisa diklaim bila ada deployment yang dipantau; laporkan sebagai keterbatasan bila tidak |

## Langkah 5: Deployment dan dokumentasi

- Deployment memakai Docker Compose yang sama ke VPS atau cloud (tujuan perlu diputuskan tim); `.env` produksi dengan `APP_DEBUG=false`.
- User manual bagian FAC (`docs/fac/user-manual.md`): alur per peran (mahasiswa/dosen, admin, keamanan, pemeliharaan, pimpinan) dengan tangkapan layar.
- Dokumentasi teknis: perbarui `docs/ARCHITECTURE.md` (tabel facility, kontrak event baru, penjadwal) dan README.
- Siapkan skrip demo final yang memakai alur end-to-end 1–5 di atas.

## Peta ke deliverables Phase 2

| # | Deliverable | Kontribusi FAC |
|---|---|---|
| 1 | Integrated working software | I1–I5 di-merge ke `develop`, terintegrasi dengan Portal |
| 2 | Updated source code | Branch `FAC` → PR ke `develop` → `main` |
| 3 | Test plan | `docs/fac/test-plan.md` |
| 4 | Test cases | `docs/fac/test-cases.md` (51 AC) |
| 5 | Testing report | `docs/fac/testing-report.md` |
| 6 | Defect log | `docs/fac/defect-log.md` |
| 7 | Software quality evaluation | `docs/fac/quality-evaluation.md` |
| 8 | Deployment | URL/akses demo |
| 9 | User manual | `docs/fac/user-manual.md` |
| 10 | Technical documentation | `docs/ARCHITECTURE.md` + bagian FAC |

## Keputusan yang perlu diambil

1. **Peran dan unit (C1).** Apakah peran baru ditambah sekarang, atau dosen/admin_fasilitas dipakai sementara untuk keamanan, pemeliharaan, dan pimpinan? Ini PR `core:` yang perlu disetujui anggota lain.
2. **Kontrak event (C2).** Penambahan `level` dan `idempotency_key` perlu disepakati dengan pemilik POR.
3. **Cakupan.** Apakah I6 (perawatan, Could) dikerjakan atau dicatat sebagai sisa backlog?
4. **Deployment.** VPS, cloud, atau hanya demo lokal dengan Docker? Ini menentukan apakah NF-01 (TLS) dan NF-04 (uptime) bisa diukur.
