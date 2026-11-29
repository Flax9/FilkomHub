# PR: ADV Langkah 2 Phase 2 (dokumen + F-07 eskalasi) → `Flax9/FilkomHub:main`

Sumber: `Rahmat14032003/filkomhub:feature/adv` · Target: `Flax9/FilkomHub:main` · Acuan:
`docs/instruksi-langkah2.md` bagian "ADV (Rahmattun)". Branch sudah menggabungkan `main` (`bd341b4`,
fast-forward); setelah sinkron, `php artisan test` = **548 passed** sesuai instruksi.

Deskripsi PR sebelumnya (#4 modul ADV dan #7 revisi A-1 s.d. A-4) ada di riwayat git berkas ini.

## 1. Deliverable ADV (instruksi bagian 2)

| # | Deliverable | Berkas | Isi |
|---|---|---|---|
| 3 | Test plan | `app/Modules/Advisor/docs/test-plan.md` | **Baru.** Ruang lingkup FR/AC, pendekatan, lingkungan, kriteria lulus, NFR, risiko |
| 4 | Test cases | `app/Modules/Advisor/docs/test-cases.md` | **Diperbarui**, lihat rincian di bawah tabel |
| 5 | Testing report | `app/Modules/Advisor/docs/testing-report.md` | **Baru.** Ringkasan, hasil per level, cakupan 45 AC, defect, UAT sintesis, kesimpulan |
| 6 | Defect log | `app/Modules/Advisor/docs/defect-log.md` | **Diperbarui**, lihat rincian di bawah tabel |
| 9 | User manual | `app/Modules/Advisor/docs/user-manual.md` + `docs/gambar/` (19 tangkapan layar) | **Baru.** Mahasiswa, Dosen PA, Staf ULT, Staf Akademik |
| 10 | Dokumentasi teknis | `app/Modules/Advisor/HANDOFF.md` bagian 0 | **Diperbarui.** Status akhir: F-07, F-11, defect, cara menjalankan `ai-service` |

Rincian test cases (deliverable 4):
- 1 Fail → **Fail (Deferred)**, dengan TC-ADV-SYS-03b sebagai workaround yang Pass.
- 8 Not Run → **5 Pass** lewat pohon aksesibilitas + axe; **3 tetap Not Run**, yaitu UAT peserta nyata yang diganti simulasi.
- 2 tanpa status → **Pass**.
- Bagian 17 baru: eskalasi, skill gap, aksesibilitas, U4.
- Total 210 TC: 206 Pass, 1 Fail (Deferred), 3 Not Run.

Rincian defect log (deliverable 6):
- DEF-ADV-007 dan 009 → **Deferred**, karena defect lingkungan Docker dan perbaikannya di area bersama.
- DEF-ADV-025 → **Verified**.
- Baru: DEF-ADV-026 dan 027, keduanya **Verified**.
- Usulan pemetaan severity ke skala FAC.
- Hasil akhir: 27 defect, 0 Open.

## 2. Perubahan kode (semua di wilayah ADV)

| Perubahan | Berkas utama | Tes |
|---|---|---|
| **ADV-F-07 eskalasi** (ADV-AC-10.1 s.d. 10.4, keputusan pemilik ADV untuk dikerjakan sebelum tenggat): halaman `/advisor/eskalasi`, tujuan Dosen PA/helpdesk, pratinjau data, persetujuan eksplisit, riwayat kasus; Dosen PA melihat dan menjawab kasus di profil bimbingan; helpdesk lewat `EscalationTicketRequested` (kategori, `case_id`, `consented_at`). Tombol "Kirim eskalasi uji" dihapus | Migrasi `2026_11_29_300700_create_escalations_table`, `Models/Escalation`, `Services/EscalationService`, `Livewire/EscalationPage`, `SupervisionDetail`, `SupervisionService`, view, menu | `EscalationTest` (11 tes eskalasi), `AdvisorRouteTest` (kontrak ADV→POR lewat alur baru) |
| **DEF-ADV-025** skill gap di profil Dosen PA (ADV-AC-05.1) | `Livewire/SupervisionSkillGap` (lazy), partial `partials/skill-gap.blade.php` (dipakai juga halaman Rekomendasi) | `EscalationTest` (2 tes skill gap) |
| **DEF-ADV-026** pesan validasi berbahasa Indonesia | `Support/ValidationMessages`, 3 komponen formulir | `ValidationMessagesTest` |
| **DEF-ADV-027** penolakan akses berkas dicatat di audit (ADV-AC-01.3) | `PortfolioFileController` | `AcceptanceGapTest` (juga AC-02.4 dan 08.4) |

Tidak ada perubahan area bersama (Core, config, database, docker) dan tidak ada perubahan di folder modul
lain. Migrasi baru memakai rentang ADV (3xxxxx). View berubah, jadi `npm run build` dijalankan.

## 3. Hasil tes

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test` | **566 passed** (3.025 asersi): 548 + 18 tes baru ADV |
| `php artisan test --testsuite=Advisor` | 292 passed (1.841 asersi) |
| `vendor/bin/pint --test` | PASS, 336 berkas |
| pytest `ai-service` | 92 passed, 2 skipped |
| axe-core 4.10.2 WCAG 2.1 A/AA | 0 pelanggaran, 10 halaman ADV × 1280/360 px |

## 4. Catatan integrasi untuk POR dan ketua dev

- **ADV-AC-10.2 sebagian:**
  - Listener Portal `CreateEscalationTicket` memasukkan tiket eskalasi ke kategori "Lainnya" dan tidak memakai `category` maupun `case_id` dari event.
  - Nomor tiket tidak dikirim kembali ke ADV. ADV menampilkan ID kasus `ESK-…`, yang juga ditulis di deskripsi tiket.
  - Usulan: POR memakai `category` dan menyimpan `case_id`, ditambah event Core `EscalationTicketCreated(case_id, ticket_number)`.
- **DEF-ADV-007 dan 009 (Deferred):** usulan perbaikan `docker/` ada di defect log, yaitu `su-exec`/`artisan-www`, worker `www-data`, dan ekstensi GD.
- Ketua dev menjalankan ulang uji antarmuka FAC sebelum merge.

## 5. Tambahan 30 November 2026

| Butir | Hasil |
|---|---|
| **ADV-F-11 ringkasan studi PDF** (ADV-AC-04.1 s.d. 04.4) | Selesai: `StudySummaryService`, `StudySummaryController`, `Support/SimplePdf` (penulis PDF teks di modul, tanpa dependensi Composer baru), tombol di dasbor dan profil bimbingan; `StudySummaryTest` 6 tes; PDF diverifikasi dengan pypdf/pdfium |
| **Uji beban** (ADV-NF-01, NF-05) | k6 `tests/Modules/Advisor/Kinerja/advisor.js`. 500 VU dengan 40 worker php-fpm: P95 dasbor 0,90 dtk, rencana 0,89 dtk, rekomendasi AI 1,75 dtk, 0 gagal. Dengan bawaan image (5 worker): P95 3,4 dtk. **Usulan ke ketua dev:** naikkan `pm.max_children` di `docker/` untuk deployment. Diukur di laptop |
| **Cakupan kode** (ADV-NF-09) | PCOV di salinan container (Dockerfile tidak diubah): logika bisnis 96,7%, seluruh PHP modul 96,5% |
| Hasil tes | PHPUnit **572 passed** (Advisor 298), Pint bersih, pytest 92 passed 2 skipped, axe 0 pelanggaran |

Bukti: `app/Modules/Advisor/docs/bukti-uji/` (`kinerja-*.json`, `cakupan-kode-adv.txt`, `aksesibilitas-adv.json`).

## 6. Belum dikerjakan

- Ketersediaan (NF-03) dan TLS: butuh deployment yang dipantau.
- Uji pembaca layar dengan NVDA/VoiceOver sungguhan, dan UAT dengan peserta nyata: butuh penguji/peserta manusia.
- ADV-AC-10.2 sebagian (nomor tiket POR belum dikirim balik ke ADV).

🤖 Generated with [Claude Code](https://claude.com/claude-code)
