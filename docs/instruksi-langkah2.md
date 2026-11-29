# Instruksi Langkah 2 sampai 5 untuk rekan POR dan ADV

Dari ketua dev, 29 November 2026 malam. **Tenggat pengumpulan Phase 2: Senin 30 November 2026 pukul 15.00.**

Acuan: poster Project Phase 2 (10 deliverable) dan `docs/rencana-phase2.md`. Semua kode sudah di `main`
(548 tes lulus). Yang tersisa adalah **dokumen** per modul. Ketua dev menyusun dokumen umum (platform)
dan menggabungkan bagian modul.

## 1. Tenggat internal

| Waktu (WIB) | Yang harus selesai |
|---|---|
| Malam ini | Jawab pertanyaan di bagian 5 (lewat chat ke ketua dev) |
| **Senin 30 Nov pukul 11.00** | Semua dokumen modul di-push dan PR dibuka ke `main` |
| Senin pukul 11.00–13.00 | Ketua dev memeriksa, merge, dan menggabungkan ke dokumen platform |
| Senin pukul 13.00–14.30 | Latihan demo di deployment |
| Senin pukul 15.00 | Pengumpulan |

## 2. Yang dikerjakan masing-masing

| # | Deliverable | POR (Jildan) | ADV (Rahmattun) | Ketua dev |
|---|---|---|---|---|
| 3 | Test plan | **Buat** `app/Modules/Portal/docs/test-plan.md` | **Buat** `app/Modules/Advisor/docs/test-plan.md` | Test plan platform + FAC |
| 4 | Test cases | **Buat** `app/Modules/Portal/docs/test-cases.md` (25 AC POR) | Sudah ada; **perbarui** status 1 Fail, 8 Not Run, 2 tanpa status | FAC sudah ada |
| 5 | Testing report | **Buat** `app/Modules/Portal/docs/testing-report.md` | **Buat** `app/Modules/Advisor/docs/testing-report.md` | Laporan platform + FAC |
| 6 | Defect log | **Buat** `app/Modules/Portal/docs/defect-log.md` | Sudah ada; **perbarui** status DEF-ADV-007, 009, 025 | FAC sudah ada; tabel pemetaan severity |
| 7 | Quality evaluation | Kirim data NFR POR (bagian 3.6) | Kirim data NFR ADV (bagian 3.6) | Menyusun `docs/quality-evaluation.md` |
| 8 | Deployment | – | Konfirmasi kebutuhan `ai-service` (bagian 5) | Deploy ke DigitalOcean |
| 9 | User manual | **Buat** `app/Modules/Portal/docs/user-manual.md` | **Buat** `app/Modules/Advisor/docs/user-manual.md` | Pengantar umum + FAC |
| 10 | Technical documentation | **Buat** `app/Modules/Portal/docs/technical.md` (ringkas) | `HANDOFF.md` sudah ada; **perbarui** status akhir | `docs/ARCHITECTURE.md`, README |

UAT memakai **data sintesis** atas izin dosen pengampu karena keterbatasan waktu. Ketua dev membuat skrip
UAT sintesis U1–U5 (lihat `docs/rencana-phase2.md` bagian 4.4). POR cukup meninjau parameter U1 dan U3,
ADV meninjau U4. Di semua dokumen, hasil UAT wajib ditulis sebagai **"simulasi UAT dengan data sintesis,
bukan peserta nyata"**.

## 3. Langkah kerja

### 3.1 Siapkan branch

```bash
git checkout feature/por            # ADV: git checkout feature/adv
git pull origin main                # ADV (fork): git pull upstream main
docker compose up -d --build
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan test     # harus 548 passed
```

Kerjakan di branch masing-masing, **tanpa branch baru**.

### 3.2 Test plan (`test-plan.md`)

Isi minimal, cukup 1–2 halaman:

| Bagian | Isi |
|---|---|
| 1. Ruang lingkup | FR dan AC modul yang diuji; yang tidak diuji beserta alasannya |
| 2. Pendekatan | Level uji: unit, integrasi, sistem (PHPUnit + Livewire), acceptance (UAT sintesis); alat yang dipakai |
| 3. Lingkungan | Docker Compose lokal (PHP 8.3, Laravel 12, PostgreSQL 16, Redis), basis data uji `filkomhub_test` |
| 4. Kriteria lulus | Semua tes lulus; setiap AC punya minimal satu test case berstatus Pass |
| 5. NFR yang diukur | NFR modul dan cara ukurnya (lihat tabel PLT-NF di `docs/rencana-phase2.md` bagian 4.1) |
| 6. Risiko dan keterbatasan | Mis. data sintesis, belum ada uji beban di server |

### 3.3 Test cases (POR: `test-cases.md`)

Satu baris per AC POR (25 AC, dari PDF Tahap 1 Bagian C). Contoh format:

| ID | AC | Skenario (Given/When/Then singkat) | Tes otomatis | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|---|
| TC-POR-01 | POR-AC-01.1 | Mahasiswa TI 2025 membuka beranda | `AnnouncementTest::test_...` | Hanya pengumuman audiensnya | Pass |

Cara cepat: jalankan `docker compose exec app php artisan test tests/Modules/Portal --testdox`, lalu
cocokkan nama tes dengan AC. AC tanpa tes ditulis "Belum diuji" beserta alasannya.

### 3.4 Testing report (`testing-report.md`)

| Bagian | Isi |
|---|---|
| Ringkasan | Jumlah tes dan assertion modul, lulus atau gagal (POR 75 tes, ADV 274 tes + pytest 92) |
| Hasil per level | Unit, integrasi, sistem, acceptance |
| Cakupan AC | Berapa AC Pass, Fail, Belum diuji |
| Defect | Jumlah per severity dan status, rujuk ke `defect-log.md` |
| UAT sintesis | Rujuk ke hasil dari ketua dev; tulis label "data sintesis" |
| Kesimpulan | Modul siap atau tidak, beserta keterbatasan |

### 3.5 Defect log (POR: `defect-log.md`)

Catat bug yang pernah ditemukan dan diperbaiki selama pengerjaan, termasuk temuan integrasi T-12 dan T-13.
Format sama dengan FAC (`docs/fac/defect-log.md`):

| ID | Tanggal | Temuan | Langkah reproduksi | AC/FR | Severity | Priority | Perbaikan (commit) | Status |
|---|---|---|---|---|---|---|---|---|

Severity: Critical, Major, Minor, Trivial. Priority: P1–P3. Status: Baru → Diperbaiki → Diverifikasi.
ADV boleh tetap memakai skala High/Medium/Low; ketua dev membuat tabel pemetaannya.

### 3.6 Data untuk quality evaluation (kirim ke ketua dev, tidak perlu berkas)

| Karakteristik ISO 25010 | POR | ADV |
|---|---|---|
| Kesesuaian fungsional | FR selesai dari 39 (Must/Should/Could) | FR selesai dari 13 |
| Kinerja | Sudah diukur? (POR-NF-01 200 pengguna, NF-14 chatbot ≤ 3 detik) | Sudah diukur? (ADV-NF-01 AI ≤ 5 detik, NF-05 500 pengguna) |
| Keandalan | Kegagalan SMTP dan pengiriman ulang email (POR-NF-05) | Fallback AI (ADV-NF-07), auto-save (ADV-NF-04) |
| Keamanan | Lampiran terenkripsi? Retensi 2 tahun (POR-NF-15) | Berkas portofolio terenkripsi (sudah) |
| Keterpeliharaan | Konfigurasi routing/FAQ tanpa deploy (POR-NF-13) | Parameter regulasi tanpa deploy (ADV-NF-09); evaluasi Model A dan B |

Jawab "belum diukur" bila memang belum; jangan dikira-kira.

### 3.7 User manual (`user-manual.md`)

Per peran, langkah bernomor, dengan tangkapan layar (simpan di folder `docs/gambar/` modul masing-masing).

| Modul | Peran yang ditulis |
|---|---|
| POR | Mahasiswa (beranda, pengumuman, kalender, notifikasi, helpdesk, chatbot), Penerbit/Humas, Petugas unit, Admin Portal |
| ADV | Mahasiswa (dasbor, rencana studi, portofolio, rekomendasi, early warning), Dosen PA, Staf ULT, Staf Akademik |

Akun demo ada di halaman SSO dummy (`/sso/dummy`). Pengantar umum (cara masuk, navigasi) ditulis ketua dev.

### 3.8 Dokumentasi teknis

| Modul | Isi |
|---|---|
| POR (`technical.md`) | Struktur folder modul, tabel schema `portal`, kontrak yang dipakai (`NotificationRequested`, `FacilityLinks`, `EscalationTicketRequested`), job antrean (email), konfigurasi |
| ADV (`HANDOFF.md`) | Perbarui status akhir: F-07, F-11, defect terbuka, cara menjalankan `ai-service` |

### 3.9 Kirim

```bash
docker compose exec app php artisan test       # tetap lulus
docker compose exec app vendor/bin/pint --test
git add app/Modules/Portal/docs                # ADV: app/Modules/Advisor/docs
git commit -m "docs(portal): test plan, test cases, testing report, defect log, user manual"
git push origin feature/por                    # ADV: git push origin feature/adv
```

Lalu buka PR ke `main` paling lambat **Senin pukul 11.00**.

## 4. Aturan penulisan

| Aturan | Keterangan |
|---|---|
| Bahasa | Indonesia, kalimat lugas |
| Format | Markdown di repo; tabel untuk data |
| Angka | Hanya hasil yang benar-benar dijalankan; yang belum diukur ditulis "belum diukur" |
| UAT | Selalu berlabel "simulasi dengan data sintesis" |
| Tangkapan layar | Dari aplikasi di `main` terbaru |

## 5. Pertanyaan dari ketua dev (mohon dijawab malam ini)

**POR (Jildan)**

| No | Pertanyaan |
|---|---|
| 1 | Dari 39 FR POR, mana yang sudah dan belum diimplementasikan? |
| 2 | Fitur di PR #8 (basis pengetahuan, auto-routing, analitik defleksi) memenuhi FR/AC mana? |
| 3 | Email notifikasi di deployment: perlu SMTP sungguhan (mis. akun Gmail aplikasi) atau cukup log? |
| 4 | Bisakah semua dokumen POR selesai Senin pukul 11.00? |

**ADV (Rahmattun)**

| No | Pertanyaan |
|---|---|
| 1 | ADV-F-07 (eskalasi) dan ADV-F-11 (PDF): dikerjakan sebelum tenggat atau dilaporkan belum selesai? |
| 2 | `ai-service` di VPS: kebutuhan RAM, dan apakah model sudah ada di repo (tidak perlu dilatih ulang)? |
| 3 | Angka evaluasi Model A dan B mana yang dipakai di quality evaluation? |
| 4 | Bisakah semua dokumen ADV selesai Senin pukul 11.00? |
