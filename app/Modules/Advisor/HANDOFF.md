# Serah terima modul Advisor (ADV) – FilkomHub Phase 2

Dokumen ini merangkum konteks pengerjaan modul **Smart Student Advisor (ADV)** agar sesi
Claude/pengembang berikutnya dapat melanjutkan tanpa mengulang diskusi. Baca seluruhnya
sebelum mengubah kode. Terakhir diperbarui: 29 November 2026 (Langkah 2 Phase 2: status akhir di bagian 0, F-07 eskalasi, DEF-025 s.d. 027; Sprint C bagian 3 T1–T10: rekomendasi jalur dan MK, tata letak dasbor; prediksi risiko di dasbor dan Dosen PA, adapter AI, spesifikasi fitur, generator, training + evaluasi, serving ai-service, compose; Sprint C bagian 2: early warning;
sebelumnya Sprint C bagian 1: portofolio, enkripsi, akses Dosen PA, UI prototipe, dokumen uji).

## 0. Status akhir Phase 2 (Langkah 2, 29 November 2026)

Ringkasan untuk ketua dev dan dokumentasi teknis platform. Rincian di `docs/testing-report.md`.

**Kebutuhan fungsional: 13 dari 13 FR selesai.**

| FR | Status |
|---|---|
| F-01, 02, 03, 04, 05, 06, 08, 09, 10, 12, 13 | Selesai dan teruji |
| **F-07 eskalasi** | **Selesai (Langkah 2).** Halaman `/advisor/eskalasi` (menu Akademik → Eskalasi): tujuan Dosen PA atau helpdesk, ringkasan kasus, pratinjau data, persetujuan eksplisit; tabel `advisor.escalations`; Dosen PA melihat dan menjawab kasus di profil bimbingan (penanda di daftar bimbingan); helpdesk lewat event `EscalationTicketRequested` (kategori, ID kasus, waktu persetujuan) → tiket POR. Tombol "Kirim eskalasi uji" dihapus. Banner early warning bertautan ke eskalasi (ADV-AC-11.4) |
| **F-11 ringkasan studi PDF** (Could) | **Selesai (30 Nov).** `/advisor/ringkasan-studi/{mahasiswa}` (tombol di dasbor dan profil bimbingan): identitas, IPK, riwayat MK per semester, portofolio terverifikasi; setiap halaman "DOKUMEN TIDAK RESMI" + tautan transkrip resmi di helpdesk Portal; pemilik atau Dosen PA, lainnya 403 + audit; unduhan diaudit. PDF dibuat penulis teks di modul (`Support/SimplePdf`), tanpa dependensi Composer baru |

**Defect:** 27 tercatat: 16 Verified, 9 Fixed (DEF-ADV-016 s.d. 024; sudah lulus tes otomatis,
belum diverifikasi ulang secara terpisah), 2 Deferred, 0 Open.
- **Deferred**: DEF-ADV-007 (berkas dari CLI root, workaround `-u www-data`) dan DEF-ADV-009 (image tanpa GD).
  Keduanya defect lingkungan Docker; perbaikan permanen di `docker/`, diserahkan ke ketua dev.
- **Ditutup di Langkah 2**:
  - DEF-ADV-025: skill gap di profil Dosen PA, komponen lazy `SupervisionSkillGap`;
  - DEF-ADV-026: pesan validasi berbahasa Indonesia, `Support/ValidationMessages`;
  - DEF-ADV-027: penolakan akses berkas dicatat di audit.

**Catatan integrasi untuk POR (ADV-AC-10.2 sebagian):** listener Portal `CreateEscalationTicket` memasukkan
tiket eskalasi ke kategori "Lainnya" dan mengabaikan field `category` serta `case_id`. Portal juga tidak
mengirim nomor tiket kembali ke ADV. Akibatnya nomor tiket hanya tampil di Portal; ADV menampilkan
ID kasus `ESK-…`, yang ikut tertulis di deskripsi tiket. Usulan: Portal memakai `category` untuk routing
dan menyimpan `case_id`, plus event balikan `EscalationTicketCreated(case_id, ticket_number)` di Core.
Perubahan ini milik POR dan ketua dev, bukan ADV.

**Tes:** PHPUnit seluruh proyek 572 passed (Advisor 298), pytest `ai-service` 92 passed 2 skipped,
Pint bersih. axe-core WCAG 2.1 A/AA: 0 pelanggaran pada 10 halaman ADV × 1280/360 px.
Cakupan kode (PCOV): logika bisnis 96,7%, seluruh PHP modul 96,5%.

**Uji beban k6** (`tests/Modules/Advisor/Kinerja/advisor.js`, laptop, salinan aplikasi tanpa bind mount):
- Dengan 40 worker php-fpm, 500 VU: P95 dasbor 0,90 dtk, rencana studi 0,89 dtk, rekomendasi AI 1,75 dtk, 0 gagal.
- Dengan bawaan image (`pm.max_children=5`): P95 3,4 dtk, sehingga target terlewati.
- **Untuk deployment: naikkan `pm.max_children`** (berkas bersama `docker/`, ketua dev).

**Menjalankan `ai-service`:**
- Model sudah di repo (`ai-service/models/*-v2.joblib` + `.meta.json`), jadi tidak perlu dilatih ulang.
- `docker compose up -d --build` membangun image `filkomhub-ai:dev` (589 MB). Service `app`, `queue`, dan
  `scheduler` menunggu `ai-service` sehat.
- Pemakaian memori terukur 113 MiB saat idle setelah melayani permintaan (`docker stats`, laptop dev).
- Cek kesehatan: `docker compose exec app curl -s http://ai-service:8000/health`.
- Bila AI mati, semua fitur tetap berjalan dengan fallback aturan (`ADVISOR_AI_ENABLED=false` untuk
  mematikan).

**Dokumen Phase 2 ADV** (`app/Modules/Advisor/docs/`):
- `test-plan.md`, `test-cases.md` (210 TC), `testing-report.md`, `defect-log.md`;
- `user-manual.md` (+ `gambar/`);
- `evaluasi-model-a.md`, `evaluasi-model-b.md`.

Bukti uji ADV (kinerja k6, cakupan kode, aksesibilitas) ada di `docs/adv/bukti-uji/`.

## 1. Konteks proyek

- Mata kuliah Rekayasa Perangkat Lunak (S2), **Project Phase 2: System Integration & Testing**.
- Produk: FilkomHub, aplikasi web Smart Campus FILKOM UB dengan tiga subsistem:
  POR (Portal/helpdesk, Jildan), FAC (Facility, Furqon), **ADV (Advisor, Rahmattun / pemilik modul ini)**.
- Dokumen acuan Phase 1: SRS (ADV-F-01..13, ADV-NF-01..10), 45 acceptance criteria ADV
  (ADV-AC-xx.x), arsitektur modular monolith Laravel + Livewire + Tailwind + PostgreSQL
  (schema per modul) + Redis, UML/ERD, prototipe UI (`docs/prototype-revisi3`).
- Bahasa: antarmuka, komentar, pesan commit, dan diskusi dalam **bahasa Indonesia**.

## 2. Aturan kerja (wajib)

- Ikuti `CONTRIBUTING.md`. Wilayah ADV: `app/Modules/Advisor/**` dan `tests/Modules/Advisor/**`.
- **Semua pekerjaan ADV dilakukan di branch personal `feature/adv` di fork
  `Rahmat14032003/filkomhub`** (remote `fork` di laptop; `origin` = repo utama `Flax9/FilkomHub`).
  Push dengan `git push fork feature/adv`; PR ke `Flax9/FilkomHub:main` dibuka oleh pemilik ADV
  (bukan oleh Claude). Sinkronkan dulu dengan `git pull upstream main`.
- Jangan mengubah folder modul lain. Perubahan area bersama (`app/Core/**`, `config/`,
  `database/`, `docker*`, layout) dibuat sebagai commit terpisah berawalan `chore(core):`.
- Format commit: `feat(adv): ...`, `fix(adv): ...`, `test(adv): ...`.
- Sebelum commit: `vendor/bin/pint` dan `php artisan test` harus hijau.
- Jangan mengklaim fitur selesai tanpa tes atau verifikasi; bedakan "ditulis" vs "diuji".

## 3. Yang sudah selesai

### Commit core (di `feature/adv`, perlu disetujui tim saat sinkronisasi)
- `NotificationRequested`: field opsional `level` dan `idempotency_key`. Setelah merge `upstream/main`
  nilainya `'Info'`/`'Penting'` (dibaca Portal); selalu pakai konstanta `LEVEL_INFO`/`LEVEL_PENTING`.
- `EscalationTicketRequested`: field opsional `category`, `case_id`, `consented_at`.
- Interface baru `App\Core\Contracts\AcademicRecords` (+ DTO `AcademicProfile`, `CourseRecord`,
  exception `AcademicSystemUnavailable`), terpisah dari `AcademicSystem` milik FAC.
- Peran baru `staf_ult`, `staf_akademik` + akun demo (Dewi Anggraini, Hendra Wijaya).
- Route beranda Portal kini memakai `Role::ALL` (versi upstream), sehingga peran baru ADV ikut
  tanpa perubahan di folder Portal (merge `upstream/main`, 29-11-2026).
- `AdvisorSeeder` didaftarkan di `DatabaseSeeder`.
- Akun demo mahasiswa berisiko **Andi Saputra (205150200111002)** di `database/seeders/UserSeeder.php`
  untuk demo early warning (commit `chore(core): akun demo mahasiswa berisiko untuk early warning`).

### Sprint A (ADV-F-01, 02, 03, 09, 13 sebagian)
- Tabel schema `advisor`: curricula, courses (rumpun + prasyarat), academic_profiles,
  course_histories, regulation_params (berversi tanggal), portfolio_documents,
  advisor_assignments, audit_logs. **Revisi ERD Phase 1**: `courses` dan `course_histories`
  ditambahkan karena ADV-F-02/F-12 butuh riwayat nilai per semester.
- `AkademikRecordsDummyAdapter` membaca `Database/data/akademik_dummy.php` dan katalog
  `Database/data/kurikulum_tif_2020.php` (DATA SINTETIS). Simulasi sistem akademik mati:
  `ADVISOR_AKADEMIK_AVAILABLE=false`.
- `AcademicSyncService` + `php artisan advisor:sync-akademik` (terjadwal harian 02.00).
- Domain murni: `GradeScale`, `AcademicCalculator`, `Cluster`.
- Dasbor kemajuan studi (`/advisor`): sisa SKS, SKM terverifikasi, MK wajib belum lulus,
  IP per semester (batang CSS + angka, tanpa library grafik), banner data terakhir.

### Sprint B (ADV-F-04, 13, NF-04, UC-06)
- Rencana studi (`/advisor/rencana-studi`): `StudyPlanValidator` (batas SKS menurut IP
  semester terakhir, prasyarat, sudah lulus ≥ C, di luar kurikulum), autosave setiap perubahan,
  cadangan draf di localStorage + pemulihan saat online, ajukan ke Dosen PA hanya bila lolos.
- Dosen PA (`/advisor/bimbingan`): hanya mahasiswa bimbingan, setujui / minta revisi
  (catatan wajib), notifikasi ke mahasiswa, audit akses dan akses ditolak (403).
- Parameter regulasi (`/advisor/regulasi`, Staf Akademik): versi bertanggal
  (Berlaku/Terjadwal/Lampau), audit nilai lama & baru.
- Tes: 80 passed (termasuk 48 tes ADV). Diverifikasi visual pada 1280 px dan 360 px.

### Sprint C bagian 1 (ADV-F-08 portofolio, ADV-F-09 audit)
- Migrasi `2026_11_28_300300_extend_portfolio_documents`: `original_name`, `mime_type`,
  `file_size`, `proposed_points` (poin usulan mahasiswa; `skm_points` = poin final dari Staf ULT).
- `PortfolioService`: unggah ke disk privat `local`
  (`advisor/portofolio/{profile_id}/{uuid}.{pdf|jpg|png}.enc`), setujui (Staf ULT boleh mengoreksi
  poin) / tolak (alasan wajib). Keputusan memakai `lockForUpdate` dan hanya dari status Menunggu,
  sehingga dua staf tidak memutus dokumen yang sama. Notifikasi: terverifikasi = info,
  ditolak = **penting**, `idempotency_key` `advisor:portofolio-diputuskan:{id}`.
  Audit: `portofolio.diunggah|diverifikasi|ditolak|berkas_dibuka`.
- Validasi berkas dua lapis (ADV-AC-06.2): aturan form (`mimes:pdf,jpg,jpeg,png`, `max:5120`) dan
  di service tipe dibaca dari isi berkas (`finfo` atas byte berkas, bukan ekstensi/MIME klien);
  ekstensi simpan mengikuti isi. Satu pesan untuk kedua batas:
  `PortfolioDocument::FILE_RULE_MESSAGE` ("Berkas harus PDF, JPG, atau PNG dan maksimal 5 MB.").
- **Enkripsi saat disimpan (PLT-NF-05)**: isi berkas dienkripsi `Crypt::encryptString`
  (AES-256-CBC + MAC, kunci `APP_KEY`), didekripsi `PortfolioService::readFile()` saat unduh.
  Berkas tanpa akhiran `.enc` (bila ada, dari sebelum enkripsi) dikirim apa adanya.
- `/advisor/portofolio/{id}/berkas` (`PortfolioFileController`): hanya pemilik, **Dosen PA
  pembimbingnya** (dicek lewat `advisor_assignments`), atau Staf ULT; selain itu 403. Akses
  selain pemilik dicatat audit. Header: `Content-Type` dari isi, `nosniff`, `no-store`, dan
  `Content-Disposition` inline dengan nama aman (tanpa kontrol/CRLF/kutip/pemisah path,
  cadangan ASCII + `filename*` UTF-8, ekstensi mengikuti isi).
- UI sesuai prototipe: kartu **Portofolio** di kolom kanan dasbor (5 dokumen terbaru, poin,
  badge "Menunggu verifikasi"/"Terverifikasi"/"Ditolak", tombol "Unggah dokumen") dan modal
  **"Unggah dokumen portofolio"**. Halaman `/advisor/portofolio` (daftar lengkap + alasan tolak)
  memakai modal yang sama. Detail mahasiswa bimbingan (Dosen PA) menampilkan daftar portofolio
  dengan tautan Unduh.
- Halaman `/advisor/verifikasi-portofolio` (staf_ult): saring Menunggu/Terverifikasi/Ditolak,
  Menunggu tertua lebih dulu, panel tinjau inline.
- Menu: "Portofolio" (mahasiswa), "Verifikasi portofolio" (Staf ULT).
- Tes: 108 passed (28 tes di `PortfolioTest`). Daftar kasus uji: `docs/test-cases.md`;
  defect: `docs/defect-log.md`.
- Uji di aplikasi berjalan (Docker, APP_KEY dan disk asli): berkas di disk tidak memuat `%PDF`;
  unduh 200 dan isi utuh untuk Rani/Budi/Dewi, 403 untuk Hendra/Sari; audit tercatat.
- Uji browser otomatis C-1 (Playwright, Chromium, oleh Claude, 29-11-2026): 10 Pass, 1 Fail.
  Lulus: DEF-ADV-010 (Verified), fokus/Tab/Esc modal, unggah PDF, alur Staf ULT (SKM 70 +
  notifikasi penolakan), unduh Dosen PA (403 untuk Staf Akademik). Gagal: tombol modal tertutup
  bottom navigation di 360 px (DEF-ADV-011, High) → diperbaiki dengan `@teleport('body')`.
  Retest setelah perbaikan (Claude, Playwright, 29-11-2026): **13/13 Pass**, DEF-ADV-011
  **Verified** (tombol Unggah bisa diketuk di 360 px, unggah sungguhan berhasil, fokus/Tab/Esc
  tetap benar). **Belum**: pembaca layar (TC-ADV-UAT-03) dan UAT pengguna nyata (F.6).
- Tes: 111 passed (Advisor 81), termasuk regresi DEF-ADV-001/002 di `RegulationPageTest` dan
  DEF-ADV-011 (markup teleport) di `PortfolioTest`.
- Catatan tes: container tidak punya ekstensi GD, jadi `UploadedFile::fake()->image()` gagal;
  pakai `createWithContent()` dengan byte gambar asli. Dalam mode tes Livewire memakai MIME dari
  nama berkas palsu, jadi tes penolakan isi palsu mengandalkan pemeriksaan `finfo` di service.
  Berkas uji PDF harus berisi header `%PDF` (lihat `PortfolioTest::pdfBytes()`).

#### Keputusan desain: komponen `PortfolioUploadForm`
- Form unggah **dipindahkan** dari `PortfolioPage` ke `Livewire/PortfolioUploadForm`
  (tombol "Unggah dokumen" + modal), bukan disalin. Dipakai di dasbor dan halaman portofolio,
  sesuai prototipe (`ADV.upload` di `docs/prototype-revisi3/assets/screens/adv.js`).
  `PortfolioPage` kini hanya daftar. Setelah berhasil, komponen mengirim event
  `portfolio-uploaded`; `Dashboard` dan `PortfolioPage` memuat ulang lewat `#[On]`.
- Aksesibilitas modal: `role="dialog"`, `aria-modal`, `aria-labelledby`; `x-trap.inert.noscroll`
  (plugin focus Alpine bawaan Livewire 3) menahan fokus dan membuat konten lain inert; fokus
  pindah ke field pertama saat dibuka; Esc / Batal / klik latar menutup dan mereset form;
  fokus kembali ke tombol "Unggah dokumen".
- Penyimpangan sengaja dari prototipe: modal memuat kategori, tingkat, usulan poin, dan rumpun
  (dibutuhkan ADV-F-08 dan rekomendasi), sedangkan prototipe hanya nama + berkas.
- Tombol tutup memakai karakter × karena ikon `x` belum ada di `components/icon.blade.php`
  (area bersama); menambah ikon perlu commit `chore(core):`.
- **Overlay di-teleport ke `<body>` (DEF-ADV-011)**: layout bersama membungkus konten dalam
  `div.relative.z-[1]` (stacking context), sehingga `z-[70]` modal kalah dari `nav.bottom-nav`
  (`z-40`) di mobile. Modal baru di modul mana pun yang memakai `fixed` + z-index harus memakai
  `@teleport('body')`. Di dalam teleport, `$refs` tidak dipakai (fokus awal lewat
  `getElementById('pf-title')`); `x-data`, Esc, dan tombol pemicu tetap di luar teleport.
  Layout bersama sengaja tidak diubah.

#### Risiko operasional
- **APP_KEY**: berkas portofolio dienkripsi dengan `APP_KEY`. Bila kunci diganti atau hilang,
  berkas lama **tidak bisa didekripsi** (unduh menjadi 404 dan error dicatat di log). Jangan
  rotasi `APP_KEY` tanpa migrasi re-enkripsi; Laravel 11+ mendukung `APP_PREVIOUS_KEYS` untuk
  masa transisi. Cadangkan `APP_KEY` bersama cadangan `storage/app/private`.
- **Izin folder (DEF-ADV-007)**: disk `local` membuat folder `0700`. Folder yang pertama kali
  dibuat oleh proses CLI sebagai root (artisan/tinker di container) tidak bisa dibaca php-fpm
  (`www-data`), sehingga unduh 404. Jalankan proses yang menulis berkas sebagai `www-data`
  (`docker compose exec -u www-data app ...`). Restart container `app` memulihkan folder lama
  karena `entrypoint.sh` menjalankan `chown -R www-data storage`.
  **Usulan perbaikan permanen** (area bersama, `chore(core):`, belum diterapkan; rincian dan
  langkah uji di `docs/defect-log.md`, bagian "Usulan perbaikan DEF-ADV-007"):
  1. `docker-compose.yml`: service `queue` diberi `user: "www-data"` (worker saat ini root,
     sehingga job yang menulis berkas akan terkena masalah yang sama).
  2. `docker/php/Dockerfile`: pasang `su-exec` dan pembungkus `/usr/local/bin/artisan-www`
     (`exec su-exec www-data php artisan "$@"`), dipakai: `docker compose exec app artisan-www tinker`.
  3. `docker/php/entrypoint.sh`: tetap; container `app` tetap mulai sebagai root untuk
     `composer`/`npm`/`chown`.
- Ukuran berkas terenkripsi sekitar 1,37× aslinya (base64); berkas 5 MB menjadi sekitar 7 MB
  dan didekripsi di memori saat unduh.

### Sprint C bagian 2 (ADV-F-12 early warning, ADV-AC-11.1 s.d. 11.4)
- Migrasi `2026_11_29_300400_create_early_warnings_table`: `advisor.early_warnings`
  (`profile_id`, `student_id` tanpa FK, `type`, `semester`, `status` Aktif/Selesai, `details` jsonb
  berisi data dasar + id versi ambang + waktu sinkron, `detected_at`, `resolved_at`), unik
  `(profile_id, type, semester)`.
- `Services/Domain/EarlyWarningRules` (murni) + `Services/EarlyWarningService`, dipanggil dari
  `AcademicSyncService::syncStudent` **hanya bila sinkron berhasil**. Jadi berlaku untuk penjadwal
  harian dan `advisor:sync-akademik`; bila sistem akademik tidak tersedia, peringatan tidak dibuat
  dan tidak diselesaikan.
- Ambang dari `RegulationService::active('ambang_early_warning')` (ikut tanggal berlaku) dan
  `target_sks_per_semester`; tidak ada angka hard-code. Perubahan ambang berlaku pada sinkron
  berikutnya (tidak ada evaluasi ulang langsung).
- Rumus:
  - `ip_rendah`: IP semester terakhir yang nilainya sudah keluar < `ip_semester_min`.
  - `sks_tertinggal`: target = min(`min_credits`, `target_sks_per_semester` × (semester berjalan − 1));
    tertinggal = max(0, target − SKS lulus) ≥ `sks_tertinggal`. Dipilih karena 144 SKS / 8 semester
    sudah tersimpan sebagai parameter dan MK pilihan ikut terhitung (jumlah SKS MK wajib saja hanya
    104 sehingga keterlambatan tidak terlihat).
  - `masa_studi`: sisa = `max_semesters` − semester berjalan ≤ `sisa_semester` **dan** SKS lulus <
    `min_credits` (lihat keputusan desain di bawah).
- Notifikasi `NotificationRequested` level **penting** ke mahasiswa **dan** Dosen PA, hanya saat
  baris peringatan baru dibuat. Kunci: `advisor:early-warning:{student_id}:{jenis}:smt{semester}:{penerima_id}`
  (penerima masuk kunci agar Portal tidak membuang salah satu bila nanti mendeduplikasi per kunci).
  Aktif kembali di semester yang sama tidak mengirim ulang; semester berikutnya dengan kondisi sama
  membuat peringatan baru (yang lama Selesai, alasan `semester_baru`).
- Audit: `early_warning.dibuat`, `early_warning.selesai`, dan **satu** `early_warning.ringkasan` per
  `syncAll()` (jumlah diperiksa/dibuat/selesai, hasil sinkron, id + nilai versi ambang). Tidak ada
  audit per mahasiswa per pemeriksaan (±5.000 baris/hari pada sinkron harian).
- UI: banner `partials/early-warning.blade.php` (penyebab, data dasar, waktu sinkron) di dasbor
  mahasiswa dan detail bimbingan; tag "Early warning" + jenis di daftar bimbingan Dosen PA.
- `AdvisorSeeder`: urutan menjadi penugasan Dosen PA → sinkron → portofolio (agar Dosen PA ikut
  dinotifikasi); portofolio contoh hanya untuk Rani.
- Data demo: Andi Saputra (`Database/data/akademik_dummy.php`, smt 13, 140 SKS, IP smt 12 = 1,00)
  memicu `ip_rendah` + `masa_studi`; Rani memicu `sks_tertinggal` (tertinggal 19). Dosen PA keduanya Budi.
- Tes: 136 passed (Advisor 106; `EarlyWarningRulesTest` 8, `EarlyWarningTest` 17). Uji di aplikasi
  berjalan: banner Rani/Andi, tag di daftar Budi, 6 notifikasi penting; sinkron ulang tidak
  menambah notifikasi.
- Uji browser otomatis C-2 (Playwright, Chromium, oleh Claude, 29-11-2026): **9/9 Pass**, termasuk
  ujung ke ujung AC-11.3 (ambang diubah lewat halaman regulasi → peringatan Rani Selesai) dan
  360 px. Sesudahnya kalimat data dasar diseragamkan ("IP semester ke-12: 1,00 (ambang < 2,00).")
  dan banner memakai `role="region"` + `aria-labelledby` (bukan `alert`, karena tampil saat halaman
  dimuat). **Belum**: pembaca layar (TC-ADV-EW-26) dan uji browser ulang untuk format kalimat baru.

#### Keputusan desain: syarat `masa_studi` (klarifikasi requirement)
- Teks ADV-AC-11.1 menyebut "sisa masa studi ≤ ambang" saja. Pemilik ADV memutuskan (29-11-2026)
  menambah syarat **SKS lulus < `min_credits`**: mahasiswa semester akhir yang sudah memenuhi SKS
  (tinggal wisuda/administrasi) tidak semestinya menerima peringatan berlevel penting.
- Rumus: `max_semesters − current_semester ≤ sisa_semester` **dan** `credits_passed < min_credits`.
- Dicatat sebagai klarifikasi requirement di `docs/test-cases.md` (TC-ADV-EW-07, TC-ADV-EW-11);
  perlu disebut di laporan Phase 2 sebagai interpretasi requirement.

#### Keterbatasan sementara: tautan ke Dosen PA (ADV-AC-11.4)
- Banner mahasiswa memakai tombol `mailto:` ke email Dosen PA (subjek "Early warning akademik -
  NIM …", isi berisi daftar penyebab) + tautan "Susun rencana studi". Tanpa Dosen PA tampil
  "Dosen PA belum ditetapkan, hubungi bagian akademik."
- Ini **solusi sementara**: tidak tercatat di sistem dan bergantung pada klien email pengguna.
  **Sprint D menggantinya** dengan eskalasi ke Dosen PA / tiket POR dengan persetujuan eksplisit
  (ADV-F-07), sekaligus mengganti tombol "Kirim eskalasi uji".
- Ikon `siren` dari prototipe belum ada di `components/icon.blade.php` (area bersama); dipakai `circle-alert`.

### Sprint C bagian 3 (berjalan): lapisan AI, Model B jalur karier + Model A risiko studi
Rencana disetujui pemilik ADV pada 29-11-2026: 11 tahap (T1–T11), review per tahap.
**Selesai: T1–T2** (spesifikasi fitur, extractor PHP, generator; direview Claude sesi chat
secara independen: pytest/PHPUnit lulus, sha256 CSV identik), **T3–T4** (training + evaluasi;
direview: artefak dilatih ulang independen identik byte demi byte), **T5–T6** (serving FastAPI,
`chore(core)` compose/.env/CONTRIBUTING; direview: respons identik) dan **pemantapan model**
(DEF-ADV-012, uji perilaku, kalibrasi, penjaga distribusi, uji kewajaran; direview) dan
**aturan konsistensi label Model A** (DEF-ADV-012 **Verified** oleh Claude 29-11-2026; Model A dan B
dinyatakan siap diintegrasikan), **T7** (adapter AI + feature flag + fallback; direview, DEF-ADV-013
timeout 4 dtk Verified), **T8** (prediksi risiko di dasbor dan Dosen PA; disetujui) dan **T9–T10** (mesin + halaman rekomendasi; disetujui, perbaikan DEF-016..024 menunggu review).
Belum: dokumen (T11).

- `ai-service/` = **wilayah ADV** (keputusan pemilik ADV); baris kepemilikannya ditambahkan ke
  CONTRIBUTING.md di commit `chore(core)` T6. Lihat `ai-service/README.md` untuk cara menjalankan.
- **Spesifikasi fitur bersama** `ai-service/feature_spec.json`: `shared` (skala nilai, pembulatan
  half-up, katalog TIF-2020, batas SKS per IP, target 18 SKS/semester, poin prestasi) +
  `models.jalur` (14 fitur, 5 kelas) + `models.risiko` (12 fitur sejak DEF-ADV-012, 3 kelas). Hash sha256 per model
  dari JSON kanonik, dihitung identik oleh Python (`app/spec.py`) dan PHP (`Services/Ai/FeatureSpec`).
- **Extractor PHP** `Services/Ai/{CareerFeatureExtractor, RiskFeatureExtractor, RawStudent}` memakai
  ulang `AcademicCalculator`/`GradeScale` agar paritas diuji terhadap logika aplikasi sebenarnya.
  Acuan paritas: `ai-service/tests/fixtures/feature_parity.json` (diuji `pytest` dan
  `FeatureParityTest`), termasuk pengulangan MK, dokumen Menunggu/Ditolak, kode di luar katalog,
  dan IP 3,125 (PHP `round()` = 3,13; `round()` Python = 3,12, jadi Python memakai Decimal half-up).
- **Model B (14 fitur)**: `nilai_rumpun_{5 rumpun}` (rata-rata berbobot SKS nilai terbaik, tidak
  dibulatkan), `n_sertifikat_{5 rumpun}` (sertifikat tanpa rumpun **tidak dihitung**:
  keterbatasan), `skor_prestasi`, `n_workshop_seminar`, `skm_total`, `ipk_kumulatif`; hanya
  dokumen Terverifikasi.
- **Model A (11 fitur pola, bukan pemicu early warning, + `semester_selesai` sejak DEF-ADV-012)**: `ip_rata_3_terakhir`, `tren_ip`,
  `variasi_ip`, `penurunan_ip_terbesar`, `n_mk_tidak_lulus`, `rasio_mk_tidak_lulus`, `n_mk_diulang`,
  `rasio_sks_lulus_target`, `n_mk_wajib_tertunda`, `rasio_skm`, `ipk_kumulatif`. Tidak memakai IP
  semester terakhir, defisit SKS absolut, atau sisa masa studi. Fallback/baseline aturan (T4/T7):
  Tinggi bila IPK < 2,50 atau rasio SKS < 0,75 atau ≥ 4 MK wajib tertunda; Sedang bila IPK < 3,00
  atau ≥ 2 MK diulang atau tren IP < −0,15; selain itu Rendah.
- **Keputusan data sintetis** (dicatat juga di laporan evaluasi T3–T4):
  - Generator membangkitkan data **mentah** (transkrip + portofolio), lalu fitur dihitung
    `app/features.py` yang sama dengan serving; nilai MK dibulatkan ke huruf karena aplikasi hanya
    melihat huruf.
  - Model B: jalur laten → kemampuan per rumpun a_k = μ[t,k] + **g** + ε_k (σ 0,45) → nilai per MK
    (τ 0,35) → MK pilihan softmax(1,5·a_k) → portofolio Poisson; noise label η 0,08; N 2.000,
    seed 20261129.
  - **Keputusan sebelum training (pemilik ADV, 29-11-2026): kemampuan akademik umum g ~ N(0, 0,40²)**
    per mahasiswa, ditambahkan ke kelima rumpun dan rumpun "umum" (`g_sd` di `config/generator_b.yaml`).
    Alasan realisme, bukan skor (belum ada model dilatih): tanpa g, SD IPK sintetis hanya 0,21,
    sehingga Andi (IPK 2,22) berada di persentil 0,1 % (z = −3,5) dan Rani (3,41) di persentil
    99,0 % distribusi latih; di Model A keduanya wajar (persentil 11,7 % dan 70,1 %). Setelah g:
    SD IPK 0,418; Andi persentil 4,6 % (z −1,72), Rani 86,0 % (z +1,12). Informasi jalur tetap ada
    pada selisih antarrumpun. Tes generator menjaga SD IPK di 0,35–0,60.
  - Model A: risiko laten r → kemampuan, tren, volatilitas IP → kegagalan sigmoid(−3 + 1,1 r) →
    **pengulangan MK** (E diulang 0,7; D/D+ diperbaiki 0,3) dengan **batas SKS dari IP semester
    sebelumnya** → simulasi sampai lulus/semester 14. Label = hasil studi (lulus ≤ 9 rendah,
    10–14 sedang, tidak lulus tinggi), noise η 0,07; fitur hanya dari semester < s; N 3.000,
    seed 20261130. Parameter **tidak disetel demi skor**.
- **Statistik data (T2, apa adanya)**:
  - B (setelah g): proporsi laten 31,8/24,9/17,3/16,4/9,6 % (π 30/25/18/17/10); noise 8,1 %; IPK
    rata-rata 2,94, SD 0,418; nilai_rumpun_* SD 0,61–0,71. Sebelum g (T2 awal): SD IPK 0,21.
  - A: proporsi laten **70,0/19,9/10,1 %** (rendah/sedang/tinggi), lebih timpang dari target kasar
    55/30/15 di rencana; dilaporkan, tidak disetel. Noise 8,0 %. 66,3 % mahasiswa punya MK diulang
    di riwayat teramati. 28.950 semester tersimulasi: **0** melebihi batas SKS; 5.275 tepat di batas.
- **Keterbatasan generator**: B tanpa pengulangan MK; A tanpa prasyarat MK; generator A memakai 24
  SKS untuk semester 1 (aplikasi: 15 bila belum ada IP); satu kurikulum (TIF-2020).
- **Hasil T3–T4** (nested CV 5×5, data sintetis; laporan lengkap `docs/evaluasi-model-b.md` dan
  `docs/evaluasi-model-a.md`; macro-F1 rata-rata ± SD 5 fold):

  | Model | Decision Tree | Logistic Regression | Mayoritas | Aturan | Di-serve |
  |---|---|---|---|---|---|
  | B jalur | 0,440 ± 0,032 | **0,589 ± 0,012** | 0,095 | 0,571 ± 0,028 | **LR `career-b-v2`** (C = 1,0) |
  | A risiko | **0,730 ± 0,009** | 0,694 ± 0,020 | 0,264 | 0,492 ± 0,016 | **pohon** `risk-a-v1` → kini `risk-a-v2` (max_depth 3, class_weight None; lihat pemantapan) |

  SD = SD populasi antar-fold (ddof 0); SD sampel ≈ 12 % lebih besar.
  - **Model B: pohon TIDAK mengungguli baseline aturan** (kalah di 5/5 fold, −0,131) maupun LR
    (−0,149). Diagnostik (tidak dipakai): pohon lebih dalam 6–10 hanya 0,463; nilai rumpun relatif
    menaikkan pohon dangkal ke 0,545. Penyebab: label ditentukan rumpun yang **relatif** terkuat,
    sedangkan `g` menggeser semua rumpun bersama; pohon membelah pada ambang absolut satu fitur.
  - **Keputusan pemilik ADV (review T3–T4): Model B di-serve sebagai Logistic Regression
    `career-b-v2`.** Alasan: pohon kalah dari aturan di 5/5 fold (AI menyala akan lebih buruk dari
    fallback); arsitektur Phase 1 menyebut "decision tree atau logistic regression"; keduanya
    kandidat yang direncanakan dalam nested CV yang sama. `career-b-v1` (pohon) disimpan sebagai
    riwayat di `ai-service/models/`, **tidak di-serve**.
  - **Pada data sintetis LR SETARA dengan baseline aturan, tidak signifikan lebih baik**: LR − aturan
    per fold +0,036, +0,054, −0,012, +0,022, −0,007 (rata-rata +0,018; lebih baik di 3/5 fold;
    dihitung ulang independen oleh Claude sesi chat). Sebabnya label dibentuk dari rumpun relatif
    terkuat, sehingga aturan rumpun tertinggi sudah hampir optimal. **Nilai tambah LR adalah
    probabilitas lima jalur dan pemanfaatan portofolio, bukan akurasi.**
  - Rasionalisasi LR: kontribusi fitur k untuk kelas c = `coef[c, k] × z_k` (z = fitur terstandar);
    3 kontribusi teratas + nilai asli + label Indonesia, dan `faktor_pembeda` terhadap jalur kedua.
    **Catatan untuk T10:** kontribusi positif bisa datang dari fitur bernilai **rendah** bila
    koefisiennya negatif (contoh: Andi, nilai pemrograman 2,24 menjadi faktor teratas untuk Sistem
    Informasi; Rani, nilai jaringan 2,06 mendukung Data/AI). Kalimat UI harus menyatakannya
    (mis. "relatif rendah dibanding rumpun lain"), bukan "nilai ini tinggi".
  - **Model A: pohon `risk-a-v1` dipakai apa adanya** (sejak pemantapan: `risk-a-v2`, 12 fitur); unggul dari LR (5/5 fold, +0,036) dan aturan
    (5/5 fold, +0,238). Pohon final terutama memakai `ip_rata_3_terakhir`, `ipk_kumulatif`,
    `n_mk_tidak_lulus`.
  - **Keterbatasan mode fallback `rule_only` Model A:** aturan cenderung **pesimis**, 900 dari 1.969
    mahasiswa berlabel Rendah diberi Sedang (out-of-fold). Aturan **tidak diubah** (keputusan pemilik
    ADV) karena aturan itu juga baseline evaluasi. Tampilan mode fallback (T8) perlu menyebutnya.
  - Proporsi Model A 70,0/19,9/10,1 % menyimpang dari target kasar 55/30/15; dicatat di laporan,
    tidak disetel.
  - Artefak (di-commit, reprodusibel): `career-b-v2.joblib` sha256 `4932e4da…5384ee` (di-serve),
    `risk-a-v1.joblib` `adafbb61…d1b9b2` (di-serve sampai pemantapan; kini riwayat, diganti `risk-a-v2.joblib` `3b20b728…49db509d`), `career-b-v1.joblib` `f2d16bd6…46ff2c`
    (riwayat). `.meta.json` memuat algoritma, hiperparameter, cara rasionalisasi, spec_sha256,
    parameter generator, data_sha256, ringkasan evaluasi, versi pustaka.
- **Serving T5** (`ai-service/app/{main,serving}.py`, detail di `ai-service/README.md`):
  - `GET /health`; `POST /predict/jalur` (satu mahasiswa → `kelas`, `probabilitas` 5 jalur,
    `faktor`, `jalur_kedua` + `faktor_pembeda`); `POST /predict/risiko` (1–500 mahasiswa →
    `tingkat`, `probabilitas`, `jalur_keputusan`). Endpoint terpisah per model, keduanya dimuat
    sekali saat start.
  - Layanan **gagal start** bila sha256 artefak ≠ meta atau `spec_sha256` ≠ spec saat ini.
    Permintaan dengan `spec_sha256` berbeda → **409**; fitur salah/kurang/lebih/di luar rentang
    atau batch di luar 1–500 → **422**. Laravel (T7) memperlakukan semua non-2xx sebagai gagal →
    fallback `rule_only`.
  - Contoh nyata (fitur dihitung extractor PHP dari DB dev, dikirim dari container `app`):
    Rani → jalur **Data/AI** 0,549 (SI 0,196, SE 0,194), risiko **Rendah** 0,879;
    Andi → jalur **Sistem Informasi** 0,415 (UI/UX 0,310, selisih 0,105), risiko **Sedang** 0,724.
    Catatan: Andi Sedang menurut Model A, padahal early warning C-2 aktif (`ip_rendah` +
    `masa_studi`); ini contoh dua sinyal yang berbeda yang harus dijelaskan di kartu T8.
- **T6 (`chore(core)`)**: service `ai-service` di `docker-compose.yml` (build `./ai-service`,
  `expose: 8000` **tanpa `ports`**, volume `./ai-service:/srv`, healthcheck `/health`, tanpa
  `depends_on` dari app agar Advisor tetap jalan tanpa AI); `.env.example`:
  `ADVISOR_AI_ENABLED=true`, `ADVISOR_AI_URL=http://ai-service:8000` (bawaan config tetap `false`,
  dipasang di T7); CONTRIBUTING: `ai-service/**` milik ADV, definisi service di compose tetap area
  bersama. **`.env` lokal tidak diubah**: salin dua baris itu sendiri saat T7.
- **Pemantapan model (setelah review T5–T6; laporan evaluasi bagian 3a–3e)**:
  - **DEF-ADV-012 (Medium, Verified; retest Claude 29-11-2026)**: `risk-a-v1` memprediksi Rani
    Rendah 0,88 padahal Rani tidak mungkin lulus ≤ semester 9.
    - Perbaikan 1: fitur `semester_selesai` (semester berjalan − 1) di spec Model A (`versi_fitur` 2;
      hash Model B **tidak berubah**, dijaga tes), paritas Python/PHP, model `risk-a-v2`. **Gejala
      tidak hilang**: pohon v2 identik dengan v1, Rani tetap Rendah 0,88; macro-F1 0,730 → 0,722.
    - **Perbaikan 2 (keputusan pemilik ADV): aturan konsistensi label**, post-processing di
      ai-service (`app/consistency.py`), dipakai sama oleh evaluasi, serving, dan (nanti) Laravel:
      P(Rendah) = 0 bila semester berjalan ≥ 10, atau = 9 dan `sks_lulus + sks_berjalan` < `min_sks`;
      sisa dinormalisasi proporsional; tingkat = argmax baru. Parameter di spec
      (`models.risiko.aturan_konsistensi`, `konteks`), sehingga hash risiko berubah dan meta
      `risk-a-v2` ditulis ulang (estimator `.joblib` **identik**, sha256 `3b20b728…`).
    - `konteks` (`semester_berjalan`, `sks_lulus`, `sks_berjalan`) **bukan fitur model**; Laravel
      menghitungnya dengan `RiskFeatureExtractor::context()` (paritas dengan Python diuji).
      `sks_berjalan` = SKS MK sedang diambil yang belum pernah lulus (MK diulang untuk memperbaiki
      nilai lulus tidak dihitung, agar tidak ganda). `/predict/risiko` mewajibkan `konteks` per item.
    - Respons memuat **`penyesuaian`** (`aturan`, `alasan`, `tingkat_sebelum`,
      `probabilitas_sebelum`); `jalur_keputusan` tetap jalur pohon sebelum aturan. **Kartu T8 wajib
      menyebutnya**, misalnya "disesuaikan dengan aturan konsistensi: lulus ≤ semester 9 tidak lagi mungkin".
    - Model A disebut **"model + aturan konsistensi label"**. Out-of-fold pohon sebelum → sesudah
      aturan: macro-F1 0,722 → **0,728**, Brier 0,297 → 0,292, ECE 0,021 → 0,026 (sedikit memburuk,
      masih baik). Aturan berlaku pada 9,1 % mahasiswa latih; 14 di antaranya berlabel Rendah (noise η).
    - Live: Rani → **Sedang 0,70** (sebelum aturan Rendah 0,88); Andi tetap Sedang (0,72 → 0,88).
    - Diagnostik yang ditolak (tidak diterapkan): pohon 4–8 (Rani Rendah 0,55); fitur proyeksi SKS
      (Rani Rendah 0,88).
  - **Kalibrasi** (out-of-fold, model di-serve): B LR Brier 0,538 (prior 0,774), ECE 0,025; A pohon
    Brier 0,297 (prior 0,506), ECE 0,021. Keduanya baik; tidak ada kalibrasi ulang.
  - **Uji perilaku** (200 profil, `tests/test_behavior.py`): B: 9/10 uji tanpa pelanggaran;
    `n_sertifikat_sistem_informasi + 1` menurunkan P(SI) pada 75/200 profil (maks 0,006) karena
    koefisien SI (+0,026) < SE (+0,061): model tidak mempelajari sertifikat SI sebagai sinyal khas SI.
    A: `n_mk_tidak_lulus + 3` menurunkan P(Tinggi) kecil pada 28/200 (maks 0,019); dua uji lain 0.
    Tes menuntut 0 pelanggaran berarti (B > 0,01; A > 0,05 pada > 5 % profil).
  - **Penjaga distribusi**: `rentang_latih` (p1, p99) di meta; respons serving menambah `peringatan`.
    Frekuensi pada data latih: B 9,1 %, A 8,5 % profil mendapat ≥ 1 peringatan. Andi mendapat
    peringatan `semester_selesai` 12 > p99 11 (data latih hanya sampai smt 12 berjalan).
  - **Uji kewajaran**: B 6/6 sesuai (Rani Data/AI 0,55; Andi SI 0,42; jaringan/UI-UX/SI/pemrograman
    kuat tepat). A (model + aturan) **6/6**: Rani Sedang 0,70, `smt10_tertinggal` Sedang 0,96 (sebelum
    aturan keduanya Rendah, 4/6). Uji kewajaran 6/6 dijaga `tests/test_consistency.py`.
  - Fixture `ai-service/tests/fixtures/demo_students.json` (Rani, Andi pada DB bersih) dijaga
    `FeatureParityTest::test_fixture_demo_sama_dengan_data_dummy_dan_seeder`.
- **T7: adapter AI, feature flag, fallback** (`Services/Ai/`; belum ada perubahan UI):
  - `AIAdapter` (interface modul ADV): `predictCareer(FeatureVector)` → `CareerPrediction`;
    `predictRisk(list<RiskRequestItem>)` → `list<RiskPrediction>` (urutan sama). DTO memuat
    `source` (ai | rule_only), `model_version`, kelas/tingkat, `probabilitas`, `faktor` /
    `jalur_keputusan`, `jalur_kedua`, `peringatan`, `penyesuaian`, `fallback_reason`.
    Di-bind ke `HttpAIAdapter` (singleton) di `AdvisorServiceProvider`.
  - `HttpAIAdapter`: kirim `spec_sha256` dari `FeatureSpec` (+ `konteks` risiko); jalur timeout 4 dtk,
    connectTimeout 1 dtk (DEF-ADV-013; semula 5 dan 2 dtk); risiko batch per `batch_size` (200), timeout 20 dtk; kegagalan satu batch
    hanya memengaruhi batch itu. Fallback ke `RuleOnlyAIAdapter` bila flag mati, timeout/koneksi
    gagal, non-2xx (termasuk 409/422), JSON tidak valid/tidak sesuai kontrak, atau `spec_sha256` /
    `model_version` tidak cocok. Kode `fallback_reason`: `ai_dimatikan`, `timeout`, `koneksi_gagal`,
    `http_<status>`, `json_tidak_valid`, `spec_tidak_cocok`, `model_tidak_cocok` (+ rincian); dicatat
    `Log::warning`. Hasil AI (faktor, jalur keputusan, peringatan, penyesuaian) diteruskan utuh;
    Laravel tidak menerapkan ulang aturan konsistensi pada mode ai.
  - `RuleOnlyAIAdapter`: jalur = rumpun nilai tertinggi; risiko = aturan B.4 (+ kondisi yang
    terpenuhi sebagai `jalur_keputusan`) LALU `LabelConsistency` (aturan konsistensi label yang
    sama; alasan berkalimat identik dengan Python) sehingga fallback tidak pernah memberi "rendah"
    yang mustahil. Paritas ketiga aturan: `ai-service/tests/fixtures/rules_parity.json` (60 kasus
    risiko termasuk batas 2,49/2,50, 0,74/0,75, 3/4, 1/2, −0,16/−0,15 × smt 8, 9-144, 9-143, 10;
    7 kasus jalur termasuk seri), dijaga pytest dan `RuleOnlyParityTest`.
  - Config modul `advisor.ai`: `enabled` (`ADVISOR_AI_ENABLED`, bawaan **true** sejak DEF-ADV-022), `url`,
    `timeout` 3 (DEF-ADV-016; semula 4, DEF-ADV-013), `connect_timeout` 1, `batch_timeout` 20, `batch_size` 200, `model_versions`
    (career-b-v2, risk-a-v2). Compose menyetel `ADVISOR_AI_ENABLED=true` dan `ADVISOR_AI_URL` (dahulu `.env` lokal perlu
    menyalinnya dari `.env.example`).
  - Tes: `AIAdapterTest` 27 (`Http::fake`: sukses, timeout, koneksi gagal, 500, 409, 422, JSON rusak,
    kontrak salah, spec/model tidak cocok, flag mati tanpa request, batch per 2 dengan satu batch
    503, penyesuaian dan peringatan diteruskan utuh), `RuleOnlyParityTest` 68,
    `AiServiceIntegrationTest` 1 (terhadap ai-service sungguhan; otomatis skip bila tidak tersedia,
    diverifikasi dengan mematikan service).
  - Catatan tes: `Http::response()` meng-encode `4.0` menjadi `4`, jadi pembanding "diteruskan utuh"
    memakai muatan setelah round-trip JSON; adapter menormalkan probabilitas ke float.
- **T8: prediksi risiko studi di dasbor dan Dosen PA** (rencana B.6/B.7):
  - Tabel `advisor.risk_predictions` (migrasi `2026_11_29_300500`): upsert per (`profile_id`,
    `semester`); `source`, `model_version`, `level`, `probabilities`, `decision_path`, `adjustment`,
    `warnings`, `features`, `context`, `fallback_code`, `fallback_detail`, `predicted_at`.
  - `RiskPredictionService::predict()` dipanggil `AcademicSyncService` **setelah sinkron berhasil**:
    `syncAll` = satu panggilan `predictRisk` (adapter membagi per 200), `syncStudent` = satu item.
    Sinkron gagal tidak mengubah prediksi. **Tanpa `NotificationRequested`**. Audit: satu baris
    `risiko.ringkasan` per `syncAll` (diperiksa, tingkat, sumber, fallback, model_version); tidak ada
    audit per mahasiswa.
  - `FallbackReason` (catatan review T7): `fallback_reason` dipecah jadi `fallback_code` (kode
    dikenal atau `tidak_diketahui`) dan `fallback_detail` (rincian teknis, **hanya disimpan, tidak
    pernah ditampilkan**). Kalimat ramah: `ai_dimatikan` → "Model AI sedang dinonaktifkan; …", kode
    lain → "Model AI sementara tidak tersedia; ditampilkan hasil berbasis aturan."
  - Kartu `partials/risk-card.blade.php` "Prediksi risiko studi", terpisah dari banner early warning:
    tingkat (+ keyakinan pada mode ai), maks. 3 faktor berlabel Indonesia dari `feature_spec`,
    kalimat penyesuaian aturan konsistensi + tingkat sebelum penyesuaian, peringatan OOD sebagai
    "Keyakinan rendah: …", satu kalimat bila berbeda dengan early warning (EW aktif + rendah, atau
    tanpa EW + tinggi), sumber ramah, label "Prediksi model pada data contoh, bukan keputusan
    akademik". Tinggi: bahasa mendukung + tombol `mailto:` Dosen PA (mahasiswa) / saran diskusi (dosen).
  - Dasbor mahasiswa: kartu di atas kolom kanan. Dosen PA: kolom "Risiko (prediksi)" di daftar
    bimbingan (+ "berbasis aturan" bila bukan ai) dan kartu yang sama di detail. Dosen lain 403;
    mahasiswa hanya melihat miliknya.
  - **Penjaga tes**: `AdvisorServiceProvider` memaksa `advisor.ai.enabled=false` saat
    `runningUnitTests()` agar `.env` pengembang dengan flag menyala tidak membuat tes memanggil
    ai-service; tes yang butuh mode ai menyalakannya sendiri + `Http::fake`.
  - Seeder (`migrate --seed`) membuat prediksi Rani dan Andi: `ai` bila flag menyala dan service
    hidup, selain itu `rule_only` (Rani Sedang setelah penyesuaian, Andi Tinggi). **Seed, start
    container, atau sinkron harian tanpa flag menyimpan `rule_only`.**
  - Diperiksa di aplikasi berjalan (variabel perintah `ADVISOR_AI_ENABLED=true`): Rani dan Andi `ai`
    `risk-a-v2` Sedang; Andi dengan keyakinan rendah (`semester_selesai`); kolom di daftar Budi.
  - Tes: `RiskPredictionTest` 14 (TC-ADV-RISK-01..14); `AIAdapterTest` 28 (+ uji service macet
    < 5 dtk, DEF-ADV-013).
- **Review T8 (29-11-2026)**: disetujui; DEF-ADV-013 Verified (retest 4,03 dtk). DEF-ADV-014 (teks kartu:
  kaki mode aturan, ambang bulat untuk fitur cacah lewat `FeatureSpec::integerFeatures()`, "≤") dan
  DEF-ADV-015 (tata letak dasbor: strip 4 angka, grid lg 2/3 + 1/3, `display: contents` + `order-*`
  untuk urutan baca mobile; kartu risiko baru dengan batang peluang dan `<details>`) Fixed, menunggu
  retest. Catatan aksesibilitas: di bawah lg urutan **visual** syarat → risiko → rekomendasi → IP →
  portofolio, sedangkan urutan DOM/pembaca layar mengikuti kolom desktop (syarat, IP, rekomendasi,
  risiko, portofolio); TC-ADV-DASH-15 (pembaca layar) Not Run.
- **T9: mesin rekomendasi** (`Services/RecommendationService.php`, DTO `Recommendation`):
  - Jalur dari `AIAdapter::predictCareer` (fallback aturan), semua jalur urut peluang menurun; dua jalur
    teratas ditampilkan bila selisih < 0,10 atau peluang teratas < 0,50 (`advisor.recommendation`).
  - Faktor (maks. 3): ai = faktor LR (coef × z) dengan arah z: "… 3,94 — di atas rata-rata data contoh
    (2,93)". ai-service kini menambahkan `z` dan `rata_rata_latih` (mean StandardScaler) ke setiap
    faktor jalur (tambahan; kontrak lama tetap; pytest memeriksa terhadap hitungan manual).
    rule_only = "… — rumpun dengan nilai tertinggi Anda".
  - Skill gap per rumpun kompetensi: `nilai_rumpun_*` (skala 4) vs target jalur, gap = max(0, target − nilai).
    **ASUMSI DATA SINTETIS**: target = `mu[jalur][rumpun]` dari `ai-service/config/generator_b.yaml`, yang
    sudah berskala bobot 0–4, sehingga konversi = clip(mu, 0, 4) = nilai yang sama; disimpan di
    `advisor.recommendation.targets` dan dijaga tes paritas dengan YAML. Ganti dengan profil kompetensi
    jalur dari prodi bila tersedia.
  - MK pilihan (maks. 5): belum lulus ≥ C, tidak sedang diambil, rumpun dengan gap > 0 (atau rumpun utama
    jalur untuk memperdalam); urut gap terbesar, lolos validasi, semester anjuran, kode. Setiap MK
    divalidasi dengan `StudyPlanValidator` terhadap draf semester berikutnya + MK itu (prasyarat, sudah
    lulus, batas SKS); MK yang sudah di draf ditandai `in_plan`. Halaman tidak membuat draf; draf dibuat
    saat "Tambah ke rencana".
  - `addToPlan()`: MK harus di kurikulum, rencana harus Draf/Perlu revisi, bukan duplikat, lolos validasi
    ulang; lalu `StudyPlanService::saveDraft`. Gagal → `DomainException` berpesan ramah.
  - Tes: `RecommendationServiceTest` 8 (TC-ADV-REC-01..08), pytest faktor `z` (REC-09).
- **T10: halaman Rekomendasi** (`Livewire/RecommendationPage.php`, `livewire/recommendation.blade.php`):
  - Route `/advisor/rekomendasi` (`advisor.recommendation`, peran mahasiswa), menu "Rekomendasi" (ikon
    `flask-conical` yang sudah ada); tombol "Lihat rekomendasi" di kartu ringkas dasbor.
  - Kartu: (a) jalur paling sesuai: nama besar, lencana sumber, "Keyakinan N% · berdasarkan model pada
    data contoh · career-b-v2", batang peluang semua jalur, dua jalur bila berdekatan, faktor maks. 3;
    (b) skill gap: batang nilai + garis target, warna warn di bawah target, "Gap terbesar: …", tabel
    angka dalam `<details>` (dengan caption); (c) MK pilihan: kode, nama, SKS, alasan, lencana validasi,
    "Tambah ke rencana" (nonaktif bila belum lolos atau rencana sudah diajukan).
  - Fallback: banner `FallbackReason::message($code, 'Rekomendasi AI')` ("Rekomendasi AI sementara tidak
    tersedia; ditampilkan hasil berbasis aturan."), tanpa detail teknis.
  - `add()` hanya menerima kode dalam daftar saran (`#[Locked] $suggested`), lalu `addToPlan()`.
  - Waktu tampil saat AI macet 4,88 dtk di tes (timeout 4 dtk + render); diperbaiki di DEF-ADV-016
    (timeout 3 dtk + indikator proses).
  - Tes: `RecommendationPageTest` 6 (TC-ADV-REC-11..16); peramban 1280/768/360 px tanpa scroll
    horizontal (REC-17); pembaca layar Not Run (REC-18).
- **Review T9/T10 (29-11-2026)**: T9 dan T10 disetujui; DEF-ADV-014 dan 015 **Verified**. Batasan pemilik
  ADV: semua perubahan harus berdasar dokumen Phase 1, tanpa fitur di luar Phase 1. Temuan (Fixed, menunggu
  retest; rincian di defect-log.md):
  - DEF-016 (ADV-NF-01): kartu "Rekomendasi jalur" dihapus dari dasbor, **dasbor tidak memanggil
    `predictCareer`** (dasbor P95 ≤ 2 dtk); timeout jalur **3 dtk** + connect 1 dtk (batch 20 dtk);
    `RecommendationPage` `#[Lazy]` + `placeholder()` (skeleton + "Memuat rekomendasi…", `role="status"`).
    Tes Livewire memakai `Livewire::withoutLazyLoading()`; flag statisnya tidak di-reset otomatis antar tes,
    jadi `RecommendationPageTest::tearDown` me-reset `SupportLazyLoading::$disableWhileTesting`.
  - DEF-017 (ADV-F-05, ADV-AC-03.3): MK dari semua rumpun kompetensi, urut **target rumpun untuk jalur**
    (menurun) lalu gap, semester, kode; **hanya MK yang lolos StudyPlanValidator** ditampilkan.
  - DEF-018: label jalur di daftar peluang membungkus (`break-words`, tanpa `truncate`).
  - DEF-019: dasbor baris berpasangan (A: syarat | risiko; B: IP | portofolio), tiap baris grid sendiri
    `items-stretch`, `xl:grid-cols-[minmax(0,1fr)_minmax(340px,400px)]` (di bawah xl satu kolom), kartu
    flex-col (kelas varian `[&>div:last-child]:flex-1`, tanpa mengubah komponen `x-card` bersama) dengan aksi
    `mt-auto`; urutan DOM tanpa `order`. Kartu risiko ringkas + satu `<details>` "Lihat faktor dan
    penjelasan" (faktor lain, penyesuaian, keyakinan rendah, beda early warning, sumber model, waktu).
    Lencana/status di badan kartu agar judul satu baris. Portofolio dasbor 5 dokumen; kosong → panduan.
    Playwright 360–1920 px × Rani/Andi, mode AI dan mode cadangan: semua lulus.
  - DEF-020: kaki "Hasil prediksi, bukan keputusan akademik." / "Hasil rekomendasi, bukan keputusan
    akademik. Diskusikan pilihan jalur dengan Dosen PA."; keterangan data sintetis → "Keterbatasan".
  - DEF-021: partial `source-badge`: "Sumber: AI" / "AI sedang tidak tersedia" / "AI dinonaktifkan".
  - DEF-022: `ai.enabled` bawaan **true**; compose app dan queue `ADVISOR_AI_ENABLED=true`,
    `ADVISOR_AI_URL`, `depends_on ai-service: service_healthy` (`chore(core)`); tes unit tetap mematikan AI.
  - DEF-023 (SCR-21b, ADV-AC-03.4): mode cadangan menyembunyikan skill gap dengan pesan "Analisis skill gap
    tersedia saat model AI aktif."; alasan MK tanpa angka gap.
  - DEF-024 (ADV-AC-03.5): tombol "Membantu" / "Tidak membantu" di kartu jalur; tabel
    `advisor.recommendation_feedback` (profil, semester, jalur, sumber, model_version, nilai, waktu; unik
    profil + semester + jalur, boleh diubah); audit `rekomendasi.dinilai` (nilai lama/baru). Profil selalu
    dari `auth()->id()`.
  - Dibatalkan pemilik ADV: versi "masukan pemilik ADV" (tata letak syarat + portofolio | risiko, lencana
    "Mode cadangan (aturan)") dan "DEF-022 demo" (`advisor:ai-status`, `advisor:demo-siap`, tunggu /health).

#### Checklist sebelum presentasi (perintah yang sudah ada)
1. `docker compose up -d` — app dan queue baru menyala setelah ai-service healthy (DEF-ADV-022).
2. Cek model termuat dari container app:
   `docker compose exec app curl -s http://ai-service:8000/health` → `"status":"ok"`, `career-b-v2`, `risk-a-v2`.
3. `docker compose exec app php artisan advisor:sync-akademik` — membuat ulang prediksi risiko dengan AI.
4. Login Rani (SSO dummy), buka dasbor: kartu "Prediksi risiko studi" berlencana **"Sumber: AI"** (bukan
   "AI sedang tidak tersedia"/"AI dinonaktifkan"); halaman Rekomendasi juga "Sumber: AI".
   Bila tidak: ulangi langkah 2, lalu langkah 3.

#### Keterbatasan: model AI dan data sintetis (untuk dokumentasi teknis dan user manual)
- Model A (risiko, `risk-a-v2`) dan Model B (jalur, `career-b-v2`) **dilatih dengan data sintetis**
  dari generator (`ai-service/config/generator_*.yaml`), bukan data mahasiswa FILKOM. Angka keyakinan,
  faktor, dan "rata-rata data contoh" pada kalimat faktor mengacu ke data sintetis itu.
- Target skill gap per jalur (`advisor.recommendation.targets`) = parameter `mu` generator B (asumsi),
  bukan standar kompetensi resmi prodi.
- Peringatan "Keyakinan rendah" muncul bila fitur di luar p1–p99 data latih (mis. semester > 11).
- Hasil ditampilkan sebagai "Hasil prediksi/rekomendasi, bukan keputusan akademik"; keputusan tetap
  pada mahasiswa dan Dosen PA. Mode cadangan (aturan) cenderung memberi tingkat risiko lebih tinggi.
- Tes: pytest **92 passed, 2 skipped** (skip = tes khusus LR untuk parameter risiko); PHPUnit
  **290 passed** (Advisor 260; `FeatureParityTest` 18, `AIAdapterTest` 28, `RuleOnlyParityTest` 68,
  `AiServiceIntegrationTest` 1 (skip bila ai-service tidak tersedia), `RiskPredictionTest` 15, `DashboardLayoutTest` 6,
  `RecommendationServiceTest` 9, `RecommendationPageTest` 9).

### Akun demo (SSO dummy)
| Akun | Peran | Catatan |
|---|---|---|
| Rani Putri Lestari (225150200111001) | Mahasiswa | Smt 9, IPK 3,41, 125/144 SKS, SKM 60/100; early warning `sks_tertinggal` |
| Andi Saputra (205150200111002) | Mahasiswa | Smt 13, IPK 2,22, 140/144 SKS; early warning `ip_rendah` + `masa_studi` |
| Budi Santoso | Dosen | Dosen PA Rani dan Andi |
| Hendra Wijaya | Staf Akademik | Parameter regulasi |
| Dewi Anggraini | Staf ULT | Verifikasi portofolio (`/advisor/verifikasi-portofolio`) |

## 4. Asumsi yang perlu dikonfirmasi

- Nilai D/D+ lulus, E tidak lulus; MK diulang memakai nilai terbaik.
- MK boleh diulang bila nilai terbaik < C.
- Batas SKS dari IP semester terakhir yang nilainya sudah keluar:
  IP ≥ 3,00: 24 · ≥ 2,50: 21 · ≥ 2,00: 18 · lainnya 15.
- Syarat lulus 144 SKS, SKM 100 poin, masa studi maks 14 semester, target 18 SKS/semester.
- Ambang early warning (ADV-F-12): IP semester < 2,00, tertinggal ≥ 12 SKS, sisa ≤ 2 semester
  (dipakai Sprint C bagian 2; rumus di bagian 3).
- Semua angka di atas tersimpan sebagai data (seeder/regulasi), mudah diubah.
- Poin SKM diusulkan mahasiswa (1–100) dan ditetapkan Staf ULT (0–100); belum ada tabel pedoman
  poin per kategori × tingkat. Perlu dikonfirmasi apakah pedoman SKM FILKOM perlu dimodelkan.

## 5. Kaitan dengan luaran Phase 2 (wajib ikut dikerjakan setiap fitur)

Phase 2 bukan hanya implementasi. Setiap fitur ADV harus meninggalkan bukti untuk luaran:
Test Plan, Test Cases, Testing Report, Defect Log, Software Quality Evaluation,
User Manual, dan Technical Documentation. Aturannya:

- **Test case berbasis acceptance criteria.** Setiap fitur memetakan ADV-AC-xx.x ke tes
  otomatis (nama tes boleh Indonesia) dan ke baris di `app/Modules/Advisor/docs/test-cases.md`
  (kolom: Test ID, Modul/Fitur, Level [Unit/Integration/System/UAT], Skenario, Prekondisi,
  Input, Langkah, Expected, Actual, Status, Defect ID, Evidence). Status hanya diisi dari tes
  yang benar-benar dijalankan.
- **Defect log.** Bug yang ditemukan dicatat di `app/Modules/Advisor/docs/defect-log.md`
  (ID, judul, modul, langkah reproduksi, expected/actual, severity, priority, status
  Open→Fixed→Verified→Closed, root cause, perbaikan, hasil retest). Contoh dari Sprint B:
  input tanpa border dan riwayat regulasi tampil sebagai JSON mentah (ditemukan lewat
  screenshot, sudah diperbaiki).
- **Keterlacakan.** Ikuti nomor layar prototipe Phase 1 (SCR-xx) dan ID requirement.
- Folder `app/Modules/Advisor/docs/` termasuk wilayah ADV.

## 6. Rencana Sprint C (berikutnya)

1. ~~**Portofolio (ADV-F-08, Should)**~~ – selesai di Sprint C bagian 1 (lihat bagian 3). Sisa: cek visual
   1280/360 px dan unggah manual lewat peramban (kasus TC-ADV-UAT-xx di `docs/test-cases.md`,
   masih Not Run). Acuan wajib yang dipakai:
   - ADV-AC-06.1: unggah PDF/JPG/PNG ≤ 5 MB → status Menunggu, masuk antrean Staf ULT.
   - ADV-AC-06.2: format lain atau > 5 MB ditolak dengan pesan batas format & ukuran
     (validasi sisi server, PLT-NF-07).
   - ADV-AC-06.3: Staf ULT verifikasi atau tolak, **alasan wajib bila ditolak**, keputusan
     masuk audit trail (ADV-F-09), mahasiswa menerima notifikasi (ADV-F-10: ditolak =
     `penting`, terverifikasi = `info`, pakai `idempotency_key`).
   - ADV-AC-06.4: hanya dokumen Terverifikasi dihitung dasbor/rekomendasi (sudah di
     ProgressService; tambahkan tes regresinya).
   - PLT-NF-05/ADV-NF-02: berkas disimpan di disk **privat** (bukan `public`), terenkripsi
     saat disimpan; diunduh hanya oleh pemilik, Dosen PA terkait, dan Staf ULT (lainnya 403).
   - UI mengikuti prototipe Phase 1 (`docs/prototype-revisi3/assets/screens/adv.js`):
     kartu "Portofolio" di dasbor studi (SCR-19) dengan status badge Menunggu/Terverifikasi/
     Ditolak + modal "Unggah dokumen portofolio" (SCR-29). Antrean Staf ULT (SCR-31)
     berstatus "Pola" di Phase 1, jadi dirancang memakai komponen yang sama.
   - Peran: unggah = mahasiswa; verifikasi = `staf_ult` (akun demo Dewi Anggraini).
2. ~~**Early warning (ADV-F-12)**~~ – selesai di Sprint C bagian 2 (lihat bagian 3). Sisa: uji
   tampilan banner di peramban dan pembaca layar (TC-ADV-EW-25, Not Run).
3. **Rekomendasi + rasionalisasi (ADV-F-05, 06, NF-07) + Model A risiko studi**: sedang dikerjakan
   (T1–T2 selesai, lihat bagian 3 "Sprint C bagian 3"). Catatan rencana awal di bawah sudah
   diperbarui oleh keputusan 29-11-2026 (14 fitur Model B, Model A ikut dikerjakan, validasi
   rekomendasi bersama draf rencana studi, tombol "Tambah ke rencana"):
   - `AIAdapter` interface; `RuleOnlyAIAdapter` (fallback) dan `HttpAIAdapter` (timeout 4 dtk sejak DEF-ADV-013)
     dengan feature flag `ADVISOR_AI_ENABLED`.
   - Container `ai-service/` (FastAPI + scikit-learn) – **perubahan `docker-compose.yml` adalah
     area bersama**, buat sebagai commit `chore(core):` terpisah.
   - Model B (jalur karier, Decision Tree max_depth 3–5, pembanding Logistic Regression,
     stratified k-fold, macro-F1). Fitur: `nilai_rumpun_{pemrograman,data_ai,jaringan_keamanan,
     sistem_informasi,uiux}` (rata-rata berbobot SKS), `n_sertifikat_per_rumpun`, `skor_prestasi`
     (lokal 1, nasional 2, internasional 3), `n_workshop_seminar`, `skm_total`, `ipk_kumulatif`.
     Target: Software Engineering, Data/AI, Jaringan & Keamanan, Sistem Informasi, UI/UX.
   - Model A (risiko studi Rendah/Sedang/Tinggi) opsional, dijalankan batch setelah sinkron.
   - Skill gap = max(0, target_jalur − nilai_rumpun), target jalur disimpan sebagai data.
   - Rekomendasi MK = MK pilihan yang menutup gap, **wajib lolos `StudyPlanValidator`**.
   - Rasionalisasi: jalur keputusan pohon + data dasar + `predict_proba` sebagai keyakinan;
     simpan `model_version` dan `sumber` (ai | rule_only) di tabel `recommendations`.
   - **Data latih sintetis**: bangkitkan dengan distribusi realistis + noise label 5–10%;
     nyatakan sebagai keterbatasan di laporan (model tidak diklaim akurat untuk data nyata).
   - Penilaian "membantu / tidak membantu" (ADV-AC-03.5).
   - Visual: radar/bar skill gap dan bar probabilitas; teks pendamping wajib (WCAG);
     PDF (DomPDF) tidak menjalankan JS, jadi grafik PDF memakai HTML/CSS.
4. **Sprint D**: eskalasi ke Dosen PA / tiket POR dengan persetujuan eksplisit (ADV-F-07),
   ganti tombol "Kirim eskalasi uji"; ringkasan studi PDF berlabel "dokumen tidak resmi"
   (ADV-F-11); lalu test plan, test case dari 45 AC, defect log, evaluasi kualitas.

## 7. Perintah penting (Docker di laptop)

```powershell
docker compose up -d --build                       # nyalakan; buka http://localhost:8080
docker compose exec app php artisan test           # semua tes
docker compose exec app php artisan test --testsuite=Advisor
docker compose exec app vendor/bin/pint            # rapikan kode
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app npm run build              # setelah mengubah Blade/Tailwind
git push fork feature/adv                          # kirim ke fork pribadi
```
