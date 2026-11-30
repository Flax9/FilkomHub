# Software quality evaluation FilkomHub (ISO/IEC 25010)

Project Phase 2, deliverable 7. **Final** 30 November 2026, disusun dari hasil pengujian yang benar-benar
dijalankan pada ketiga modul dan deployment. Sumber rinci:

| Modul | Testing report | Bukti |
|---|---|---|
| FAC Smart Facility | `docs/fac/testing-report.md` | `docs/fac/bukti-uji/` |
| POR Smart Portal Campus | `app/Modules/Portal/docs/testing-report.md` | `app/Modules/Portal/docs/gambar/` |
| ADV Smart Student Advisor | `app/Modules/Advisor/docs/testing-report.md` | `docs/adv/bukti-uji/` |
| Platform (lintas modul) | `docs/testing-total-main.md`, `TESTING.md` | `docs/bukti-uji-total/` |
| Deployment | `docs/deployment.md` | `_aset/kinerja/server/*.json`, `_aset/deployment/` |

Kode yang dievaluasi: `main` @ `4bbd407` (PR #19; kode aplikasi sama sejak PR #17, `77c7ada`, dan itulah yang dijalankan server), dideploy di
`https://filkomhub.indonesiacentral.cloudapp.azure.com` (Azure VM B2s_v2, 2 vCPU burstable, 8 GiB, Ubuntu 24.04).

## 1. Ringkasan

| Karakteristik ISO/IEC 25010 | FAC | POR | ADV | Kesimpulan |
|---|---|---|---|---|
| Kesesuaian fungsional | 16/16 FR; 48/51 AC Teruji | 39/39 FR; 24/25 AC Pass | 13/13 FR; 43/45 AC Pass | **Baik** |
| Efisiensi kinerja | Server, 300 pengguna: P95 137–148 ms, 0% gagal | Server, 200 pengguna: P95 70–87 ms, 0% gagal; chatbot 384 ms | Server, 100 pengguna: P95 94–103 ms (AI 177 ms); **500 pengguna tidak lulus** (P95 10,2–10,4 s, CPU jenuh) | **Baik, kecuali ADV 500** |
| Kompatibilitas | Integrasi lewat kontrak Core; idempotensi teruji | Notifikasi lintas modul, tautan helpdesk ke FAC | Eskalasi ke Portal, `ai-service` di balik adapter | **Baik** |
| Kegunaan (usability, aksesibilitas) | axe 0 pelanggaran; UAT sintesis U2/U5 | Lighthouse aksesibilitas 100; UAT sintesis U1/U3 | axe 0 pelanggaran; UAT sintesis U4 | **Baik (UAT sintesis)** |
| Keandalan | Nol double booking (konkurensi); notifikasi tahan Portal gagal | Pengiriman ulang email ≤ 3 kali | Fallback AI, auto-save draf | **Baik**; ketersediaan belum diukur |
| Keamanan | 403 tercatat; TLS 1.2/1.3 | RBAC, lampiran tervalidasi | RBAC, berkas portofolio terenkripsi | **Sebagian**: TLS lulus, enkripsi kolom pribadi belum |
| Keterpeliharaan | `ModuleBoundaryTest` hijau; 186 tes | 75 tes; konfigurasi tanpa deploy | Cakupan logika bisnis 96,7% | **Baik**; cakupan FAC/POR belum diukur |
| Portabilitas | Docker Compose yang sama dari laptop ke VM | Sama (satu deployment) | Sama, ditambah `ai-service` | **Baik** |

Total pengujian otomatis di `main` @ `4bbd407` (tes resmi 30 Nov): **577 tes PHPUnit lulus** (3.107 assertion; Core 18, Facility 186, Portal 75, Advisor 298; Pint lulus 341 berkas), **92 pytest** `ai-service`
lulus (2 dilewati), uji antarmuka FAC 112 skenario, 6 skenario E2E lintas modul, uji konkurensi, audit
aksesibilitas ketiga modul.

## 2. Evaluasi per standar platform (PDF Tahap 1 bagian 4.1)

| Standar | Ukuran | Cara ukur | FAC | POR | ADV | Status |
|---|---|---|---|---|---|---|
| PLT-NF-01 Kinerja | P95 ≤ 2 s halaman baca dan transaksi utama | k6 di dalam VM server (pola wajar, jeda 8–24 s) | 300 pengguna P95 137–148 ms, 0% gagal (FAC-NF-02/03) | 200 pengguna P95 70–87 ms, 0% gagal (POR-NF-01) | 100 pengguna P95 94–103 ms, 0% gagal (ADV-NF-01); **500 pengguna P95 10,2–10,4 s, CPU jenuh, beban VM 18,6 (ADV-NF-05)** | **Terpenuhi untuk FAC 300, POR 200, ADV 100; ADV 500 tidak** |
| PLT-NF-02 Ketersediaan | ≥ 99,5% pukul 06.00–22.00 per bulan | Pemantauan uptime | – | – | – | **Belum diukur** (deployment baru 30 Nov) |
| PLT-NF-03 Autentikasi | Sesi SSO wajib; habis setelah 30 menit tidak aktif | Tes fungsional, konfigurasi | Tamu dialihkan ke SSO (FAC-AC-11.1) | Halaman Portal butuh login | Halaman Advisor butuh login | **Terpenuhi** (`SESSION_LIFETIME=30`); SSO masih dummy |
| PLT-NF-04 Otorisasi | 403 dan dicatat | PHPUnit, uji antarmuka | 403 + `access.denied` di audit FAC | 403 per peran | 403 + audit (DEF-ADV-027) | **Terpenuhi** per modul; log 403 lintas modul belum (T-08) |
| PLT-NF-05 Keamanan data | TLS ≥ 1.2; data pribadi dan lampiran terenkripsi saat disimpan | `openssl s_client`, inspeksi | TLS 1.2 dan 1.3 diterima (Verify 0), **TLS 1.1 ditolak** (`tlsv1 alert protocol version`), HTTP dialihkan ke HTTPS (308), sertifikat Let's Encrypt berlaku s.d. 28 Feb 2027 (bukti `_aset/deployment/tls.txt`, `http-redirect.txt`) | Sama (satu deployment) | Berkas portofolio terenkripsi | **Sebagian**: transport lulus; kolom pribadi belum memakai enkripsi aplikasi, foto kerusakan FAC belum terenkripsi |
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
| POR-NF-14 Chatbot | P95 ≤ 3 s | P95 384 ms (median 256 ms; 1 pengguna, 20 pertanyaan, Playwright); belum diukur dengan beban bersamaan | Terpenuhi (tanpa beban bersamaan) |
| ADV-NF-05 Kapasitas | P95 ≤ 2 s; rekomendasi AI ≤ 5 s pada 500 pengguna | Di server (VM 2 vCPU): P95 10,2–10,4 s, AI 19,9 s, 0% gagal, CPU jenuh | **Tidak terpenuhi** pada VM ini |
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
| 500 pengguna Advisor bersamaan (masa KRS) tidak memenuhi target di VM 2 vCPU: P95 10,2–10,4 s, AI 19,9 s, CPU jenuh (beban VM 18,6) | ADV-NF-05 tidak terpenuhi di server (FAC 300, POR 200, ADV 100 terpenuhi) | VM ≥ 4 vCPU non-burstable atau skala horizontal; cache; worker AI terpisah; uji ulang 500 pengguna |
| Chatbot belum diukur dengan beban bersamaan | POR-NF-14 hanya terbukti untuk 1 pengguna | Uji chatbot saat beban Portal berjalan |
| Ketersediaan 99,5% belum bisa diklaim | PLT-NF-02 | Pemantauan uptime (mis. UptimeRobot) selama sebulan |
| Enkripsi data pribadi saat disimpan belum lengkap | PLT-NF-05 sebagian | Cast `encrypted` untuk kolom pribadi; enkripsi foto kerusakan FAC |
| OWASP ZAP belum dijalankan | PLT-NF-07 sebagian | Pemindaian ZAP baseline terhadap deployment |
| Cakupan kode FAC dan POR belum diukur | PLT-NF-09 sebagian | PCOV di image dev (berkas bersama) |
| UAT memakai data sintesis | Kegunaan belum divalidasi pengguna nyata | UAT dengan peserta sesuai PDF F.6 |
| SSO masih dummy; server publik terbuka ke pemilih akun demo | Siapa pun bisa masuk sebagai akun demo (data hanya contoh) | Integrasi SSO UB sungguhan; sementara VM dihentikan setelah presentasi |

## 5. Kesimpulan

FilkomHub memenuhi karakteristik **kesesuaian fungsional, kompatibilitas, keandalan, kegunaan (otomatis dan
simulasi), keterpeliharaan, dan portabilitas** pada tingkat yang baik. **Efisiensi kinerja** terpenuhi di server
untuk FAC 300, POR 200, dan ADV 100 pengguna (P95 ≤ 148 ms, 0% gagal, diukur dari dalam VM); **ADV 500 pengguna (masa
KRS) tidak terpenuhi** pada VM 2 vCPU karena CPU jenuh, dengan rencana VM ≥ 4 vCPU non-burstable atau skala horizontal,
cache, dan worker AI terpisah. **Keamanan** terpenuhi sebagian: HTTPS dengan TLS 1.2/1.3 terverifikasi (TLS 1.1
ditolak), tetapi enkripsi data pribadi dan pemindaian keamanan menjadi pekerjaan refinement. Pengukuran awal dari laptop
(FAC 300 P95 13–33 s) tercemar jaringan dan tidak dipakai (TMN-11). Ketersediaan bulanan belum dapat dinilai karena
deployment baru berjalan.
