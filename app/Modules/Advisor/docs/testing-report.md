# Testing report modul Advisor (ADV)

Proyek FilkomHub · Phase 2 Langkah 2 · pemilik modul: ADV (Rahmattun Illaihiyah) · 29 November 2026.
Acuan: [test-plan.md](test-plan.md), [test-cases.md](test-cases.md), [defect-log.md](defect-log.md).

## 1. Ringkasan

| Item | Hasil |
|---|---|
| Kode diuji | `feature/adv` = `main` (`bd341b4`) + revisi Langkah 2 ADV |
| PHPUnit seluruh proyek | **566 passed** (3.025 asersi), 0 gagal (548 sebelum Langkah 2 + 18 tes baru ADV) |
| PHPUnit modul Advisor | **292 passed**, 0 gagal (1.841 asersi) |
| pytest `ai-service` | **92 passed**, 2 skipped (tes perilaku khusus model LR untuk risiko) |
| Pint | Bersih (seluruh repo, 336 berkas) |
| axe-core WCAG 2.1 A/AA | **0 pelanggaran**, 10 halaman ADV × 1280/360 px |
| Uji peramban lintas modul | 12/12 (6 akun × 360/1280 px, A-4) + alur eskalasi Andi → Budi → Andi |
| Test case | 210 TC: **206 Pass** (1 simulasi UAT data sintesis), **1 Fail (Deferred)**, **3 Not Run** |
| Cakupan AC (45 AC ADV) | **38 Pass, 2 Sebagian, 1 Belum diuji (platform), 4 Belum diimplementasikan** (F-11) |
| Defect | 27: 16 Verified, 9 Fixed, 2 Deferred, **0 Open** |

## 2. Hasil per level

| Level | Test case | Pass | Fail | Not Run | Alat |
|---|---|---|---|---|---|
| Unit | 33 | 33 | 0 | 0 | PHPUnit, pytest |
| Integrasi | 73 | 73 | 0 | 0 | PHPUnit (basis data uji, event, HTTP tiruan) |
| Sistem | 100 | 99 | 1 (Deferred) | 0 | PHPUnit + Livewire, Playwright/Chromium, axe-core |
| Acceptance | 4 | 1 (simulasi) | 0 | 3 | Simulasi UAT data sintesis (U4) |

Satu-satunya Fail adalah **TC-ADV-SYS-03** (berkas yang dibuat proses CLI root tidak bisa diunduh,
DEF-ADV-007): defect lingkungan Docker, bukan aplikasi. Dengan workaround (`-u www-data`) TC-ADV-SYS-03b
Pass. Tiga Not Run adalah UAT portofolio dengan peserta nyata, yang diganti simulasi data sintesis atas izin
dosen pengampu; simulasi U1–U5 tidak memuat tugas portofolio.

Uji pembaca layar (TC-ADV-UAT-03, EW-26, DASH-15, REC-18, REC-23, RISK-16) dijalankan sebagai pemeriksaan
**pohon aksesibilitas Chromium** (nama, peran, status yang dibacakan pembaca layar) ditambah axe-core;
NVDA/VoiceOver sungguhan tidak dijalankan. Pemeriksaan ini menemukan DEF-ADV-026 (pesan galat berbahasa
Inggris), yang sudah diperbaiki.

## 3. Cakupan AC

| US | AC | Status | Bukti utama |
|---|---|---|---|
| US-01 Akses | 01.1 | Pass | Tamu dialihkan ke login (`RecommendationPageTest::test_rec_15`); autentikasi lewat SSO Core |
| | 01.2 | Pass | TC-ADV-SUP-01 |
| | 01.3 | Pass | TC-ADV-ACC-01 (DEF-ADV-027); 403 oleh middleware peran dicatat lewat T-08 ketua dev |
| | 01.4 | Belum diuji | Sesi 30 menit = PLT-NF-03, tes di Core (ketua dev); draf tetap tersimpan teruji di 08.1 |
| US-02 Dasbor | 02.1 | Sebagian | Isi dasbor Pass (TC-ADV-DASH-xx); **P95 ≤ 2 dtk belum diukur** (tanpa uji beban) |
| | 02.2, 02.3 | Pass | TC-ADV-PF-xx, TC-ADV-DASH-xx (sistem akademik mati) |
| | 02.4 | Pass | TC-ADV-ACC-02 |
| US-03 Rekomendasi | 03.1 s.d. 03.5 | Pass | TC-ADV-REC-01 s.d. 23 (AI sungguhan 23–701 ms; fallback < 4,5 dtk) |
| US-04 PDF | 04.1 s.d. 04.4 | Belum diimplementasikan | ADV-F-11 (Could), sisa backlog |
| US-05 Dosen PA | 05.1 s.d. 05.4 | Pass | TC-ADV-SUP-01 s.d. 08 (skill gap: DEF-ADV-025) |
| US-06 Portofolio | 06.1 s.d. 06.4 | Pass | TC-ADV-PF-xx, SYS-xx, UAT-01 s.d. 08 |
| US-07 Regulasi | 07.1 s.d. 07.4 | Pass | TC-ADV-REG-xx |
| US-08 Draf otomatis | 08.1 s.d. 08.4 | Pass | TC-ADV-PLAN-09, 13, 14; TC-ADV-ACC-03 |
| US-09 Validasi | 09.1 s.d. 09.4 | Pass | TC-ADV-PLAN-xx (tes PHPUnit berjalan dengan AI dimatikan secara bawaan, ADV-NF-07) |
| US-10 Eskalasi | 10.1, 10.3, 10.4 | Pass | TC-ADV-ESC-01, 04 s.d. 08 |
| | 10.2 | Sebagian | Tiket POR terbuat dengan deskripsi berisi ringkasan dan ID kasus (TC-ADV-ESC-02, 03). **Kategori** dikirim di event, tetapi Portal memasukkan tiket ke "Lainnya"; **nomor tiket** tampil di Portal, belum di ADV (Portal tidak mengirim balik). Perlu perubahan di POR dan Core |
| US-11 Early warning | 11.1 s.d. 11.4 | Pass | TC-ADV-EW-01 s.d. 26, ESC-09 |

Jumlah: 45 AC = 38 Pass + 2 Sebagian (02.1, 10.2) + 1 Belum diuji (01.4) + 4 Belum diimplementasikan (04.x).

## 4. Defect

| Severity (usulan pemetaan FAC) | Verified | Fixed | Deferred | Open | Jumlah |
|---|---|---|---|---|---|
| High (≈ Critical/Major) | 2 | 0 | 0 | 0 | 2 |
| Medium (≈ Minor) | 5 | 4 | 1 | 0 | 10 |
| Low (≈ Trivial) | 9 | 5 | 1 | 0 | 15 |
| **Jumlah** | **16** | **9** | **2** | **0** | **27** |

- **Deferred**: DEF-ADV-007 (Medium) dan DEF-ADV-009 (Low), keduanya defect lingkungan Docker dengan workaround.
  Perbaikan permanen di `docker/` (area bersama) diserahkan ke ketua dev; usulan ada di defect log.
- **Fixed** (DEF-ADV-016 s.d. 024): perbaikan sudah lulus tes otomatis dan uji peramban, tetapi belum
  diverifikasi ulang secara terpisah.
- **Baru di Langkah 2**: DEF-ADV-026 (pesan validasi berbahasa Inggris) dan DEF-ADV-027 (penolakan akses
  berkas tidak diaudit). Keduanya ditemukan, diperbaiki, dan Verified. DEF-ADV-025 (skill gap Dosen PA)
  juga ditutup.

## 5. UAT

**Simulasi UAT dengan data sintesis, bukan peserta nyata** (atas izin dosen pengampu; skrip dan hasil dari
ketua dev, `docs/uat-sintesis/hasil.md`). Bagian ADV adalah tugas U4: "menyebutkan syarat kelulusan yang
belum terpenuhi dari dasbor".

| Tugas | Peserta sintesis | Berhasil | Median | Terlama | Batas | Rata-rata SUS | Kriteria |
|---|---|---|---|---|---|---|---|
| U4 | 5 (2 mahasiswa baru, 3 mahasiswa) | 5/5 | 6,4 dtk | 8,4 dtk | 60 dtk | 79,0 | Semua berhasil: terpenuhi |

Tinjauan parameter U4 oleh pemilik ADV: langkah yang dimodelkan (P 1, M 4, 1 layar) sesuai layar nyata.
Dari beranda Portal, satu klik **Dasbor studi**; kartu **Sisa syarat kelulusan** berada di baris pertama,
dengan status, kekurangan SKS/SKM, dan MK wajib yang belum lulus. Skor SUS sintesis tidak mencerminkan
pendapat pengguna.

## 6. Kesimpulan

Modul ADV **siap dipresentasikan dan digabung ke `main`**, dengan keterbatasan berikut:

1. **ADV-F-11 (ringkasan PDF, Could) belum diimplementasikan**, sehingga 12 dari 13 FR selesai.
2. **ADV-AC-10.2 sebagian**: nomor tiket POR belum tampil di ADV, dan kategori belum dipakai Portal. Perlu
   kontrak balikan di Core dan perubahan listener POR.
3. **Kinerja di bawah beban (ADV-NF-01 P95, NF-05 500 pengguna), ketersediaan (NF-03), dan cakupan kode
   (NF-09) belum diukur.** Butuh k6, deployment, dan PCOV.
4. Model AI dan UAT memakai **data sintesis**. Angka evaluasi model dan hasil UAT tidak mewakili mahasiswa
   nyata.
5. Dua defect lingkungan (DEF-ADV-007, 009) ditunda dengan workaround.
