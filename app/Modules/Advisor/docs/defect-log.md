# Defect log modul Advisor (ADV)

Proyek FilkomHub · Phase 2 (System Integration & Testing) · pemilik modul: ADV.
Diperbarui 29 November 2026. Kasus uji terkait ada di [test-cases.md](test-cases.md).

## Ketentuan

- **Status**: Open (ditemukan) → Fixed (perbaikan ditulis) → Verified (retest lulus). Defect
  lingkungan yang belum diperbaiki tetap **Open** dengan workaround.
- **Severity** (dampak): High = data/keamanan atau kebutuhan wajib tidak terpenuhi;
  Medium = fungsi utama terganggu untuk sebagian pengguna; Low = kosmetik, pesan, atau
  kesesuaian prototipe.
- **Priority** (urutan penanganan): High / Medium / Low.
- Hasil retest otomatis terakhir dari `docker compose exec app php artisan test` pada 29-11-2026:
  **111 passed** (411 asersi), Advisor 81 passed. (28-11-2026: 108 passed.)
- Uji browser C-1 (Playwright, Chromium) oleh Claude pada 29-11-2026 dengan data bersih:
  putaran 1 10 Pass, 1 Fail (DEF-ADV-011); retest setelah perbaikan 13/13 Pass.

## Ringkasan

| ID | Judul | Severity | Priority | Status |
|---|---|---|---|---|
| DEF-ADV-001 | Input form tanpa border di halaman regulasi dan catatan Dosen PA | Medium | Medium | Verified |
| DEF-ADV-002 | Riwayat versi regulasi tampil sebagai JSON mentah | Low | Medium | Verified |
| DEF-ADV-003 | Berkas portofolio belum terenkripsi saat disimpan | High | High | Verified |
| DEF-ADV-004 | Dosen PA pembimbing ditolak 403 saat mengunduh berkas portofolio | Medium | High | Verified |
| DEF-ADV-005 | UI portofolio belum sesuai prototipe (kartu dasbor dan modal) | Low | Medium | Verified |
| DEF-ADV-006 | Pesan validasi berkas belum menyebut kedua batas | Low | Low | Verified |
| DEF-ADV-007 | Berkas yang dibuat proses CLI root tidak bisa diunduh (404) | Medium | Low | Open |
| DEF-ADV-008 | Service portofolio tidak memeriksa isi berkas | Low | Medium | Verified |
| DEF-ADV-009 | Lingkungan tes tanpa ekstensi GD | Low | Low | Open |
| DEF-ADV-010 | Kartu "Sisa syarat kelulusan" meregang setinggi kolom kanan dasbor | Low | Low | Verified |
| DEF-ADV-011 | Tombol modal unggah tertutup bottom navigation di 360 px | High | High | Verified |
| DEF-ADV-012 | Model A memprediksi Rani (semester 9, kurang 19 SKS) berisiko Rendah | Medium | Medium | Fixed |

## Rincian

| ID | Judul | Modul | Langkah reproduksi | Expected | Actual | Severity | Priority | Status | Root cause | Perbaikan | Hasil retest |
|---|---|---|---|---|---|---|---|---|---|---|---|
| DEF-ADV-001 | Input form tanpa border di halaman regulasi dan catatan Dosen PA | ADV · Parameter regulasi (`regulation.blade.php`), Dosen PA (`supervision-detail.blade.php`) | 1. Login Staf Akademik, buka `/advisor/regulasi`. 2. Login Dosen PA, buka detail mahasiswa dengan rencana Diajukan. 3. Amati kolom isian | Kolom isian punya batas terlihat dan cincin fokus (WCAG 1.4.11) | Input dan textarea tampil tanpa border, sulit dikenali sebagai kolom isian (menurut temuan Sprint B; tidak diamati ulang) | Medium | Medium | Verified | Proyek tidak memakai plugin `@tailwindcss/forms`, sehingga preflight Tailwind menghapus border bawaan elemen form. View Sprint B awalnya tidak memberi kelas border | Kelas eksplisit `rounded-ctl border border-line bg-white … focus:ring-2` pada setiap input/textarea. Diperbaiki pada Sprint B sebelum commit `33e6e9d` (versi sebelum perbaikan tidak ada di git) | Retest 28-11-2026 (TC-ADV-REG-08, manual `curl` sebagai Hendra): 13/13 input di `/advisor/regulasi` memiliki `border border-line`. **Pass**. Tes regresi otomatis 29-11-2026: `RegulationPageTest::test_def_adv_001_semua_kolom_isian_memiliki_border` (setiap `input`/`select`/`textarea` di halaman regulasi dan textarea catatan Dosen PA berkelas `border border-line`) **Pass** |
| DEF-ADV-002 | Riwayat versi regulasi tampil sebagai JSON mentah | ADV · Parameter regulasi (`RegulationAdminService`, `regulation.blade.php`) | 1. Login Staf Akademik. 2. Buka `/advisor/regulasi`. 3. Lihat bagian "Riwayat versi" | Nilai tampil dalam kalimat, mis. "IP ≥ 3,00: 24 SKS · …" | Nilai tampil sebagai JSON mentah, mis. `[{"min_ip":3,"max_credits":24},…]` (menurut temuan Sprint B; contoh disusun dari struktur data) | Low | Medium | Verified | Kolom `value` bertipe `jsonb` ditampilkan langsung hasil encode-nya tanpa format per kunci | `RegulationAdminService::describe()` memformat setiap kunci (batas SKS, target SKS, ambang early warning); JSON hanya sebagai cadangan untuk kunci tak dikenal. Diperbaiki pada Sprint B sebelum commit `33e6e9d` | Retest 28-11-2026 (TC-ADV-REG-08): teks "IP ≥ 3,00: 24 SKS" tampil; tidak ada JSON pada teks yang tampil (satu `min_ip` hanya di atribut `wire:snapshot` Livewire, tidak terlihat pengguna). **Pass**. Tes regresi otomatis 29-11-2026: `RegulationPageTest::test_def_adv_002_riwayat_versi_tidak_tampil_sebagai_json` (ketiga kalimat riwayat tampil; teks terlihat tanpa `min_ip`, `max_credits`, `ip_semester_min`, `sks_tertinggal`, `{"`, `[{`) **Pass** |
| DEF-ADV-003 | Berkas portofolio belum terenkripsi saat disimpan (PLT-NF-05) | ADV · Portofolio (`PortfolioService`, `PortfolioFileController`) | 1. Mahasiswa mengunggah PDF. 2. Buka berkas di `storage/app/private/advisor/portofolio/{profil}/` | Isi berkas di disk terenkripsi; hanya aplikasi yang bisa membacanya | Berkas tersimpan apa adanya (bisa dibaca siapa pun yang punya akses disk/cadangan) | High | High | Verified | Implementasi awal Sprint C memakai `storeAs()` tanpa enkripsi; kebutuhan PLT-NF-05 terlewat. Ditemukan saat audit kesesuaian | Isi berkas dienkripsi `Crypt::encryptString` (AES-256-CBC + MAC, `APP_KEY`), disimpan berakhiran `.enc`; `readFile()` mendekripsi saat unduh; gagal dekripsi → 404 + log. Risiko `APP_KEY` dicatat di HANDOFF.md | Tes otomatis lulus: `PortfolioTest::test_plt_nf_05_berkas_terenkripsi_di_disk_privat_dan_utuh_saat_diunduh`, `test_berkas_yang_tidak_bisa_didekripsi_menghasilkan_404`. Manual TC-ADV-SYS-02: isi disk tanpa `%PDF`, unduhan utuh. **Pass** |
| DEF-ADV-004 | Dosen PA pembimbing ditolak 403 saat mengunduh berkas portofolio (PLT-NF-05c) | ADV · Portofolio (`routes/web.php`, `PortfolioFileController`, detail bimbingan) | 1. Login Dosen PA Rani (Budi). 2. GET `/advisor/portofolio/{id}/berkas` dokumen Rani | 200; akses dicatat di audit | 403 (route hanya `role:mahasiswa,staf_ult`); tidak ada tautan berkas di halaman Dosen PA | Medium | High | Verified | Aturan akses awal hanya mencakup pemilik dan Staf ULT | Route `role:mahasiswa,dosen,staf_ult`; controller mengizinkan dosen bila ada `advisor_assignments` (dosen ↔ pemilik); akses diaudit `portofolio.berkas_dibuka`. Detail bimbingan menampilkan daftar portofolio + tautan Unduh | Tes otomatis lulus: `test_plt_nf_05_berkas_hanya_dibuka_pemilik_dosen_pa_dan_staf_ult` (Dosen PA 200, dosen lain 403), `test_plt_nf_05_dosen_pa_melihat_daftar_portofolio_dan_tautan_unduh`. Manual TC-ADV-SYS-02: Budi 200. **Pass** |
| DEF-ADV-005 | UI portofolio belum sesuai prototipe (kartu dasbor dan modal) | ADV · Dasbor, Portofolio (`dashboard.blade.php`, `portfolio.blade.php`) | 1. Login Rani, buka `/advisor`. 2. Bandingkan dengan `docs/prototype-revisi3/assets/screens/adv.js` | Kartu "Portofolio" di kolom kanan dasbor dengan badge Menunggu/Terverifikasi/Ditolak dan modal "Unggah dokumen portofolio" | Dasbor hanya punya tautan teks; form unggah inline di halaman terpisah; badge Menunggu tanpa teks "verifikasi" | Low | Medium | Verified | Implementasi awal memprioritaskan alur fungsional, belum dicocokkan dengan prototipe | Form dipindahkan ke komponen `PortfolioUploadForm` (tombol + modal Alpine, `x-trap.inert.noscroll`, Esc, fokus kembali ke pemicu); kartu Portofolio di dasbor; `statusLabel()` "Menunggu verifikasi" | Tes otomatis lulus: `test_dasbor_menampilkan_kartu_portofolio_dengan_badge_dan_modal_unggah`, `test_dasbor_memuat_ulang_setelah_unggah_dari_modal`. Manual TC-ADV-SYS-04. **Pass** (markup). Uji keyboard, pembaca layar, dan visual belum dijalankan (TC-ADV-UAT-02..04) |
| DEF-ADV-006 | Pesan validasi berkas belum menyebut kedua batas (ADV-AC-06.2) | ADV · Portofolio (form unggah) | 1. Pilih berkas `.docx` atau PDF 5,1 MB | Pesan menyebut format dan ukuran: "Berkas harus PDF, JPG, atau PNG dan maksimal 5 MB." | Dua pesan terpisah, masing-masing hanya menyebut satu batas | Low | Low | Verified | Pesan dibuat per aturan (`mimes`, `max`), tidak mengikuti teks prototipe | Konstanta `PortfolioDocument::FILE_RULE_MESSAGE` dipakai untuk `file.mimes`, `file.max`, `file.file`, `file.uploaded`, dan penolakan isi di service | Tes otomatis lulus: `test_ac_06_2_format_selain_pdf_jpg_png_ditolak_dengan_pesan_format_dan_ukuran`, `test_ac_06_2_berkas_lebih_dari_5_mb_ditolak_dengan_pesan_format_dan_ukuran`. **Pass** |
| DEF-ADV-007 | Berkas yang dibuat proses CLI root tidak bisa diunduh (404) | ADV · Portofolio / lingkungan Docker (`storage/app/private`) | 1. `docker compose exec app php artisan tinker`, unggah lewat `PortfolioService` (berjalan sebagai root). 2. Unduh sebagai pemilik lewat web | 200 | 404 untuk pemilik, Dosen PA, dan ULT. Folder baru `advisor/portofolio/{id}` dibuat `0700` milik root; php-fpm (`www-data`) tidak bisa membacanya, sehingga `exists()` false | Medium | Low | Open | Disk `local` Laravel membuat folder dengan visibilitas privat `0700`; `docker compose exec` berjalan sebagai root, web sebagai `www-data`. Unggahan lewat web tidak terdampak | Workaround: jalankan proses yang menulis berkas sebagai `www-data` (`docker compose exec -u www-data app …`), dicatat di HANDOFF.md. Selain itu `docker/php/entrypoint.sh` sudah menjalankan `chown -R www-data:www-data storage` setiap container `app` start, jadi restart memulihkan folder yang terlanjur dibuat root. **Usulan perbaikan permanen** (area bersama, commit `chore(core):`, belum dikerjakan; lihat "Usulan perbaikan DEF-ADV-007" di bawah) | TC-ADV-SYS-03: **Fail** (ditemukan). Dengan workaround (`-u www-data`), TC-ADV-SYS-02 **Pass**. Belum diperbaiki permanen |
| DEF-ADV-008 | Service portofolio tidak memeriksa isi berkas | ADV · Portofolio (`PortfolioService::submit`) | 1. Panggil `submit()` dengan berkas teks bernama `palsu.pdf` (mis. dari kode lain atau impor) | Ditolak karena isi bukan PDF/JPG/PNG | Diterima; hanya aturan `mimes` di form Livewire yang memeriksa isi. Ditemukan saat tes: dalam mode tes Livewire memakai MIME dari nama berkas, sehingga berkas palsu lolos | Low | Medium | Verified | Validasi tipe hanya di lapisan form; service mempercayai berkas masukan | Pertahanan berlapis: service membaca byte berkas dan mendeteksi MIME dengan `finfo`, menolak selain `application/pdf`, `image/jpeg`, `image/png`; ekstensi simpan dan `Content-Type` unduhan juga dari isi | Tes otomatis lulus: `test_ac_06_2_berkas_yang_hanya_diganti_ekstensinya_ditolak_di_server`, `test_ac_06_2_ekstensi_simpan_mengikuti_isi_bukan_nama`. **Pass** |
| DEF-ADV-009 | Lingkungan tes tanpa ekstensi GD | Lingkungan Docker (image `app`) | 1. Tes memakai `UploadedFile::fake()->image('x.png')` | Gambar palsu dibuat | `LogicException: GD extension is not installed.` | Low | Low | Open | Image PHP di `docker/` tidak memasang ekstensi GD. Bukan defect aplikasi | Workaround di tes: `createWithContent()` dengan byte PNG/JPEG 1×1 asli. Pemasangan GD = perubahan area bersama `docker/` (`chore(core):`), belum dilakukan | Workaround: `test_ac_06_1_jpg_dan_png_diterima` lulus. Defect lingkungan tetap Open |
| DEF-ADV-010 | Kartu "Sisa syarat kelulusan" meregang setinggi kolom kanan dasbor | ADV · Dasbor (`dashboard.blade.php`) | 1. Login Rani. 2. Buka `/advisor` di peramban dengan lebar 1280 px. 3. Bandingkan tinggi kartu kiri dengan kolom kanan (Ringkasan akademik, Portofolio, IP per semester) | Tinggi kartu mengikuti isinya; tidak ada ruang kosong di bawah isi kartu | Kartu memanjang setinggi kolom kanan sehingga ada ruang kosong besar di bagian bawah. Ditemukan pemilik modul saat uji manual di peramban 1280 px | Low | Low | Verified | Item grid CSS bawaannya `align-items: stretch`, jadi kartu kiri ikut setinggi baris grid. Kolom kanan bertambah tinggi sejak kartu Portofolio ditambahkan (DEF-ADV-005) | Tambah `items-start` pada grid dua kolom dasbor, sesuai prototipe (`grid items-start gap-5`) | Retest 29-11-2026 (TC-ADV-UAT-06, uji browser otomatis Playwright/Chromium oleh Claude, 1280 px): jarak bawah kartu 16 px, tidak ada ruang kosong besar. **Pass** → Verified |
| DEF-ADV-011 | Tombol Batal/Unggah modal "Unggah dokumen portofolio" tertutup bottom navigation di 360 px | ADV · Portofolio (`portfolio-upload-form.blade.php`) | 1. Login Rani. 2. Buka `/advisor` dengan viewport 360 px. 3. Ketuk "Unggah dokumen". 4. Gulir ke bawah modal, cari tombol Batal/Unggah | Tombol Batal dan Unggah terlihat dan bisa diketuk | Tombol tertutup bottom navigation; `document.elementFromPoint` di tengah tombol Unggah mengembalikan ikon nav, sehingga unggah dari HP tidak bisa. Ditemukan lewat uji browser otomatis 360 px oleh Claude (Playwright, Chromium), 29-11-2026 | High | High | Verified | Overlay modal (`fixed`, `z-[70]`) berada di dalam stacking context `div.relative.z-[1]` milik layout bersama; `nav.bottom-nav` (`fixed`, `z-40`) ada di luar context itu, sehingga z-index modal hanya berlaku di dalam `z-[1]` dan kalah dari nav | Overlay dipindah ke `<body>` dengan `@teleport('body')` Livewire (`<template x-teleport="body">`) hanya di `portfolio-upload-form.blade.php`; layout bersama tidak diubah. Tombol pemicu, `x-data`, Esc, dan pengembalian fokus tetap di komponen; fokus awal memakai `getElementById('pf-title')` karena `$refs` tidak dipakai lintas teleport | Tes otomatis 29-11-2026: `PortfolioTest::test_def_adv_011_modal_unggah_di_teleport_ke_body` (markup teleport + tombol pemicu di luar teleport) **Pass**; tes modal lain tetap Pass. Retest browser 29-11-2026 (Playwright, Chromium, oleh Claude, data bersih, 360 px): `elementFromPoint` di tengah tombol Unggah = tombol Unggah di dalam dialog; unggah sungguhan dari 360 px berhasil (modal tertutup, dokumen muncul); fokus awal `#pf-title`, Tab/Shift+Tab 15/15 di dalam dialog, Esc menutup dan fokus kembali (TC-ADV-UAT-04, TC-ADV-UAT-08); seluruh kasus C-1 lain tetap Pass (13/13). **Pass** → Verified |
| DEF-ADV-012 | Model A memprediksi Rani (semester 9, kurang 19 SKS) berisiko Rendah | ADV · Lapisan AI Model A (`ai-service`, `risk-a-v1`/`risk-a-v2`) | 1. Hitung fitur risiko Rani dengan `RiskFeatureExtractor` (DB seeder). 2. `POST /predict/risiko`. 3. Bandingkan dengan definisi label (Rendah = lulus ≤ semester 9) | Sedang: Rani sudah semester 9, kurang 19 SKS, dan semester ini hanya mengambil skripsi (6 SKS), sehingga paling cepat lulus semester 10 | `risk-a-v1`: Rendah 0,88. Ditemukan pada uji kewajaran prediksi data demo oleh Claude (sesi chat), 29-11-2026 | Medium | Medium | Fixed | Hipotesis awal: label didefinisikan dalam semester absolut, tetapi model tidak punya fitur posisi semester. Diagnostik setelah fitur ditambahkan menunjukkan akar yang lebih dalam: (a) di data latih, mahasiswa mirip Rani (smt 9, 120–130 SKS) memang 21/26 Sedang, tetapi kelompok ini hanya 26 dari 3.000 sehingga pohon kedalaman 3 (dipilih CV atas macro-F1) tidak membelah di sana; (b) tidak ada mahasiswa latih smt 9 yang hanya mengambil 6 SKS (semua 15–18 SKS); (c) pohon v2 identik strukturnya dengan v1 dan tidak memakai `semester_selesai`; 11 dari 193 (5,7 %) mahasiswa latih smt ≥ 10 tetap diprediksi Rendah walau secara definisi mustahil | Diterapkan (keputusan pemilik ADV): fitur `semester_selesai` (semester berjalan − 1) di spec Model A (`versi_fitur` 2; hash Model B tidak berubah), paritas Python/PHP, model `risk-a-v2`; data, generator, dan parameter tidak diubah. **Tidak menghilangkan gejala.** Diagnostik opsi lain (tidak diterapkan): pohon kedalaman 4–8 → Rani Rendah 0,55, smt ≥ 10 Rendah 4,1 %; fitur proyeksi (SKS lulus + SKS berjalan)/144 → Rani Rendah 0,88. **Perbaikan kedua (disetujui pemilik ADV): aturan konsistensi label** di ai-service setelah prediksi pohon (post-processing), dipakai sama oleh evaluasi, serving, dan Laravel: P(Rendah) = 0 bila semester berjalan ≥ 10, atau = 9 dan SKS lulus + SKS berjalan < `min_sks` (dari spec); sisa dinormalisasi proporsional, tingkat = argmax baru. Konteks (`semester_berjalan`, `sks_lulus`, `sks_berjalan` = SKS MK sedang diambil yang belum pernah lulus) dikirim sebagai `konteks`, bukan fitur; dihitung `RiskFeatureExtractor::context()` (paritas dengan Python diuji). Respons memuat `penyesuaian` (aturan, alasan, tingkat dan probabilitas sebelum aturan). Model A disebut "model + aturan konsistensi label" | Retest 1 (hanya fitur `semester_selesai`, `risk-a-v2`): Rani masih Rendah 0,88 → Fail. **Retest 2, 29-11-2026 (dengan aturan)**: pytest 91 passed (`tests/test_consistency.py`: batas smt 9/10, SKS tepat 144, normalisasi, generator tidak pernah menolak label laten Rendah; `test_api.py`: `penyesuaian`, validasi `konteks`), PHPUnit `FeatureParityTest` 18 passed (paritas konteks); uji kewajaran Model A **6/6** (Rani Sedang 0,70, `smt10_tertinggal` Sedang 0,96); di aplikasi berjalan Rani → Sedang 0,70 dengan `penyesuaian`. Out-of-fold pohon sebelum → sesudah aturan: macro-F1 0,722 → 0,728, Brier 0,297 → 0,292, ECE 0,021 → 0,026. **Pass** → Fixed; menunggu retest Claude untuk Verified |

## Usulan perbaikan DEF-ADV-007 (belum diterapkan)

Folder `docker/` dan `docker-compose.yml` adalah area bersama, jadi usulan ini **tidak** diterapkan
oleh modul ADV. Kirim sebagai commit `chore(core):` dan minta persetujuan anggota lain.

Akar masalah: semua proses di container PHP berjalan sebagai root kecuali worker php-fpm
(`www-data`). Proses root membuat folder disk `local` dengan izin `0700`, yang tidak bisa dibaca
`www-data`. Service `queue` juga berjalan sebagai root, sehingga job antrean yang menulis berkas
di masa depan akan terkena masalah yang sama.

1. **`docker-compose.yml`**: jalankan worker antrean sebagai `www-data`. Entrypoint untuk
   `ROLE=worker` hanya menunggu berkas `.ready` lalu `exec`, jadi tidak butuh root.

   ```yaml
   queue:
     <<: *php
     user: "www-data"
     environment:
       ROLE: worker
     command: ["php", "artisan", "queue:work", "redis", "--tries=3", "--backoff=10"]
   ```

2. **`docker/php/Dockerfile`**: sediakan perintah artisan yang selalu berjalan sebagai `www-data`,
   agar perintah manual (`tinker`, seeder, impor) tidak membuat berkas milik root. Container `app`
   tetap mulai sebagai root karena entrypoint butuh `composer install`, `npm`, dan `chown`; master
   php-fpm memang root dan worker-nya `www-data`.

   ```dockerfile
   RUN apk add --no-cache su-exec \
    && printf '#!/bin/sh\ncd /var/www/html\nexec su-exec www-data php artisan "$@"\n' > /usr/local/bin/artisan-www \
    && chmod +x /usr/local/bin/artisan-www
   ```

   Pemakaian: `docker compose exec app artisan-www tinker`.

3. **`docker/php/entrypoint.sh`**: tidak perlu diubah. `chown -R www-data:www-data storage
   bootstrap/cache` di akhir persiapan tetap berguna untuk memulihkan folder lama saat restart.

Uji setelah diterapkan: (a) `docker compose up -d --build`; (b) `docker compose exec app
artisan-www tinker` lalu unggah lewat `PortfolioService`; (c) unduh lewat web sebagai pemilik →
200; (d) `ls -l storage/app/private/advisor/portofolio/*` → pemilik `www-data`; (e) worker
antrean masih memproses notifikasi.

Risiko: pada bind mount Windows (Docker Desktop), perlu dipastikan `www-data` bisa menulis ke
`storage/` dan `bootstrap/cache` (sudah di-`chown` oleh entrypoint). Perintah yang menulis ke luar
folder itu (`composer`, `npm`) tetap dijalankan sebagai root seperti sekarang.
