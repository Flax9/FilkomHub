# Software quality evaluation FilkomHub (ISO/IEC 25010)

Project Phase 2, deliverable 7. **Draf** 30 November 2026, disusun dari hasil pengujian yang benar-benar
dijalankan pada ketiga modul dan deployment. Sumber rinci:

| Modul | Testing report | Bukti |
|---|---|---|
| FAC Smart Facility | `docs/fac/testing-report.md` | `docs/fac/bukti-uji/` |
| POR Smart Portal Campus | `app/Modules/Portal/docs/testing-report.md` | `app/Modules/Portal/docs/gambar/` |
| ADV Smart Student Advisor | `app/Modules/Advisor/docs/testing-report.md` | `docs/adv/bukti-uji/` |
| Platform (lintas modul) | `docs/testing-total-main.md`, `TESTING.md` | `docs/bukti-uji-total/` |
| Deployment | `docs/deployment.md` | `docs/fac/bukti-uji/kinerja-*.json` |

Kode yang dievaluasi: `main` @ `fc551d3` (setelah PR #14 ADV dan #15 P1), dideploy di
`https://filkomhub.indonesiacentral.cloudapp.azure.com` (Azure VM B2s_v2, 2 vCPU burstable, 8 GiB, Ubuntu 24.04).

## 1. Ringkasan

| Karakteristik ISO/IEC 25010 | FAC | POR | ADV | Kesimpulan |
|---|---|---|---|---|
| Kesesuaian fungsional | 16/16 FR; 48/51 AC Teruji | 39/39 FR; 24/25 AC Pass | 13/13 FR; 43/45 AC Pass | **Baik** |
| Efisiensi kinerja | P95 ≤ 0,83 s pada 100 pengguna; **300 pengguna tidak lulus** | Beban 200 pengguna belum diukur di server | 500 VU lulus di laptop dengan 40 worker; di server belum | **Sebagian** |
| Kompatibilitas | Integrasi lewat kontrak Core; idempotensi teruji | Notifikasi lintas modul, tautan helpdesk ke FAC | Eskalasi ke Portal, `ai-service` di balik adapter | **Baik** |
| Kegunaan (usability, aksesibilitas) | axe 0 pelanggaran; UAT sintesis U2/U5 | Lighthouse aksesibilitas 100; UAT sintesis U1/U3 | axe 0 pelanggaran; UAT sintesis U4 | **Baik (UAT sintesis)** |
| Keandalan | Nol double booking (konkurensi); notifikasi tahan Portal gagal | Pengiriman ulang email ≤ 3 kali | Fallback AI, auto-save draf | **Baik**; ketersediaan belum diukur |
| Keamanan | 403 tercatat; TLS 1.2/1.3 | RBAC, lampiran tervalidasi | RBAC, berkas portofolio terenkripsi | **Sebagian**: TLS lulus, enkripsi kolom pribadi belum |
| Keterpeliharaan | `ModuleBoundaryTest` hijau; 183 tes | 75 tes; konfigurasi tanpa deploy | Cakupan logika bisnis 96,7% | **Baik**; cakupan FAC/POR belum diukur |
| Portabilitas | Docker Compose yang sama dari laptop ke VM | Sama (satu deployment) | Sama, ditambah `ai-service` | **Baik** |

Total pengujian otomatis di `main`: **572 tes PHPUnit lulus** (3.090 assertion), **92 pytest** `ai-service`
lulus (2 dilewati), uji antarmuka FAC 112 skenario, 6 skenario E2E lintas modul, uji konkurensi, audit
aksesibilitas ketiga modul.

## 2. Evaluasi per standar platform (PDF Tahap 1 bagian 4.1)

| Standar | Ukuran | Cara ukur | FAC | POR | ADV | Status |
|---|---|---|---|---|---|---|
| PLT-NF-01 Kinerja | P95 ≤ 2 s halaman baca dan transaksi utama | k6 | Server: 100 pengguna P95 0,69–0,83 s, 0% gagal; 300 pengguna P95 13–33 s (FAC-NF-02/03) | Belum diukur di server (POR-NF-01, 200 pengguna) | Laptop: 500 VU P95 0,89–1,75 s dengan 40 worker (ADV-NF-01/05) | **Sebagian** |
| PLT-NF-02 Ketersediaan | ≥ 99,5% pukul 06.00–22.00 per bulan | Pemantauan uptime | – | – | – | **Belum diukur** (deployment baru 30 Nov) |
| PLT-NF-03 Autentikasi | Sesi SSO wajib; habis setelah 30 menit tidak aktif | Tes fungsional, konfigurasi | Tamu dialihkan ke SSO (FAC-AC-11.1) | Halaman Portal butuh login | Halaman Advisor butuh login | **Terpenuhi** (`SESSION_LIFETIME=30`); SSO masih dummy |
| PLT-NF-04 Otorisasi | 403 dan dicatat | PHPUnit, uji antarmuka | 403 + `access.denied` di audit FAC | 403 per peran | 403 + audit (DEF-ADV-027) | **Terpenuhi** per modul; log 403 lintas modul belum (T-08) |
| PLT-NF-05 Keamanan data | TLS ≥ 1.2; data pribadi dan lampiran terenkripsi saat disimpan | `openssl s_client`, inspeksi | TLS 1.2/1.3 diterima, **TLS 1.1 ditolak**, sertifikat Let's Encrypt valid | Sama (satu deployment) | Berkas portofolio terenkripsi | **Sebagian**: transport lulus; kolom pribadi belum memakai enkripsi aplikasi, foto kerusakan FAC belum terenkripsi |
| PLT-NF-06 Audit | Pelaku, waktu, aksi, objek; ≥ 1 tahun | PHPUnit, DB-FAC-01 s.d. 07 | Terpenuhi | Terpenuhi | Terpenuhi | **Terpenuhi** (retensi 1 tahun = tanpa penghapusan otomatis) |
| PLT-NF-07 Keamanan masukan | Validasi server; nol injeksi dan XSS | PHPUnit validasi; OWASP ZAP | Validasi server teruji | Validasi + batas lampiran | Validasi + MIME dari isi berkas | **Sebagian**: pemindaian OWASP ZAP belum dijalankan |
| PLT-NF-08 Aksesibilitas | WCAG 2.1 AA; 360–1920 px | axe-core, Lighthouse | 12 halaman × 2 lebar: 0 pelanggaran (setelah DEF-06/07) | Lighthouse aksesibilitas 100 | 10 halaman × 2 lebar: 0 pelanggaran | **Terpenuhi (otomatis)**; pembaca layar manual belum |
| PLT-NF-09 Keterpeliharaan | Tanpa akses tabel modul lain; cakupan logika bisnis ≥ 70% | `ModuleBoundaryTest`, PCOV | Batas modul hijau; cakupan belum diukur | Batas modul hijau; cakupan belum diukur | Cakupan **96,7%** | **Sebagian** |
| PLT-NF-10 Keandalan notifikasi | Kunci idempotensi sama, notifikasi tidak ganda | PHPUnit, uji antarmuka | Teruji (UI-FAC-67) | Unique index + pengecekan kunci | Kunci idempotensi early warning | **Terpenuhi** |

## 3. NFR khusus modul

| NFR | Ukuran | Hasil | Status |
|---|---|---|---|
| FAC-NF-07 Integritas data | Nol double booking pada pengajuan bersamaan | 20 proses bersamaan: 1 disetujui, 19 ditolak; 0 booking disetujui bertumpuk | Terpenuhi |
| FAC-NF-09 Kegunaan | ≤ 3 layar; ≥ 9/10 berhasil ≤ 3 menit; SUS ≥ 70 | 3 layar (UI-FAC-34); UAT sintesis U2 10/10, SUS 74,5 | Terpenuhi pada simulasi |
| FAC-NF-10 Interoperabilitas | Sinkron jadwal ≤ 1 jam; event idempoten | Penjadwal tiap jam; kunci penjadwal pulih ≤ 30 menit (DEF-05) | Terpenuhi |
| POR-NF-11 Kegunaan | ≥ 9/10 berhasil ajukan tiket ≤ 3 menit; SUS ≥ 70 | UAT sintesis U1 10/10, SUS 74,2 | Terpenuhi pada simulasi |
| POR-NF-14 Chatbot | P95 ≤ 3 s | Belum diukur dengan beban | Belum diukur |
| ADV-NF-04 Toleransi kegagalan | Auto-save draf ≤ 10 s | Teruji fungsional | Terpenuhi |
| ADV-NF-07 Kemudahan modifikasi | AI di balik adapter + feature flag; fallback saat AI gagal | Fallback teruji (timeout, galat, AI mati) | Terpenuhi |

## 4. Analisis

### 4.1 Kekuatan

- **Kesesuaian fungsional tinggi**: 68 dari 68 FR terimplementasi; 115 dari 121 AC berstatus Pass/Teruji,
  sisanya sebagian atau bergantung platform.
- **Integritas dan keandalan**: tiga lapis pengaman double booking terbukti pada beban bersamaan; notifikasi
  lintas modul idempoten dan tetap aman saat Portal gagal; Advisor tetap berjalan saat AI mati.
- **Integrasi terjaga**: setiap PR ke `main` diverifikasi ulang (PHPUnit penuh + uji antarmuka FAC), tanpa
  akses tabel lintas modul.
- **Aksesibilitas**: ketiga modul lulus pemeriksaan otomatis WCAG 2.1 AA.

### 4.2 Kelemahan dan rencana perbaikan

| Temuan | Dampak | Rencana |
|---|---|---|
| 300 pengguna bersamaan tidak memenuhi P95 ≤ 2 s di VM 2 vCPU burstable | FAC-NF-03 belum terpenuhi; ADV-NF-05 baru terbukti di laptop | VM non-burstable ≥ 4 vCPU; cache ketersediaan ruang; penyetelan PHP-FPM dan OPcache permanen di image produksi; uji ulang 300/500 pengguna di server |
| Ketersediaan 99,5% belum bisa diklaim | PLT-NF-02 | Pemantauan uptime (mis. UptimeRobot) selama sebulan |
| Enkripsi data pribadi saat disimpan belum lengkap | PLT-NF-05 sebagian | Cast `encrypted` untuk kolom pribadi; enkripsi foto kerusakan FAC |
| OWASP ZAP belum dijalankan | PLT-NF-07 sebagian | Pemindaian ZAP baseline terhadap deployment |
| Cakupan kode FAC dan POR belum diukur | PLT-NF-09 sebagian | PCOV di image dev (berkas bersama) |
| UAT memakai data sintesis | Kegunaan belum divalidasi pengguna nyata | UAT dengan peserta sesuai PDF F.6 |
| SSO masih dummy; server publik terbuka ke pemilih akun demo | Siapa pun bisa masuk sebagai akun demo (data hanya contoh) | Integrasi SSO UB sungguhan; sementara VM dihentikan setelah presentasi |

## 5. Kesimpulan

FilkomHub memenuhi karakteristik **kesesuaian fungsional, kompatibilitas, keandalan, kegunaan (otomatis dan
simulasi), keterpeliharaan, dan portabilitas** pada tingkat yang baik. **Efisiensi kinerja dan keamanan**
terpenuhi sebagian: HTTPS dengan TLS 1.2/1.3 terverifikasi dan kinerja memenuhi target sampai 100 pengguna
bersamaan, tetapi target 300 pengguna, enkripsi data pribadi, dan pemindaian keamanan menjadi pekerjaan
refinement. Ketersediaan bulanan belum dapat dinilai karena deployment baru berjalan.
