# PR: Modul Advisor (ADV) + ai-service → `Flax9/FilkomHub:main`

Sumber: `Rahmat14032003/filkomhub:feature/adv` · Target: `Flax9/FilkomHub:main`
Pemilik modul: ADV (Smart Student Advisor). Branch ini **sudah menggabungkan `upstream/main`**
(commit `264938c`, Portal + Facility); konflik di area bersama diselesaikan, lihat bagian 3.

## 1. Ringkasan

Modul **Smart Student Advisor** (`app/Modules/Advisor/**`, schema `advisor`) dan layanan AI
**ai-service** (`ai-service/**`, FastAPI). Mahasiswa melihat kemajuan studi, menyusun rencana studi
yang divalidasi regulasi, mengelola portofolio, menerima early warning, prediksi risiko studi, dan
rekomendasi jalur karier + mata kuliah. Dosen PA memantau mahasiswa bimbingan; Staf ULT
memverifikasi portofolio; Staf Akademik mengelola parameter regulasi.

## 2. Yang diimplementasikan

### Kebutuhan fungsional ADV

| FR | Implementasi |
|---|---|
| ADV-F-01 | Data akademik milik sendiri: semua halaman mahasiswa mengambil data dari `auth()->id()`; Dosen PA hanya mahasiswa bimbingan (403 untuk lainnya) |
| ADV-F-02 | Sinkron data akademik (`advisor:sync-akademik`, terjadwal harian 02.00) dari adapter `AcademicRecords` (dummy, siap diganti API akademik); data terakhir tetap tampil saat sistem akademik tidak tersedia |
| ADV-F-03 | Dasbor kemajuan studi: strip IPK/semester/SKS/SKM, sisa syarat kelulusan, IP per semester |
| ADV-F-04 | Rencana studi: autosave draf, validasi batas SKS/prasyarat/sudah lulus, ajukan ke Dosen PA, tinjauan setujui/revisi |
| ADV-F-05 | Rekomendasi jalur karier (Model B), skill gap per rumpun, MK pilihan yang lolos validasi + "Tambah ke rencana", penilaian "Membantu/Tidak membantu" (ADV-AC-03.5) |
| ADV-F-06 | Prediksi risiko studi (Model A) setelah sinkron, kartu di dasbor dan detail Dosen PA, kolom "Risiko (prediksi)" di daftar bimbingan |
| ADV-F-08 | Portofolio: unggah (MIME diperiksa dari isi, berkas terenkripsi), verifikasi Staf ULT, poin SKM hanya dari dokumen terverifikasi |
| ADV-F-09 | Audit log (`advisor.audit_logs`): rencana studi, portofolio, early warning, ringkasan prediksi risiko, penilaian rekomendasi |
| ADV-F-10 | Notifikasi lewat `NotificationRequested` (Portal): rencana diajukan/ditinjau, portofolio diverifikasi/ditolak, early warning (level `Penting`, kunci idempotensi) |
| ADV-F-12 | Early warning (IP semester rendah, SKS tertinggal, sisa masa studi) dengan banner, kontak Dosen PA, notifikasi tanpa duplikat |
| ADV-F-13 | Parameter regulasi (batas SKS per IP, target SKS, ambang early warning) dikelola Staf Akademik |

### ai-service (wilayah ADV)

- **Model A – risiko studi** `risk-a-v2` (Decision Tree, 12 fitur) + aturan konsistensi label;
  jalur keputusan sebagai rasionalisasi; peringatan "Keyakinan rendah" di luar rentang data latih.
- **Model B – jalur karier** `career-b-v2` (Logistic Regression, 14 fitur); faktor coef × z dengan
  arah terhadap rata-rata data latih; dua jalur teratas bila berdekatan.
- **Fallback aturan** (`RuleOnlyAIAdapter`, paritas dengan Python diuji): dipakai bila AI mati,
  timeout (jalur 3 dtk, batch 20 dtk), koneksi gagal, non-2xx, JSON/kontrak tidak valid, atau
  spec/model tidak cocok. Pengguna hanya melihat kalimat ramah; detail teknis disimpan, tidak ditampilkan.
- **AI aktif secara bawaan** (`ADVISOR_AI_ENABLED` bawaan true; compose menyetelnya untuk app,
  queue, scheduler). Spesifikasi fitur bersama `ai-service/feature_spec.json` + hash sha256 mencegah
  training-serving skew. Model dilatih dengan **data sintetis** (lihat Keterbatasan di HANDOFF.md).

## 3. Perubahan area bersama (`chore(core)`) dan dampaknya ke modul lain

| Commit | Isi | Dampak ke POR/FAC |
|---|---|---|
| `39c6475` | Kontrak `AcademicRecords` (+ DTO, exception) terpisah dari `AcademicSystem` FAC; `EscalationTicketRequested` field opsional; `NotificationRequested` field opsional `level`, `idempotency_key`; peran `staf_ult`, `staf_akademik` | Field opsional, pemanggil lama tetap berjalan. Peran baru masuk `Role::ALL` |
| `ec94f42` | `AdvisorSeeder` didaftarkan di `DatabaseSeeder` | `migrate --seed` ikut mengisi data demo ADV |
| `eb880d8` | Akun demo Andi Saputra (mahasiswa berisiko) | Tambah satu akun di SSO dummy |
| `d22a33c` | Service `ai-service` di compose, `.env.example`, baris kepemilikan `ai-service/` di CONTRIBUTING | Container baru (port tidak dibuka ke host) |
| `af3a5e5` | app/queue: env AI + `depends_on ai-service: service_healthy` | **app dan queue baru menyala setelah ai-service healthy** (model termuat, ± 20 dtk saat start pertama) |

Penyelesaian konflik saat merge `upstream/main` (commit merge `04619c9`):
- `NotificationRequested`: **nilai level mengikuti upstream (`'Info'`/`'Penting'`, dibaca Portal)**;
  konstanta `LEVELS` dari ADV dipertahankan (dipakai `ContractCompatibilityTest`); ADV hanya memakai konstanta.
- `Role`, `config/filkomhub.php`: peran FAC + peran ADV digabung; blok `units` dari upstream.
- Route Portal: versi upstream (`role:` + `Role::ALL`, sudah memuat peran ADV). **Folder Portal dan
  Facility identik dengan upstream.**
- `UserSeeder`: format upstream (kolom unit) + akun demo ADV dengan unit `null`.
- `docker-compose.yml`: daftar service kedua sisi; service `scheduler` (dari upstream) diberi env AI
  yang sama karena menjalankan `advisor:sync-akademik` harian, dan ikut menunggu ai-service healthy
  (anchor `x-php` bersama).
- Nomor migrasi tidak bentrok (Core 000xxx, Portal 1xxxxx, Facility 2xxxxx, Advisor 3xxxxx).

## 4. Cara menjalankan

```bash
docker compose up -d                                   # app/queue/scheduler menunggu ai-service healthy
docker compose exec app php artisan migrate --seed     # (entrypoint juga menjalankannya)
docker compose exec app npm run build                  # bila aset belum dibangun
```

Checklist sebelum presentasi:
1. `docker compose up -d`.
2. `docker compose exec app curl -s http://ai-service:8000/health` → `"status":"ok"`, `career-b-v2`, `risk-a-v2`.
3. `docker compose exec app php artisan advisor:sync-akademik`.
4. Login SSO dummy sebagai **Rani Putri Lestari**, buka Dasbor studi: kartu "Prediksi risiko studi"
   berlencana **"Sumber: AI"**; halaman Rekomendasi juga "Sumber: AI".

Akun demo ADV: Rani (mahasiswa), Andi Saputra (mahasiswa berisiko), Budi Santoso (Dosen PA),
Dewi Anggraini (Staf ULT), Hendra Wijaya (Staf Akademik).

## 5. Hasil tes (setelah merge `upstream/main`, 29-11-2026)

Dijalankan di Docker setelah `docker compose up -d` dan `php artisan migrate:fresh --seed`
(seed: Role, User, Facility, Advisor; prediksi risiko demo Rani dan Andi bersumber `ai`, `risk-a-v2`).

| Pemeriksaan | Hasil |
|---|---|
| `vendor/bin/pint --test` (seluruh repo) | PASS, 314 berkas |
| `php artisan test` (PHPUnit lengkap) | **513 passed**, 0 gagal (2.673 asersi, 269 dtk): Advisor 260, Facility 179, Portal 58, Core 16 |
| `pytest` (ai-service) | **92 passed, 2 skipped** (skip = tes perilaku khusus model LR untuk parameter risiko) |
| Tes modul lain yang gagal | Tidak ada |

Sebelum merge (di `feature/adv`, 8d11e65): uji peramban Playwright/Chromium dasbor dan halaman
Rekomendasi pada 360/768/1024/1280/1440/1920 px untuk Rani dan Andi, mode AI dan mode cadangan:
tanpa scroll horizontal, tanpa error konsol, kartu sebaris sama tinggi, judul kartu satu baris.
Uji peramban lintas modul setelah integrasi: lihat bagian 5a (A-4).

Dokumen uji modul: `app/Modules/Advisor/docs/test-cases.md`, `defect-log.md`,
`evaluasi-model-a.md`, `evaluasi-model-b.md`.

## 5a. Revisi setelah integrasi ke `main` (instruksi ketua dev `docs/fac/instruksi-adv.md`)

`feature/adv` disinkronkan dengan `main` (`a361911`, fast-forward); baseline sebelum revisi **517 passed**.

| Butir | Perubahan | Berkas |
|---|---|---|
| A-1 kunci penjadwal | `advisor:sync-akademik` memakai `withoutOverlapping(60)`; tes masa kunci dan kunci tertinggal lepas sendiri | `AdvisorServiceProvider.php`, `tests/Modules/Advisor/SchedulerLockTest.php` |
| A-2 pengurus organisasi = mahasiswa | Daftar peran `AdvisorAccess::MAHASISWA` (mahasiswa + pengurus organisasi) dipakai route mahasiswa (dasbor, rencana studi, portofolio, berkas portofolio, rekomendasi), menu, `Dashboard`, sinkron/early warning/prediksi risiko (`AcademicSyncService::syncAll`), dan penugasan Dosen PA di seeder; data akademik dummy Arif (NIM `225150700111014`) | `AdvisorAccess.php`, `routes/web.php`, `Livewire/Dashboard.php`, `Services/AcademicSyncService.php`, `Database/Seeders/AdvisorSeeder.php`, `Database/data/akademik_dummy.php`, `tests/Modules/Advisor/PengurusOrganisasiTest.php` |
| A-3 halaman awal staf | **Berkas bersama:** `app/Core/Models/User.php` `homeRoute()` ditambah dua baris (Staf ULT → `/advisor/verifikasi-portofolio`, Staf Akademik → `/advisor/regulasi`); baris lain tidak diubah | `app/Core/Models/User.php`, `tests/Modules/Advisor/StaffHomeTest.php` |
| A-4 uji peramban lintas modul | Playwright/Chromium, 6 akun (Rani, Andi, Arif, Budi, Dewi, Hendra) × 360 dan 1280 px: halaman ADV tiap peran + `/portal` + `/facility`, **12/12 Pass** | `docs/test-cases.md` bagian 16 |

Hasil setelah revisi: Pint PASS (318 berkas), PHPUnit **531 passed** (517 + 14 tes baru), pytest 92 passed,
2 skipped. Tidak ada view yang berubah, jadi `npm run build` tidak diperlukan.

## 6. Belum dikerjakan / diketahui

- **ADV-F-07** eskalasi ke Dosen PA/Portal (baru tombol uji kontrak `EscalationTicketRequested`).
- **ADV-F-11** ringkasan PDF.
- **ADV-AC-05.1** skill gap di detail mahasiswa untuk Dosen PA (**DEF-ADV-025**, Open).
- **DEF-ADV-007** dan **DEF-ADV-009** (lingkungan Docker), masih Open dengan workaround (lihat defect-log).
- Uji pembaca layar (TC-ADV-DASH-15, TC-ADV-REC-18, TC-ADV-REC-23): Not Run.
- Uji antarmuka FAC dijalankan ulang oleh ketua dev sebelum merge.
