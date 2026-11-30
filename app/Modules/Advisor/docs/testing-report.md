# Testing report modul Advisor (ADV)

Proyek FilkomHub · Phase 2 Langkah 2 · pemilik modul: ADV (Rahmattun Illaihiyah) · 29–30 November 2026.
Acuan: [test-plan.md](test-plan.md), [test-cases.md](test-cases.md), [defect-log.md](defect-log.md).

## 1. Ringkasan

| Item | Hasil |
|---|---|
| Kode diuji | `feature/adv` = `main` (`1d017ab`) + revisi Langkah 2 ADV |
| FR ADV | **13 dari 13 selesai** (F-07 eskalasi dan F-11 ringkasan PDF selesai di Langkah 2) |
| PHPUnit seluruh proyek | **572 passed** (3.090 asersi), 0 gagal |
| PHPUnit modul Advisor | **298 passed** (1.902 asersi), 0 gagal |
| pytest `ai-service` | **92 passed**, 2 skipped (tes perilaku khusus model LR untuk risiko) |
| Pint | Bersih |
| Cakupan kode (PCOV) | Logika bisnis **96,7%**, seluruh PHP modul 96,5% (target ≥ 70%) |
| Uji beban k6, 500 pengguna | P95 dasbor 0,90 dtk, rencana studi 0,89 dtk, rekomendasi AI 1,75 dtk, 0 gagal. Syarat: worker php-fpm dinaikkan; dengan bawaan image (5 worker) P95 3,4 dtk. Diukur di laptop, bukan server (bagian 4) |
| axe-core WCAG 2.1 A/AA | **0 pelanggaran**, 10 halaman ADV × 1280/360 px |
| Uji peramban lintas modul | 12/12 (6 akun × 360/1280 px) + alur eskalasi + unduh PDF |
| Test case | 222 TC: **216 Pass** (1 simulasi UAT), 1 Fail (Deferred), 1 Fail (konfigurasi), 1 Informasi, 3 Not Run |
| Cakupan AC (45 AC ADV) | **43 Pass, 1 Sebagian (10.2), 1 Belum diuji (01.4, platform)** |
| Defect | 27: 16 Verified, 9 Fixed, 2 Deferred, **0 Open** |

## 2. Hasil per level

| Level | Test case | Pass | Fail | Lain | Alat |
|---|---|---|---|---|---|
| Unit | 35 | 35 | 0 | 0 | PHPUnit, pytest, PCOV |
| Integrasi | 74 | 74 | 0 | 0 | PHPUnit (basis data uji, event, HTTP tiruan) |
| Sistem | 109 | 106 | 2 | 1 Informasi | PHPUnit + Livewire, Playwright/Chromium, axe-core, k6 |
| Acceptance | 4 | 1 (simulasi) | 0 | 3 Not Run | Simulasi UAT data sintesis (U4) |

- **TC-ADV-SYS-03 — Fail (Deferred):** berkas dari proses CLI root tidak bisa diunduh (DEF-ADV-007). Ini defect lingkungan Docker; dengan workaround, TC-ADV-SYS-03b Pass.
- **TC-ADV-PERF-02 — Fail (konfigurasi):** 500 pengguna dengan `pm.max_children=5` bawaan image melewati target. Dengan 40 worker, TC-ADV-PERF-03 Pass (bagian 4).
- **TC-ADV-PERF-04 — Informasi:** lingkungan dev sebagai pembanding.
- **Not Run:** tiga UAT portofolio dengan peserta nyata.

Uji pembaca layar (TC-ADV-UAT-03, EW-26, DASH-15, REC-18, REC-23, RISK-16) dijalankan sebagai pemeriksaan
**pohon aksesibilitas Chromium**, yaitu nama, peran, dan status yang dibacakan pembaca layar, ditambah axe-core.
NVDA/VoiceOver sungguhan **tidak dijalankan**.

## 3. Cakupan AC

| US | AC | Status | Bukti utama |
|---|---|---|---|
| US-01 Akses | 01.1 | Pass | Tamu dialihkan ke login (`RecommendationPageTest::test_rec_15`); autentikasi lewat SSO Core |
| | 01.2 | Pass | TC-ADV-SUP-01 |
| | 01.3 | Pass | TC-ADV-ACC-01 (DEF-ADV-027); 403 oleh middleware peran dicatat lewat T-08 ketua dev |
| | 01.4 | Belum diuji | Sesi 30 menit = PLT-NF-03, tes di Core (ketua dev); draf tetap tersimpan teruji di 08.1 |
| US-02 Dasbor | 02.1 | Pass | Isi dasbor (TC-ADV-DASH-xx); P95 0,90 dtk pada 500 pengguna dengan 40 worker (TC-ADV-PERF-03, lokal) |
| | 02.2, 02.3 | Pass | TC-ADV-PF-xx, TC-ADV-DASH-xx (sistem akademik mati) |
| | 02.4 | Pass | TC-ADV-ACC-02 |
| US-03 Rekomendasi | 03.1 s.d. 03.5 | Pass | TC-ADV-REC-01 s.d. 23; AI ≤ 5 dtk: 1,75 dtk P95 pada 500 pengguna (TC-ADV-PERF-03) |
| US-04 Ringkasan PDF | 04.1 s.d. 04.4 | Pass | TC-ADV-PDF-01 s.d. 07 |
| US-05 Dosen PA | 05.1 s.d. 05.4 | Pass | TC-ADV-SUP-01 s.d. 08 (skill gap: DEF-ADV-025) |
| US-06 Portofolio | 06.1 s.d. 06.4 | Pass | TC-ADV-PF-xx, SYS-xx, UAT-01 s.d. 08 |
| US-07 Regulasi | 07.1 s.d. 07.4 | Pass | TC-ADV-REG-xx |
| US-08 Draf otomatis | 08.1 s.d. 08.4 | Pass | TC-ADV-PLAN-09, 13, 14; TC-ADV-ACC-03 |
| US-09 Validasi | 09.1 s.d. 09.4 | Pass | TC-ADV-PLAN-xx (tes PHPUnit berjalan dengan AI dimatikan secara bawaan, ADV-NF-07) |
| US-10 Eskalasi | 10.1, 10.3, 10.4 | Pass | TC-ADV-ESC-01, 04 s.d. 08 |
| | 10.2 | Sebagian | Lihat catatan di bawah tabel |
| US-11 Early warning | 11.1 s.d. 11.4 | Pass | TC-ADV-EW-01 s.d. 26, ESC-09 |

Catatan ADV-AC-10.2: tiket POR terbuat dengan deskripsi berisi ringkasan dan ID kasus (TC-ADV-ESC-02, 03).
Kategori sudah dikirim di event, tetapi Portal memasukkan tiket ke "Lainnya". Nomor tiket tampil di Portal,
belum di ADV, karena Portal tidak mengirimkannya balik. Penyelesaiannya butuh perubahan di POR dan Core.

Jumlah: 45 AC = 43 Pass + 1 Sebagian (10.2) + 1 Belum diuji (01.4).

## 4. NFR terukur

| NFR | Ukuran | Hasil | Status |
|---|---|---|---|
| ADV-NF-01 Kinerja | Dasbor/validasi P95 ≤ 2 dtk; rekomendasi AI ≤ 5 dtk dengan indikator proses | 500 VU dengan 40 worker: dasbor 0,90 dtk, rencana 0,89 dtk, rekomendasi AI 1,75 dtk. Tanpa beban: 55/49/110 ms. Indikator proses teruji; fallback saat AI macet < 4,5 dtk | Terpenuhi (lokal) |
| ADV-NF-05 Skalabilitas | 500 pengguna bersamaan tanpa melanggar NF-01 | Tanpa gagal pada 500 VU. Target terpenuhi **hanya bila** `pm.max_children` dinaikkan; dengan bawaan image (5) P95 3,4 dtk | Terpenuhi dengan syarat konfigurasi |
| ADV-NF-09 Keterpeliharaan | Cakupan unit test ≥ 70%; tanpa akses tabel modul lain; regulasi tanpa deploy | Cakupan logika bisnis 96,7%; `ModuleBoundaryTest` hijau; parameter regulasi bertanggal teruji | Terpenuhi |
| ADV-NF-08 Aksesibilitas | WCAG 2.1 AA; 360–1920 px | axe-core 0 pelanggaran; Playwright 360–1920 px tanpa gulir mendatar | Terpenuhi (otomatis; pembaca layar sungguhan belum) |
| ADV-NF-04, 06, 07, 10 | Lihat test plan | Teruji fungsional (PHPUnit) | Terpenuhi |
| ADV-NF-02 Keamanan | RBAC, 403, enkripsi | 403 + audit teruji; berkas portofolio terenkripsi; TLS menunggu deployment | Sebagian (TLS) |
| ADV-NF-03 Ketersediaan | ≥ 99,5% pukul 06.00–22.00 | **Belum diukur**: butuh deployment yang dipantau berhari-hari | Belum diukur |

Kondisi uji beban:
- Alat dan mesin: k6 0.54, laptop 16 inti dengan 7,4 GiB RAM untuk Docker.
- Aplikasi: salinan dengan kode di dalam container (tanpa bind mount Windows), `APP_DEBUG=false`, cache config/route/view.
- Layanan pendukung: PostgreSQL, Redis, dan ai-service yang sama, berjalan di mesin yang sama dengan k6.
- Pola beban: login SSO dummy sekali per VU; tiap iterasi membuka dasbor, rencana studi, dan rekomendasi (halaman + lazy load + ai-service), dengan jeda berpikir 1–5 dtk.
- **Bukan server produksi.** Skrip siap dijalankan terhadap deployment (`tests/Modules/Advisor/Kinerja/advisor.js`, perintah di kepala skrip).
- Di lingkungan dev dengan bind mount Windows, halaman `/login` saja butuh 1,9 dtk (TC-ADV-PERF-04), sehingga angka dev tidak dipakai untuk klaim NFR.

**Rekomendasi untuk deployment (ketua dev):** set `pm.max_children` php-fpm sesuai RAM server, misalnya
`pm = static`, `pm.max_children = 40` untuk sekitar 2 GB bagi PHP. Bawaan image (5) tidak cukup untuk masa KRS.

## 5. Defect

| Severity (usulan pemetaan FAC) | Verified | Fixed | Deferred | Open | Jumlah |
|---|---|---|---|---|---|
| High (≈ Critical/Major) | 2 | 0 | 0 | 0 | 2 |
| Medium (≈ Minor) | 5 | 4 | 1 | 0 | 10 |
| Low (≈ Trivial) | 9 | 5 | 1 | 0 | 15 |
| **Jumlah** | **16** | **9** | **2** | **0** | **27** |

- **Deferred:** DEF-ADV-007 dan 009, defect lingkungan Docker dengan workaround. Perbaikan di `docker/` diserahkan ke ketua dev.
- **Fixed:** DEF-ADV-016 s.d. 024 lulus tes otomatis dan uji peramban, tetapi belum diverifikasi ulang secara terpisah.
- Temuan `pm.max_children` dari uji beban adalah konfigurasi deployment, bukan defect kode ADV. Dicatat sebagai rekomendasi di bagian 4.

## 6. UAT

**Simulasi UAT dengan data sintesis, bukan peserta nyata** (atas izin dosen pengampu; skrip dan hasil dari
ketua dev, `docs/uat-sintesis/hasil.md`). Bagian ADV adalah tugas U4: "menyebutkan syarat kelulusan yang belum
terpenuhi dari dasbor".

| Tugas | Peserta sintesis | Berhasil | Median | Terlama | Batas | Rata-rata SUS | Kriteria |
|---|---|---|---|---|---|---|---|
| U4 | 5 (2 mahasiswa baru, 3 mahasiswa) | 5/5 | 6,4 dtk | 8,4 dtk | 60 dtk | 79,0 | Semua berhasil: terpenuhi |

Tinjauan parameter U4 oleh pemilik ADV: langkah yang dimodelkan (P 1, M 4, 1 layar) sesuai layar nyata.
UAT dengan peserta nyata dan uji pembaca layar sungguhan tidak dijalankan.

## 7. Kesimpulan

Modul ADV **siap dipresentasikan dan digabung ke `main`**: 13/13 FR, 43 dari 45 AC Pass, 0 defect Open.
Keterbatasan yang tersisa:

1. **ADV-AC-10.2 sebagian:** nomor tiket POR belum tampil di ADV, dan kategori belum dipakai Portal.
2. **Uji beban diukur di laptop**, bukan server. Target 500 pengguna hanya tercapai dengan worker php-fpm dinaikkan.
3. **Belum diukur:** ketersediaan (NF-03) dan TLS (NF-02); keduanya butuh deployment.
4. **Belum dijalankan:** uji pembaca layar NVDA/VoiceOver sungguhan dan UAT dengan peserta nyata.
5. Model AI dan UAT memakai **data sintesis**.
6. DEF-ADV-007 dan 009 ditunda dengan workaround.
