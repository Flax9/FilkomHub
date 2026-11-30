# Test plan modul Advisor (ADV)

Proyek FilkomHub · Phase 2 Langkah 2 · pemilik modul: ADV (Rahmattun Illaihiyah) · 29 November 2026.
Kasus uji: [test-cases.md](test-cases.md) · hasil: [testing-report.md](testing-report.md) · defect:
[defect-log.md](defect-log.md).

## 1. Ruang lingkup

**Diuji:** 13 FR ADV (Bagian B bab 3) dan 45 AC ADV (Bagian C, US-01 s.d. US-11), ditambah `ai-service`
(Model A risiko studi `risk-a-v2`, Model B jalur karier `career-b-v2`, fallback aturan).

| Area | FR | AC |
|---|---|---|
| Akses data milik sendiri, Dosen PA hanya bimbingan | F-01 | 01.x, 05.3, 05.4 |
| Sinkron data akademik harian | F-02 | 02.x |
| Dasbor kemajuan studi | F-03 | 02.x |
| Rencana studi + validasi regulasi + draf otomatis | F-04 | 04.x, 08.x, 09.x |
| Rekomendasi jalur, skill gap, MK pilihan, penilaian | F-05, F-06 | 03.x |
| Eskalasi ke Dosen PA atau tiket helpdesk POR | F-07 | 10.1 s.d. 10.4 |
| Ringkasan studi PDF berlabel dokumen tidak resmi | F-11 | 04.1 s.d. 04.4 |
| Portofolio dan verifikasi Staf ULT | F-08 | 06.x |
| Audit trail | F-09 | 05.4, 07.x |
| Notifikasi ke Portal | F-10 | 05.2, 06.4, 10.x, 11.x |
| Early warning | F-12 | 11.1 s.d. 11.4 |
| Parameter regulasi | F-13 | 07.x |
| Profil bimbingan untuk Dosen PA (skill gap, rencana) | F-04, F-05 | 05.1, 05.2 |

**Tidak diuji, beserta alasan:**

| Butir | Alasan |
|---|---|
| Ketersediaan (ADV-NF-03) dan TLS (bagian ADV-NF-02) | Hanya bisa diukur pada deployment yang dipantau (ketua dev) |
| Uji beban di server | Dijalankan di laptop dengan salinan aplikasi tanpa bind mount; skrip k6 siap untuk server |
| Pembaca layar sungguhan (NVDA/VoiceOver) | Tidak tersedia penguji; diganti pemeriksaan pohon aksesibilitas Chromium + axe-core |
| UAT dengan peserta nyata | Atas izin dosen pengampu diganti **simulasi UAT dengan data sintesis, bukan peserta nyata** (U4) |

## 2. Pendekatan

| Level | Isi | Alat |
|---|---|---|
| Unit | Kalkulator akademik, aturan early warning, validator rencana studi, aturan regulasi, paritas fitur dan aturan Laravel ↔ Python | PHPUnit; pytest |
| Integrasi | Layanan dengan basis data uji, event ke Portal (`NotificationRequested`, `EscalationTicketRequested`), adapter AI dengan HTTP tiruan, penjadwal | PHPUnit (`RefreshDatabase`, `Event::fake`, `Http::fake`) |
| Sistem | Halaman dan aksi Livewire per peran, otorisasi 403, alur lintas modul di aplikasi berjalan, tata letak 360–1920 px | PHPUnit + Livewire testing; Playwright (Chromium) |
| Aksesibilitas | WCAG 2.1 A/AA; pohon aksesibilitas untuk skenario pembaca layar | axe-core 4.10.2 lewat Playwright |
| Model AI | Nested cross-validation, baseline, kalibrasi, uji perilaku, uji kewajaran (data sintetis) | pytest, `ai-service/train.py` |
| Acceptance | U4 "menyebutkan syarat kelulusan yang belum terpenuhi dari dasbor" | Simulasi UAT data sintesis (skrip ketua dev) |
| Kinerja | Dasbor, rencana studi, rekomendasi AI (halaman + lazy load + ai-service) pada 1, 50, 500 pengguna | k6 (`tests/Modules/Advisor/Kinerja/advisor.js`) |
| Cakupan kode | Suite Advisor dengan PCOV | PHPUnit `--coverage-clover` |

Setiap perbaikan defect disertai tes regresi; Pint dan `ModuleBoundaryTest` wajib hijau.

## 3. Lingkungan

Docker Compose lokal: PHP 8.3 + Laravel 12 + Livewire 3, PostgreSQL 16, Redis, `ai-service` (Python 3.12,
FastAPI, scikit-learn). Basis data uji `filkomhub_test` (`RefreshDatabase`); basis data dev diisi
`php artisan migrate:fresh --seed` (akun demo SSO dummy). Uji peramban: Playwright + Chromium terhadap
`http://localhost:8080`, aset hasil `npm run build`.

## 4. Kriteria lulus

1. Seluruh suite PHPUnit dan pytest lulus; Pint bersih.
2. Setiap AC ADV yang diimplementasikan punya minimal satu test case berstatus Pass.
3. Tidak ada defect High berstatus Open.
4. axe-core: 0 pelanggaran WCAG 2.1 A/AA dan tanpa gulir mendatar di 360 px pada halaman ADV.

## 5. NFR yang diukur

| NFR | Ukuran | Cara ukur di Langkah 2 |
|---|---|---|
| ADV-NF-01 Kinerja | Rekomendasi AI ≤ 5 dtk dengan indikator proses; dasbor P95 ≤ 2 dtk | k6 1/50/500 VU; tes fallback saat AI macet < 4,5 dtk dan indikator proses |
| ADV-NF-02 Keamanan | RBAC, 403 untuk akses lain, berkas terenkripsi | Tes matriks peran × halaman/aksi; enkripsi berkas portofolio; TLS di deployment |
| ADV-NF-04 Toleransi kegagalan | Draf tersimpan ≤ 10 dtk dan dipulihkan; data sinkron terakhir saat sistem akademik mati | Tes autosave per perubahan, pemulihan draf, sistem akademik tidak tersedia |
| ADV-NF-05 Skalabilitas | 500 pengguna bersamaan | k6 500 VU (lokal); di server memakai skrip yang sama |
| ADV-NF-06 Audit | Pelaku, waktu, aksi, objek, nilai lama/baru | Tes audit per aksi; inspeksi tabel `advisor.audit_logs` |
| ADV-NF-07 Modifikasi | AI di balik adapter + flag; fitur tetap jalan saat AI mati | Tes AI mati/timeout/galat untuk dasbor, validasi, verifikasi, eskalasi |
| ADV-NF-08 Aksesibilitas | WCAG 2.1 AA; 360–1920 px | axe-core; Playwright 360–1920 px |
| ADV-NF-09 Keterpeliharaan | Regulasi tanpa deploy; tanpa akses tabel modul lain; cakupan ≥ 70% | Tes parameter regulasi bertanggal; `ModuleBoundaryTest`; PCOV |
| ADV-NF-10 Interoperabilitas | Kunci idempotensi; sinkron minimal harian | Tes idempotensi notifikasi; jadwal `advisor:sync-akademik` 02.00 dengan kunci 60 menit |

## 6. Risiko dan keterbatasan

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Model AI dilatih dengan data sintetis | Angka evaluasi tidak mencerminkan mahasiswa nyata | Label "data sintetis" di laporan model; fallback aturan; validasi dengan data nyata sebelum produksi |
| UAT memakai data sintesis | Tidak menangkap kebingungan nyata pengguna | Label "simulasi UAT dengan data sintesis, bukan peserta nyata"; UAT nyata direkomendasikan |
| Uji beban hanya di laptop | Angka bisa berbeda di server | Skrip k6 dijalankan ulang di deployment; konfigurasi worker php-fpm dicatat |
| Belum ada deployment yang dipantau | NF-03 dan TLS tidak terbukti | Dilaporkan "belum diukur" |
| Data akademik dari adapter dummy | Integrasi API akademik asli belum teruji | Adapter di balik kontrak `AcademicRecords` |
| Nomor tiket POR belum dikirim balik ke ADV | ADV-AC-10.2 sebagian (nomor tiket tampil di Portal, ADV menampilkan ID kasus) | Dilaporkan ke POR; usulan kontrak balikan di testing report |
