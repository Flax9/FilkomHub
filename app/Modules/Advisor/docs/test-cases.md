# Test case modul Advisor (ADV)

Proyek FilkomHub · Phase 2 (System Integration & Testing) · pemilik modul: ADV.

## Ringkasan eksekusi

| Item | Nilai |
|---|---|
| Tanggal eksekusi | 28 November 2026; diperbarui 29 November 2026 |
| Lingkungan | Docker Compose lokal (PHP 8 + Laravel 12, PostgreSQL, Redis), basis data uji `RefreshDatabase` |
| Perintah | `docker compose exec app php artisan test` (seluruh proyek) dan `--testsuite=Advisor` |
| Hasil otomatis (29-11-2026) | Seluruh proyek **111 passed** (411 asersi). Suite Advisor **81 passed** (336 asersi), 0 gagal |
| Uji sistem manual | Login SSO dummy ke aplikasi berjalan (`http://localhost:8080`) dengan `curl`, lihat TC-ADV-SYS-xx |
| Uji browser otomatis C-1 | Playwright (Chromium) oleh Claude, 29-11-2026. Putaran 1: 10 Pass, 1 Fail (DEF-ADV-011). Retest setelah perbaikan: **13/13 Pass**. Lihat bagian 9 |
| Belum dijalankan | Pembaca layar (TC-ADV-UAT-03), UAT pengguna nyata (bagian 10) |

Aturan status: **Pass/Fail hanya dari tes yang benar-benar dijalankan** pada tanggal di atas.
Kasus yang belum dijalankan berstatus **Not Run**. Kolom *Evidence* menyebut nama tes otomatis
(`Kelas::metode` di `tests/Modules/Advisor/`) atau perintah uji manual.

Pemetaan AC: ID ADV-AC diambil dari komentar/docblock tes dan kode. Bila tes tidak menyebut AC,
kolom berisi ID fitur (ADV-F-xx / ADV-NF-xx / PLT-NF-xx) tanpa nomor AC, supaya tidak ada nomor
AC yang dikarang.

### Prekondisi bersama

| Kode | Prekondisi |
|---|---|
| P0 | `RoleSeeder` (peran tersedia). Tanpa data akademik |
| P1 | P0 + akun mahasiswa Rani (NIM 225150200111001) + `AdvisorSeeder` (kurikulum TIF-2020, sinkron data dummy: smt 9, IPK 3,41, 125/144 SKS; regulasi bawaan; portofolio: 3 Terverifikasi = 60 poin, 1 Menunggu = 10 poin) |
| P2 | P1 + akun Dosen dibuat sebelum seeder (menjadi Dosen PA Rani) |
| P3 | P1 + akun Staf ULT; disk `local` dipalsukan (`Storage::fake`) |
| P4 | P2 + P3 (dipakai `PortfolioTest`) |
| P5 | Aplikasi berjalan di Docker dengan data `migrate --seed`; akun demo: Rani (1), Budi/Dosen PA (2), Sari/admin fasilitas (3), Dewi/Staf ULT (5), Hendra/Staf Akademik (6) |

## 1. Perhitungan akademik (domain)

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-CALC-01 | Kalkulator akademik · ADV-F-02 | Unit | Nilai huruf ke bobot dan status lulus | – | B+, D, E, kosong | `GradeScale::point/isPassed` | B+ = 3,5; kosong tanpa bobot; D lulus; E dan kosong tidak lulus | Sesuai expected | Pass | – | `AcademicCalculatorTest::test_nilai_huruf_ke_bobot_dan_kelulusan` |
| TC-ADV-CALC-02 | Kalkulator akademik · ADV-F-02 | Unit | MK diulang memakai nilai terbaik | – | Riwayat contoh (MK2 diulang, MK4 tanpa nilai) | `bestAttempts()` | MK2 memakai C+; MK4 tidak ikut | Sesuai expected | Pass | – | `AcademicCalculatorTest::test_mata_kuliah_diulang_memakai_nilai_terbaik` |
| TC-ADV-CALC-03 | Kalkulator akademik · ADV-F-03 | Unit | IPK dari pengambilan terbaik | – | Riwayat contoh | `gpa()` | (16 + 9 + 7,5) / 10 = 3,25 | Sesuai expected | Pass | – | `AcademicCalculatorTest::test_ipk_dari_pengambilan_terbaik` |
| TC-ADV-CALC-04 | Kalkulator akademik · ADV-F-03 | Unit | SKS lulus tanpa E dan MK berjalan | – | Riwayat contoh berisi E dan MK tanpa nilai | `creditsPassed()` | 10 SKS | Sesuai expected | Pass | – | `AcademicCalculatorTest::test_sks_lulus_tidak_menghitung_e_dan_mk_berjalan` |
| TC-ADV-CALC-05 | Kalkulator akademik · ADV-F-03 | Unit | IP semester memakai semua pengambilan di semester itu | – | Riwayat contoh 2 semester | `semesterGpa()` | Smt 1 = 2,29 (16/7); smt 2 = 2,75 | Sesuai expected | Pass | – | `AcademicCalculatorTest::test_ip_semester_menghitung_semua_pengambilan_di_semester_itu` |
| TC-ADV-CALC-06 | Kalkulator akademik · ADV-F-03 | Unit | Riwayat kosong | – | `[]` | `gpa()`, `creditsPassed()` | 0,0 dan 0 | Sesuai expected | Pass | – | `AcademicCalculatorTest::test_riwayat_kosong_menghasilkan_nol` |

## 2. Sinkron data akademik

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-SYNC-01 | Sinkron akademik · ADV-F-02 | Integration | Profil dan riwayat nilai disalin | P0 + akun Rani + kurikulum | Data dummy NIM Rani | `syncStudent()` | Hasil `synced`; smt 9, IPK 3.41, 125 SKS, `synced_at` terisi, 44 riwayat | Sesuai expected | Pass | – | `AcademicSyncTest::test_sinkron_menyalin_profil_dan_riwayat_nilai` |
| TC-ADV-SYNC-02 | Sinkron akademik · ADV-F-02 | Integration | Sinkron ulang idempoten | Sama dengan SYNC-01 | – | Sinkron dua kali | 1 profil, tetap 44 riwayat | Sesuai expected | Pass | – | `AcademicSyncTest::test_sinkron_ulang_tidak_menggandakan_riwayat` |
| TC-ADV-SYNC-03 | Sinkron akademik · ADV-NF-04 | Integration | Sistem akademik mati, data lama tetap | Sesudah satu kali sinkron | `akademik_available=false`, waktu +1 hari | Sinkron ulang | Hasil `unavailable`; 44 riwayat tetap; `synced_at` tidak berubah | Sesuai expected | Pass | – | `AcademicSyncTest::test_sistem_akademik_tidak_tersedia_data_lama_tetap_ada` |
| TC-ADV-SYNC-04 | Sinkron akademik · ADV-F-02 | Integration | NIM tidak dikenal | P0 + akun NIM 999999999999999 | – | `syncStudent()` | Hasil `not_found`; 0 profil | Sesuai expected | Pass | – | `AcademicSyncTest::test_nim_tidak_dikenal_tidak_membuat_profil` |
| TC-ADV-SYNC-05 | Sinkron akademik · ADV-NF-10 | Integration | Perintah artisan | P0 + akun Rani | `advisor:sync-akademik` | Jalankan perintah | Keluaran memuat "Tersinkron: 1", sukses | Sesuai expected | Pass | – | `AcademicSyncTest::test_perintah_artisan_sinkron` |

## 3. Dasbor kemajuan studi

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-DASH-01 | Dasbor · ADV-AC-02.1–02.3 (lihat catatan) | Integration | Ringkasan IPK, SKS, MK wajib belum lulus | P1 | – | `ProgressService::forStudent` | IPK 3,41; 125 SKS; sisa 19; CIF61801 berjalan | Sesuai expected | Pass | – | `ProgressDashboardTest::test_ringkasan_memuat_ipk_sks_dan_syarat_belum_terpenuhi` |
| TC-ADV-DASH-02 | Dasbor · ADV-AC-02.2 | Integration | Dokumen belum diverifikasi tidak dihitung SKM | P1 | – | Hitung ringkasan | SKM 60; 1 dokumen menunggu | Sesuai expected | Pass | – | `ProgressDashboardTest::test_dokumen_belum_diverifikasi_tidak_dihitung_skm` |
| TC-ADV-DASH-03 | Dasbor · ADV-AC-02.1–02.3 (lihat catatan) | System | Halaman menampilkan sisa syarat kelulusan | P1 | GET `/advisor` (Rani) | Buka halaman | "125 dari 144 SKS", "60 dari 100 poin", "Menunggu verifikasi" | Sesuai expected | Pass | – | `ProgressDashboardTest::test_dasbor_menampilkan_sisa_syarat_kelulusan` |
| TC-ADV-DASH-04 | Dasbor · ADV-AC-02.3 | System | Sistem akademik mati menampilkan data terakhir | P1, `akademik_available=false` | GET `/advisor` | Buka halaman | Banner "Sistem akademik sedang tidak tersedia" + data lama | Sesuai expected | Pass | – | `ProgressDashboardTest::test_sistem_akademik_tidak_tersedia_menampilkan_data_terakhir` |
| TC-ADV-DASH-05 | Dasbor · ADV-F-01 | System | Mahasiswa lain tidak melihat data Rani | P1 + mahasiswa lain | GET `/advisor` (mahasiswa lain) | Buka halaman | "Data akademik belum tersedia", data Rani tidak tampil | Sesuai expected | Pass | – | `ProgressDashboardTest::test_mahasiswa_lain_tidak_melihat_data_mahasiswa_ini` |
| TC-ADV-DASH-06 | Dasbor · akses peran | System | Dasbor terbuka untuk mahasiswa dan dosen | P0 | GET `/advisor` | Per peran (2 data set) | 200 + "Dasbor studi" | Sesuai expected | Pass | – | `AdvisorRouteTest::test_dasbor_advisor_terbuka_untuk_peran_yang_tepat` |
| TC-ADV-DASH-07 | Dasbor · akses peran | System | Peran admin ditolak | P0 | GET `/advisor` | admin_fasilitas, admin_portal | 403 | Sesuai expected | Pass | – | `AdvisorRouteTest::test_peran_admin_tidak_boleh_membuka_advisor` |
| TC-ADV-DASH-08 | Dasbor · kontrak ADV→POR (sementara) | Integration | Eskalasi uji menjadi tiket + notifikasi Portal | P0 + mahasiswa | Klik "Kirim eskalasi uji" | Panggil aksi Livewire | Baris di `portal.tickets` dan `portal.notifications` | Sesuai expected | Pass | – | `AdvisorRouteTest::test_eskalasi_uji_menjadi_tiket_dan_notifikasi_di_portal` |

Catatan DASH-01/03: docblock `ProgressDashboardTest` menyebut ADV-AC-02.1 s.d. 02.3 tanpa pemetaan
per metode; pemetaan per AC perlu dicocokkan dengan dokumen AC Phase 1.

## 4. Rencana studi

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-PLAN-01 | Validator rencana · ADV-F-04 | Unit | Batas SKS mengikuti rentang IP | – | IP 3,5 / 2,75 / 2,0 / 1,2 | `creditLimitFor()` | 24 / 21 / 18 / 15 SKS | Sesuai expected | Pass | – | `StudyPlanValidatorTest::test_batas_sks_mengikuti_rentang_ip` |
| TC-ADV-PLAN-02 | Validator rencana · ADV-AC-09.1 | Unit | Melebihi batas SKS ditandai | – | IP 2,75; 8 MK = 25 SKS | `validate()` | Tidak lolos; aturan batas SKS; pesan memuat "batas 21 SKS" | Sesuai expected | Pass | – | `StudyPlanValidatorTest::test_melebihi_batas_sks_ditandai_beserta_batasnya` |
| TC-ADV-PLAN-03 | Validator rencana · ADV-AC-09.2 | Unit | Prasyarat belum lulus | – | ML (prasyarat KA bernilai E), IP 3,5 | `validate()` | 1 pelanggaran prasyarat, pesan memuat "Kecerdasan Artifisial (KA)" | Sesuai expected | Pass | – | `StudyPlanValidatorTest::test_prasyarat_belum_lulus_ditandai_dengan_nama_prasyarat` |
| TC-ADV-PLAN-04 | Validator rencana · ADV-F-04 | Unit | MK sudah lulus dengan baik tidak boleh diambil | – | DP (sudah lulus) | `validate()` | Pelanggaran "sudah lulus" | Sesuai expected | Pass | – | `StudyPlanValidatorTest::test_mata_kuliah_sudah_lulus_dengan_baik_tidak_boleh_diambil_lagi` |
| TC-ADV-PLAN-05 | Validator rencana · ADV-F-04 | Unit | Mengulang MK bernilai E | – | KA (bernilai E) | `validate()` | Lolos | Sesuai expected | Pass | – | `StudyPlanValidatorTest::test_mengulang_nilai_e_diperbolehkan` |
| TC-ADV-PLAN-06 | Validator rencana · ADV-F-04 | Unit | MK di luar kurikulum | – | XX999 | `validate()` | Pelanggaran "di luar kurikulum" | Sesuai expected | Pass | – | `StudyPlanValidatorTest::test_mata_kuliah_di_luar_kurikulum_ditolak` |
| TC-ADV-PLAN-07 | Validator rencana · ADV-AC-09.3 | Unit | Rencana memenuhi aturan lolos | – | SD, P1, P2; IP 3,0 | `validate()` | Lolos, 10 SKS | Sesuai expected | Pass | – | `StudyPlanValidatorTest::test_rencana_yang_memenuhi_aturan_lolos` |
| TC-ADV-PLAN-08 | Halaman rencana · ADV-F-04 | System | Halaman hanya untuk mahasiswa | P2 | GET `/advisor/rencana-studi` | Mahasiswa, dosen | Mahasiswa 200 + "Rencana studi"; dosen 403 | Sesuai expected | Pass | – | `StudyPlanFlowTest::test_halaman_rencana_studi_hanya_untuk_mahasiswa` |
| TC-ADV-PLAN-09 | Autosave · ADV-AC-08.1 | Integration | Setiap perubahan pilihan tersimpan | P2 | CIF61801, CIF61554 | Ubah `selected` | Event `draft-saved`, "Draf tersimpan otomatis"; status Draf, `draft_saved_at` terisi, semester target 10 | Sesuai expected | Pass | – | `StudyPlanFlowTest::test_setiap_perubahan_pilihan_tersimpan_otomatis` |
| TC-ADV-PLAN-10 | Validasi di halaman · ADV-AC-09.1 | Integration | Melebihi batas tidak bisa diajukan | P2 | 9 MK (30 SKS) | Pilih lalu ajukan | "Total 30 SKS melebihi batas 24 SKS"; "Rencana studi masih melanggar aturan."; status tetap Draf | Sesuai expected | Pass | – | `StudyPlanFlowTest::test_melebihi_batas_sks_ditandai_dan_tidak_bisa_diajukan` |
| TC-ADV-PLAN-11 | Pengajuan · ADV-AC-09.3 | Integration | Rencana valid diajukan, Dosen PA dinotifikasi | P2 | CIF61801, CIF61554, CIF61753 | Ajukan | Status Diajukan, `submitted_at`; notifikasi "Rencana studi menunggu tinjauan" ke Dosen PA; audit `rencana_studi.diajukan` | Sesuai expected | Pass | – | `StudyPlanFlowTest::test_rencana_valid_diajukan_dan_dosen_pa_diberi_notifikasi` |
| TC-ADV-PLAN-12 | Pengajuan · ADV-F-04 | Integration | Rencana diajukan terkunci | Rencana CIF61801 diajukan | Tambah CIF61554 | Set `selected` | "Rencana studi sudah diajukan dan tidak dapat diubah."; pilihan tetap CIF61801 | Sesuai expected | Pass | – | `StudyPlanFlowTest::test_rencana_yang_sudah_diajukan_tidak_bisa_diubah` |
| TC-ADV-PLAN-13 | Draf luring · ADV-AC-08.2 | Integration | Draf lokal dipulihkan saat online | P2 | Draf lokal CIF61801, CIF61755 | `restoreDraft()` | Pesan "Koneksi pulih…"; draf server = draf lokal | Sesuai expected | Pass | – | `StudyPlanFlowTest::test_draf_dari_perangkat_dipulihkan_setelah_koneksi_kembali` |
| TC-ADV-PLAN-14 | Draf lintas perangkat · ADV-AC-08.3 | Integration | Draf tersedia dari perangkat lain | P2 | CIF61801 | Simpan di sesi 1, buka sesi 2 | Sesi 2 memuat CIF61801 | Sesuai expected | Pass | – | `StudyPlanFlowTest::test_draf_tersedia_dari_perangkat_lain` |

## 5. Dosen PA (bimbingan)

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-SUP-01 | Bimbingan · ADV-AC-01.2 | System | Dosen PA hanya melihat mahasiswa bimbingannya | P2 + dosen lain | GET `/advisor/bimbingan` | Dosen PA vs dosen lain | Rani tampil hanya untuk Dosen PA | Sesuai expected | Pass | – | `SupervisionTest::test_dosen_pa_hanya_melihat_mahasiswa_bimbingannya` |
| TC-ADV-SUP-02 | Bimbingan · ADV-AC-05.1, 05.4 | System | Profil bimbingan tampil, akses dicatat | P2 | GET `/advisor/bimbingan/{id}` | Buka profil | 200 + "125 dari 144" + audit `akses_data_akademik` | Sesuai expected | Pass | – | `SupervisionTest::test_profil_mahasiswa_bimbingan_tampil_dan_akses_dicatat` |
| TC-ADV-SUP-03 | Bimbingan · ADV-AC-05.3, 05.4 | System | Dosen bukan pembimbing ditolak dan dicatat | P2 + dosen lain | GET profil Rani | Dosen lain | 403 + audit `akses_ditolak` | Sesuai expected | Pass | – | `SupervisionTest::test_dosen_bukan_pembimbing_ditolak_dan_dicatat` |
| TC-ADV-SUP-04 | Bimbingan · akses peran | System | Mahasiswa tidak bisa membuka halaman Dosen PA | P2 | GET profil (Rani) | Buka | 403 | Sesuai expected | Pass | – | `SupervisionTest::test_mahasiswa_tidak_bisa_membuka_halaman_dosen_pa` |
| TC-ADV-SUP-05 | Tinjauan rencana · ADV-AC-05.2 | Integration | Dosen PA menyetujui, mahasiswa dinotifikasi | Rencana diajukan | Catatan opsional | Klik "Setujui rencana" | Status Disetujui + `reviewed_by` + notifikasi | Sesuai expected | Pass | – | `SupervisionTest::test_dosen_pa_menyetujui_rencana_dan_mahasiswa_diberi_notifikasi` |
| TC-ADV-SUP-06 | Tinjauan rencana · ADV-AC-05.2 | Integration | Minta revisi wajib catatan | Rencana diajukan | Catatan kosong lalu diisi | Klik "Minta revisi" dua kali | Ditolak tanpa catatan; berhasil dengan catatan; mahasiswa melihat catatan dan bisa mengubah | Sesuai expected | Pass | – | `SupervisionTest::test_minta_revisi_wajib_dengan_catatan` |

## 6. Parameter regulasi

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-REG-01 | Regulasi · ADV-F-13 | System | Staf Akademik membuka halaman | P1 + Staf Akademik | GET `/advisor/regulasi` | Buka | 200 + "Parameter regulasi" + "Berlaku" | Sesuai expected | Pass | – | `RegulationPageTest::test_staf_akademik_membuka_halaman_regulasi` |
| TC-ADV-REG-02 | Regulasi · ADV-AC-07.4 | System | Peran lain ditolak | P1 | GET `/advisor/regulasi` | mahasiswa, dosen, staf_ult | 403 | Sesuai expected | Pass | – | `RegulationPageTest::test_peran_lain_ditolak` (3 data set) |
| TC-ADV-REG-03 | Regulasi · ADV-AC-07.1, 07.2 | Integration | Aturan bertanggal mendatang tidak mengubah aturan berlaku | P1 + Staf Akademik | Batas IP ≥ 3,0: 22 SKS, mulai hari ini + 1 bulan | Simpan versi | Tanpa error, label Terjadwal; hari ini tetap 24 (07.2); pada tanggal itu 22 (07.1) | Sesuai expected | Pass | – | `RegulationPageTest::test_aturan_bertanggal_mendatang_tidak_mengubah_aturan_yang_berlaku` |
| TC-ADV-REG-04 | Regulasi · ADV-AC-07.3 | Integration | Perubahan dicatat nilai lama dan baru | P1 + Staf Akademik | Target SKS 20 | Simpan | Audit `regulasi.diubah`: lama 18, baru 20 | Sesuai expected | Pass | – | `RegulationPageTest::test_perubahan_dicatat_dengan_nilai_lama_dan_baru` |
| TC-ADV-REG-05 | Regulasi · ADV-F-13 | Integration | Masukan tidak valid ditolak | P1 + Staf Akademik | IP minimal 5, batas SKS 0 | Simpan | Error pada kedua field | Sesuai expected | Pass | – | `RegulationPageTest::test_masukan_tidak_valid_ditolak` |
| TC-ADV-REG-06 | Regulasi · ADV-AC-07.1, 07.2 | Unit | Aturan lama berlaku sebelum tanggal aturan baru | 18 SKS mulai 2020-08-01, 20 SKS mulai 2027-02-01 | Tanggal 2026-11-28 dan 2027-02-01 | `RegulationService::value` | 18, lalu 20 | Sesuai expected | Pass | – | `RegulationServiceTest::test_aturan_lama_berlaku_sebelum_tanggal_aturan_baru` |
| TC-ADV-REG-07 | Regulasi · ADV-AC-07.2 | Unit | Aturan yang sudah berakhir tidak dipakai | Versi 2020-01-01 s.d. 2021-12-31 | Tanggal 2026-01-01, nilai bawaan | `value()` | Mengembalikan nilai bawaan | Sesuai expected | Pass | – | `RegulationServiceTest::test_aturan_yang_sudah_berakhir_tidak_dipakai` |
| TC-ADV-REG-08 | Regulasi · tampilan (retest DEF-ADV-001, 002) | System | Input berborder dan riwayat terbaca | P5 | Login Hendra (6) | GET `/advisor/regulasi`, hitung `<input>` dan cari teks | 13/13 input memiliki `border border-line`; riwayat "IP ≥ 3,00: 24 SKS"; tidak ada JSON di teks yang tampil | Sesuai expected (satu `min_ip` hanya di atribut `wire:snapshot`, bukan teks tampil) | Pass | DEF-ADV-001, DEF-ADV-002 | Uji manual `curl` 28-11-2026; tes regresi otomatis di TC-ADV-REG-09 dan TC-ADV-REG-10 |
| TC-ADV-REG-09 | Regulasi · regresi DEF-ADV-001 | System | Semua kolom isian berborder | P1 + Staf Akademik; Dosen PA + Rani dengan rencana Diajukan | GET `/advisor/regulasi`; GET `/advisor/bimbingan/{Rani}` | Periksa setiap `input`/`select`/`textarea` (kecuali hidden/checkbox/radio/file) | Semuanya berkelas `border border-line`, termasuk textarea `#note` Dosen PA | Sesuai expected | Pass | DEF-ADV-001 | `RegulationPageTest::test_def_adv_001_semua_kolom_isian_memiliki_border` |
| TC-ADV-REG-10 | Regulasi · regresi DEF-ADV-002 | System | Riwayat versi tidak tampil sebagai JSON | P1 + Staf Akademik | GET `/advisor/regulasi` | Periksa teks terlihat (tanpa tag, skrip, atribut) | Tiga kalimat riwayat tampil; tidak ada `min_ip`, `max_credits`, `ip_semester_min`, `sks_tertinggal`, `{"`, `[{` | Sesuai expected | Pass | DEF-ADV-002 | `RegulationPageTest::test_def_adv_002_riwayat_versi_tidak_tampil_sebagai_json` |

## 7. Portofolio dan verifikasi Staf ULT

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-PF-01 | Unggah · ADV-AC-06.1 | Integration | Unggah PDF lewat modal → Menunggu, masuk antrean, SKM tetap | P4 | Sertifikat, 15 poin, PDF 300 KB | Isi modal, Unggah | Status Menunggu; berkas di `advisor/portofolio/{profil}/`; SKM tetap 60; audit `portofolio.diunggah`; tampil di antrean ULT; event `portfolio-uploaded` | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_1_mahasiswa_mengunggah_lewat_modal_dan_masuk_antrean_tanpa_menambah_skm` |
| TC-ADV-PF-02 | Unggah · ADV-AC-06.1 | Integration | JPG dan PNG diterima | P4 | Gambar 1×1 asli | Unggah dua kali | Tersimpan dengan MIME `image/jpeg`, `image/png` | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_1_jpg_dan_png_diterima` |
| TC-ADV-PF-03 | Unggah · ADV-AC-06.1 (nilai batas) | Integration | Tepat 5 MB diterima | P4 | PDF 5120 KB | Unggah | Tersimpan, `file_size` 5 242 880 | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_1_berkas_tepat_5_mb_diterima` |
| TC-ADV-PF-04 | Validasi · ADV-AC-06.2 | Integration | Format lain ditolak dengan pesan dua batas | P4 | `.docx` | Pilih berkas | Error `mimes` + "Berkas harus PDF, JPG, atau PNG dan maksimal 5 MB." | Sesuai expected | Pass | DEF-ADV-006 | `PortfolioTest::test_ac_06_2_format_selain_pdf_jpg_png_ditolak_dengan_pesan_format_dan_ukuran` |
| TC-ADV-PF-05 | Validasi · ADV-AC-06.2 (nilai batas) | Integration | 5 MB + 1 KB ditolak dengan pesan dua batas | P4 | PDF 5121 KB | Pilih berkas | Error `max` + pesan dua batas | Sesuai expected | Pass | DEF-ADV-006 | `PortfolioTest::test_ac_06_2_berkas_lebih_dari_5_mb_ditolak_dengan_pesan_format_dan_ukuran` |
| TC-ADV-PF-06 | Validasi server · ADV-AC-06.2 | Integration | Berkas hanya diganti ekstensinya ditolak di server | P4 | Skrip shell bernama `.pdf`; PHP bernama `.png` | Unggah lewat form dan service | Ditolak dengan pesan dua batas; tidak ada baris/berkas baru | Sesuai expected | Pass | DEF-ADV-008 | `PortfolioTest::test_ac_06_2_berkas_yang_hanya_diganti_ekstensinya_ditolak_di_server` |
| TC-ADV-PF-07 | Validasi server · ADV-AC-06.2 | Integration | Ekstensi simpan mengikuti isi | P4 | PDF bernama `Sertifikat.PNG` | Unggah | MIME `application/pdf`, path `.pdf.enc` | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_2_ekstensi_simpan_mengikuti_isi_bukan_nama` |
| TC-ADV-PF-08 | Validasi form · ADV-F-08 | Integration | Field wajib dan tingkat untuk prestasi | P4 | Prestasi tanpa tingkat, judul, poin, berkas | Unggah | Error per field, tidak ada dokumen baru | Sesuai expected | Pass | – | `PortfolioTest::test_prestasi_wajib_tingkat_dan_field_wajib_divalidasi` |
| TC-ADV-PF-09 | Modal · ADV-F-08 | Integration | Batal mengosongkan form | P4 | Judul setengah jadi | Unggah (gagal), Batal | Form dan error kosong | Sesuai expected | Pass | – | `PortfolioTest::test_batal_mengosongkan_form` |
| TC-ADV-PF-10 | Verifikasi · ADV-AC-06.3 | Integration | Staf ULT menyetujui | P4 + dokumen Menunggu | Poin 15 | Tinjau, Setujui | Terverifikasi, `verified_by`; SKM 75; notifikasi Portal; audit `portofolio.diverifikasi` | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_3_staf_ult_menyetujui_dan_skm_bertambah_serta_notifikasi` |
| TC-ADV-PF-11 | Verifikasi · ADV-AC-06.3 | Integration | Koreksi poin saat menyetujui | P4 + usulan 40 | Poin 20 | Tinjau, ubah poin, Setujui | `skm_points` 20, usulan 40 tersimpan; audit lama 40 → baru 20; mahasiswa melihat keterangan penyesuaian | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_3_staf_ult_dapat_mengoreksi_poin_saat_menyetujui` |
| TC-ADV-PF-12 | Verifikasi · ADV-AC-06.3 | Integration | Penolakan wajib alasan | P4 + dokumen Menunggu | Alasan spasi | Tolak | "Alasan penolakan wajib diisi."; status tetap Menunggu | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_3_penolakan_wajib_alasan` |
| TC-ADV-PF-13 | Verifikasi · ADV-AC-06.3 | Integration | Penolakan mengirim notifikasi penting | P4 + dokumen Menunggu | Alasan nama tidak sesuai | Tolak | Ditolak + alasan; SKM tetap 60; `NotificationRequested` level `penting`, `idempotency_key` `advisor:portofolio-diputuskan:{id}`; audit; mahasiswa melihat alasan | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_3_penolakan_dengan_alasan_mengirim_notifikasi_penting` |
| TC-ADV-PF-14 | Verifikasi · ADV-AC-06.3 | Integration | Persetujuan mengirim notifikasi info | P4 + dokumen Menunggu | – | `approve()` | `NotificationRequested` level `info` + `idempotency_key` | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_3_persetujuan_mengirim_notifikasi_info_dengan_idempotency_key` |
| TC-ADV-PF-15 | Verifikasi · ADV-AC-06.3 | Integration | Dokumen yang sudah diputuskan tidak bisa diputus lagi | Dokumen Terverifikasi | Tolak | `reject()` | `DomainException` | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_3_dokumen_yang_sudah_diputuskan_tidak_bisa_diputuskan_lagi` |
| TC-ADV-PF-16 | Antrean · ADV-F-08 | Integration | Urutan tertua dulu dan saringan status | P4 + dokumen baru | Status Terverifikasi / tidak valid | Ganti saringan | Urutan benar; saringan bekerja; status tidak valid kembali ke Menunggu | Sesuai expected | Pass | – | `PortfolioTest::test_antrean_menampilkan_menunggu_tertua_lebih_dulu_dan_bisa_disaring` |
| TC-ADV-PF-17 | Akses · ADV-AC-06.3 | System | Hak akses halaman portofolio dan antrean | P4 | GET dua halaman | Per peran | Mahasiswa: portofolio 200, antrean 403; ULT: antrean 200, portofolio 403; dosen, staf akademik, admin portal: antrean 403 | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_3_hak_akses_halaman_portofolio` |
| TC-ADV-PF-18 | Dasbor · ADV-AC-06.4 (regresi) | System | Hanya Terverifikasi dihitung di halaman dasbor | P4 + dua dokumen Menunggu (30, 15) | Tolak 30, setujui 15 | GET `/advisor` setiap langkah | 60 → 60 → "75 dari 100 poin" | Sesuai expected | Pass | – | `PortfolioTest::test_ac_06_4_dasbor_hanya_menghitung_dokumen_terverifikasi`; `ProgressDashboardTest::test_dokumen_belum_diverifikasi_tidak_dihitung_skm` |
| TC-ADV-PF-19 | UI prototipe · ADV-F-08 | System | Kartu Portofolio + badge + modal di dasbor | P4 + dokumen Ditolak | GET `/advisor` | Periksa HTML | Kartu "Portofolio", badge "Menunggu verifikasi"/"Terverifikasi"/"Ditolak", tombol dan modal "Unggah dokumen portofolio" dengan `role="dialog"`, `aria-modal`, `x-trap`, Esc | Sesuai expected | Pass | DEF-ADV-005 | `PortfolioTest::test_dasbor_menampilkan_kartu_portofolio_dengan_badge_dan_modal_unggah` |
| TC-ADV-PF-20 | UI prototipe · ADV-F-08 | Integration | Dasbor memuat ulang setelah unggah | P4 | Event `portfolio-uploaded` | Unggah, kirim event | Dokumen baru tampil di kartu | Sesuai expected | Pass | DEF-ADV-005 | `PortfolioTest::test_dasbor_memuat_ulang_setelah_unggah_dari_modal` |
| TC-ADV-PF-21 | Privasi · ADV-F-01 | System | Mahasiswa hanya melihat dokumennya sendiri | P4 + mahasiswa lain | GET portofolio dan dasbor | Per mahasiswa | Dokumen orang lain tidak tampil | Sesuai expected | Pass | – | `PortfolioTest::test_mahasiswa_hanya_melihat_dokumennya_sendiri` |
| TC-ADV-PF-22 | Keamanan · PLT-NF-05 | Integration | Berkas terenkripsi di disk privat, utuh saat diunduh | P4 | PDF 3 KB | Unggah, baca disk, unduh | Disk `local` = `storage/app/private`; isi disk ≠ asli, tanpa `%PDF`; dekripsi = asli; unduhan identik, `application/pdf`, `nosniff` | Sesuai expected | Pass | DEF-ADV-003 | `PortfolioTest::test_plt_nf_05_berkas_terenkripsi_di_disk_privat_dan_utuh_saat_diunduh` |
| TC-ADV-PF-23 | Keamanan · PLT-NF-05 | System | Unduh hanya pemilik, Dosen PA, Staf ULT | P4 + mahasiswa lain | GET `/advisor/portofolio/{id}/berkas` | Per pengguna | Pemilik, Dosen PA, ULT 200 (Dosen PA/ULT diaudit); mahasiswa lain, dosen lain, staf akademik, admin portal, admin fasilitas 403 | Sesuai expected | Pass | DEF-ADV-004 | `PortfolioTest::test_plt_nf_05_berkas_hanya_dibuka_pemilik_dosen_pa_dan_staf_ult` |
| TC-ADV-PF-24 | Keamanan · PLT-NF-05 | System | Dosen PA melihat daftar portofolio + tautan unduh | P4 + dokumen | GET `/advisor/bimbingan/{id}` | Dosen PA | Judul, kategori, "15 poin SKM", badge, URL berkas | Sesuai expected | Pass | DEF-ADV-004 | `PortfolioTest::test_plt_nf_05_dosen_pa_melihat_daftar_portofolio_dan_tautan_unduh` |
| TC-ADV-PF-25 | Keamanan · PLT-NF-05 | System | Nama berkas di `Content-Disposition` aman | P4 | Nama berisi `"`, CR/LF, `X-Injected:`, `;`, `%`, `.exe`; dan `../../etc/passwd.pdf` | Unggah, unduh | Tanpa CR/LF, kutip, `.exe`; tanpa header `X-Injected`; ekstensi `.pdf`; `filename*` UTF-8; traversal menjadi `passwd.pdf` | Sesuai expected | Pass | – | `PortfolioTest::test_plt_nf_05_nama_berkas_di_content_disposition_aman` |
| TC-ADV-PF-26 | Keamanan · PLT-NF-05 | Unit | Nama kosong / non-ASCII | – | `"""`; `Sertifikat Ünïcode 日本.jpg` | `PortfolioFileController::disposition` | `portofolio-7.png`; cadangan ASCII + `filename*` | Sesuai expected | Pass | – | `PortfolioTest::test_nama_berkas_kosong_atau_non_ascii_tetap_menghasilkan_header_valid` |
| TC-ADV-PF-27 | Ketahanan · PLT-NF-05 | System | Dokumen tanpa berkas | P4 (dokumen seeder) | GET berkas | Staf ULT | 404 | Sesuai expected | Pass | – | `PortfolioTest::test_berkas_tidak_ada_menghasilkan_404` |
| TC-ADV-PF-29 | UI · regresi DEF-ADV-011 | System | Overlay modal di-teleport ke `<body>` | P4 | GET `/advisor` (Rani) | Periksa HTML | `<template x-teleport="body">` membungkus overlay + `role="dialog"`; tombol pemicu di luar teleport | Sesuai expected | Pass | DEF-ADV-011 | `PortfolioTest::test_def_adv_011_modal_unggah_di_teleport_ke_body` (markup saja; posisi visual di TC-ADV-UAT-08) |
| TC-ADV-PF-28 | Ketahanan · PLT-NF-05 | System | Berkas tidak bisa didekripsi (mis. APP_KEY berubah) | P4 + isi disk ditimpa | GET berkas | Pemilik | 404, error dicatat | Sesuai expected | Pass | – | `PortfolioTest::test_berkas_yang_tidak_bisa_didekripsi_menghasilkan_404` |

## 8. Uji sistem manual pada aplikasi berjalan

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-SYS-01 | Portofolio · akses halaman | System | Halaman dan menu sesuai peran | P5 | Rani, Dewi, Budi | Login SSO dummy, GET `/advisor/portofolio`, `/advisor/verifikasi-portofolio`, `/advisor` | Rani: portofolio 200, antrean 403, menu Portofolio; Dewi: antrean 200, portofolio 403, menu Verifikasi; Budi: antrean 403 | Sesuai expected | Pass | – | Uji manual `curl` 28-11-2026 |
| TC-ADV-SYS-02 | Portofolio · enkripsi dan unduh | System | Enkripsi dengan APP_KEY dan disk asli | P5 | PDF uji diunggah via `PortfolioService` sebagai `www-data` | Periksa isi disk; unduh sebagai 1, 2, 5, 6, 3 | Isi disk tanpa `%PDF`; 1/2/5: 200, isi diawali `%PDF-1.4`, nama berkas aman; 6/3: 403; audit `berkas_dibuka` untuk 2 dan 5 | Sesuai expected (dokumen uji dihapus sesudahnya) | Pass | – | Uji manual `tinker` + `curl` 28-11-2026 |
| TC-ADV-SYS-03 | Portofolio · berkas dibuat proses CLI root | System | Folder dibuat root tidak terbaca web | P5 | PDF uji diunggah via `tinker` sebagai root | Unduh sebagai pemilik | 200 | 404 untuk pemilik, Dosen PA, dan ULT (folder `0700` milik root) | Fail | DEF-ADV-007 | Uji manual `tinker` + `curl` 28-11-2026 |
| TC-ADV-SYS-04 | Dasbor · kartu Portofolio | System | Markup kartu dan modal di aplikasi berjalan | P5 | Rani | GET `/advisor` | Kartu Portofolio, badge, judul modal, `x-trap.inert.noscroll`, `aria-haspopup="dialog"` | Sesuai expected | Pass | – | Uji manual `curl` 28-11-2026 |

## 9. Uji browser otomatis C-1 (System)

Dijalankan oleh Claude (sesi chat) dengan Playwright (Chromium) pada 29-11-2026 dengan data
bersih, viewport 1280 px dan 360 px. Hasil keseluruhan yang dilaporkan: **10 Pass, 1 Fail**;
tabel di bawah merangkumnya per kasus uji. Ini uji **System** otomatis, **bukan UAT** oleh pengguna nyata;
awalan ID `TC-ADV-UAT-` dipertahankan agar rujukan lama tetap berlaku.

**Catatan urutan:** putaran pertama C-1 dijalankan **sebelum** perbaikan DEF-ADV-011 (modal
di-teleport ke `<body>`, fokus awal lewat `getElementById`). Setelah perbaikan, Claude mengulang
**seluruh** kasus C-1 (retest, Playwright, 29-11-2026, data bersih): **13/13 Pass**. Kolom
*Actual* mencatat kedua putaran; *Status* adalah hasil putaran terakhir.

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-UAT-06 | Dasbor · tata letak (retest DEF-ADV-010) | System | Kartu "Sisa syarat kelulusan" tidak meregang | P5 data bersih, 1280 px | Login Rani | Buka `/advisor`, ukur jarak bawah isi kartu | Tinggi kartu mengikuti isi; tidak ada ruang kosong besar | Jarak bawah kartu 16 px. Retest setelah teleport: tetap Pass | Pass | DEF-ADV-010 | Uji browser otomatis (Playwright, Chromium) oleh Claude, 29-11-2026 + screenshot |
| TC-ADV-UAT-02 | Portofolio · aksesibilitas modal (ADV-F-08, WCAG 2.1.2, 2.4.3) | System | Fokus modal dengan keyboard | P5 data bersih | Tab, Shift+Tab, Esc | Buka modal, Tab/Shift+Tab berulang, Esc | Fokus awal di field pertama; fokus tertahan di dialog; Esc menutup; fokus kembali ke "Unggah dokumen" | Fokus awal `#pf-title`; Tab/Shift+Tab 15/15 di dalam dialog; Esc menutup dan fokus kembali ke tombol (putaran 1, sebelum perbaikan DEF-ADV-011). Ulang setelah teleport: lihat TC-ADV-UAT-08, Pass | Pass | – | Uji browser otomatis (Playwright, Chromium) oleh Claude, 29-11-2026 + screenshot |
| TC-ADV-UAT-01 | Portofolio · unggah via peramban (ADV-AC-06.1) | System | Unggah PDF lewat endpoint unggah sementara Livewire | P5 data bersih | PDF | Dasbor → Unggah dokumen → isi → Unggah | Dokumen tampil "Menunggu verifikasi"; SKM tetap 60 | Badge "Menunggu verifikasi", SKM tetap 60. Retest setelah teleport: tetap Pass | Pass | – | Uji browser otomatis (Playwright, Chromium) oleh Claude, 29-11-2026 + screenshot |
| TC-ADV-UAT-05 | Portofolio · alur Staf ULT (ADV-AC-06.3, 06.4) | System | Dewi menolak dan menyetujui, Rani menerima notifikasi | Sesudah UAT-01 | Tolak tanpa alasan; tolak dengan alasan; setujui "Pengurus Himpunan Mahasiswa Informatika" (10 poin) | Login Dewi, putuskan; login Rani, cek dasbor dan notifikasi | Tolak tanpa alasan ditolak; SKM Rani 70; notifikasi penolakan beserta alasan | Tolak tanpa alasan ditolak; SKM Rani 70; notifikasi penolakan + alasan muncul. Retest setelah teleport: tetap Pass | Pass | – | Uji browser otomatis (Playwright, Chromium) oleh Claude, 29-11-2026 + screenshot |
| TC-ADV-UAT-07 | Portofolio · unduh Dosen PA (PLT-NF-05) | System | Dosen PA mengunduh portofolio Rani; Staf Akademik ditolak | Sesudah UAT-01 | Login Budi; login Hendra | Buka tautan Unduh di detail bimbingan; buka URL berkas sebagai Hendra | Budi: 200, isi identik, `application/pdf`; Hendra: 403 | Budi: HTTP 200, isi identik, `application/pdf`; Hendra: 403. Retest setelah teleport: tetap Pass | Pass | – | Uji browser otomatis (Playwright, Chromium) oleh Claude, 29-11-2026 + screenshot |
| TC-ADV-UAT-04 | Portofolio · tata letak 360 px | System | Dasbor dan modal di 360 px tanpa scroll horizontal, tombol bisa diketuk | P5 data bersih, 360 px | Login Rani | Buka dasbor, buka modal, periksa tombol Batal/Unggah | Tanpa scroll horizontal; tombol Batal/Unggah terlihat dan bisa diketuk | Putaran 1: tombol Batal/Unggah tertutup bottom navigation; `elementFromPoint` di tengah tombol Unggah = ikon nav (**Fail**, DEF-ADV-011). Retest setelah teleport: `elementFromPoint` = tombol Unggah di dalam dialog; unggah sungguhan dari 360 px berhasil (modal tertutup, dokumen muncul) | Pass (retest) | DEF-ADV-011 | Uji browser otomatis (Playwright, Chromium) oleh Claude, 29-11-2026 + screenshot (putaran 1 dan retest) |
| TC-ADV-UAT-08 | Portofolio · retest DEF-ADV-011 | System | Tombol modal di atas bottom navigation setelah teleport | Sesudah perbaikan DEF-ADV-011, 360 px | Login Rani | Buka modal; `elementFromPoint` di tengah Unggah; unggah PDF; ulangi UAT-02 | Titik tengah tombol = tombol Unggah; unggah berhasil; fokus, Tab, Esc tetap seperti UAT-02 | `elementFromPoint` = tombol Unggah; unggah dari 360 px berhasil; fokus awal `#pf-title`; Tab/Shift+Tab 15/15 di dalam dialog; Esc menutup dan fokus kembali ke tombol | Pass | DEF-ADV-011 | Uji browser otomatis (Playwright, Chromium) oleh Claude, 29-11-2026 + screenshot |
| TC-ADV-UAT-03 | Portofolio · pembaca layar | System | Pengumuman dialog dan error | P5, NVDA/VoiceOver | – | Buka modal, picu error | Dialog diumumkan dengan judul; error `role="alert"` dibacakan | – | Not Run | – | – |

## 10. UAT oleh pengguna nyata (rencana F.6 Phase 1)

Belum dijalankan. UAT dilakukan oleh perwakilan pengguna sesuai rencana F.6 Phase 1, bukan oleh
pengembang atau Claude.

| Test ID | Modul/Fitur | Level | Skenario | Prekondisi | Input | Langkah | Expected | Actual | Status | Defect ID | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|---|
| TC-ADV-UATU-01 | Portofolio · mahasiswa | UAT | Mahasiswa mengunggah dokumen dan memantau status dari HP dan laptop | Aplikasi demo, akun mahasiswa | Dokumen milik peserta (atau contoh) | Sesuai skenario F.6 | Unggah berhasil; status dan alasan penolakan dipahami peserta | – | Not Run | – | – |
| TC-ADV-UATU-02 | Portofolio · Staf ULT | UAT | Staf ULT memeriksa antrean, membuka berkas, menyetujui/menolak | Aplikasi demo, akun Staf ULT | Antrean berisi dokumen | Sesuai skenario F.6 | Keputusan dapat diambil tanpa bantuan; alasan penolakan tersampaikan | – | Not Run | – | – |
| TC-ADV-UATU-03 | Portofolio · Dosen PA | UAT | Dosen PA melihat portofolio mahasiswa bimbingan dan mengunduh berkas | Aplikasi demo, akun Dosen PA | – | Sesuai skenario F.6 | Daftar dan berkas dapat diakses; mahasiswa non-bimbingan tidak terlihat | – | Not Run | – | – |
