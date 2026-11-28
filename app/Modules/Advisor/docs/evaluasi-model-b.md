# Laporan evaluasi Model B: jalur karier (`career-b-v2`)

> **DATA SINTETIS.** Seluruh angka di laporan ini dihitung pada data yang dibangkitkan generator
> `ai-service/app/generator_b.py` dengan parameter di bawah,
> **bukan** data mahasiswa nyata. Angka ini mengukur seberapa baik model memulihkan struktur yang
> kita tanamkan sendiri di generator; **tidak boleh** diklaim sebagai akurasi terhadap mahasiswa nyata.

Dibuat oleh `python train.py --model jalur` pada 2026-11-28. N = 2000 mahasiswa sintetis, 14 fitur, 5 kelas, seed 20261129.

## 1. Data

| Kelas | Label (dengan noise) | Laten (tanpa noise) |
|---|---|---|
| Software Engineering | 619 (30.9%) | 636 (31.8%) |
| Data/AI | 500 (25.0%) | 499 (24.9%) |
| Jaringan & Keamanan | 355 (17.8%) | 346 (17.3%) |
| Sistem Informasi | 323 (16.2%) | 328 (16.4%) |
| UI/UX | 203 (10.2%) | 191 (9.6%) |

Noise label teramati: 8.1% (parameter eta = 0.08).

Statistik fitur:

| Fitur | Rata-rata | SD | Min | Maks |
|---|---|---|---|---|
| `nilai_rumpun_pemrograman` | 3.070 | 0.612 | 0.571 | 4.000 |
| `nilai_rumpun_data_ai` | 2.933 | 0.647 | 0.000 | 4.000 |
| `nilai_rumpun_jaringan_keamanan` | 2.774 | 0.664 | 0.375 | 4.000 |
| `nilai_rumpun_sistem_informasi` | 2.930 | 0.625 | 0.769 | 4.000 |
| `nilai_rumpun_uiux` | 2.816 | 0.707 | 0.000 | 4.000 |
| `n_sertifikat_pemrograman` | 0.614 | 1.008 | 0.000 | 11.000 |
| `n_sertifikat_data_ai` | 0.544 | 0.958 | 0.000 | 13.000 |
| `n_sertifikat_jaringan_keamanan` | 0.460 | 0.859 | 0.000 | 11.000 |
| `n_sertifikat_sistem_informasi` | 0.508 | 0.936 | 0.000 | 11.000 |
| `n_sertifikat_uiux` | 0.446 | 0.846 | 0.000 | 8.000 |
| `skor_prestasi` | 0.728 | 1.241 | 0.000 | 8.000 |
| `n_workshop_seminar` | 1.062 | 1.062 | 0.000 | 5.000 |
| `skm_total` | 57.447 | 44.983 | 0.000 | 375.000 |
| `ipk_kumulatif` | 2.940 | 0.418 | 1.340 | 3.950 |

Parameter generator (`config/generator_b.yaml`):

```yaml
n: 2000
seed: 20261129
pi:
- 0.3
- 0.25
- 0.18
- 0.17
- 0.1
mu:
- - 3.5
  - 2.9
  - 2.7
  - 2.9
  - 2.9
- - 3.0
  - 3.5
  - 2.6
  - 2.8
  - 2.6
- - 2.9
  - 2.6
  - 3.5
  - 2.7
  - 2.5
- - 2.8
  - 2.8
  - 2.6
  - 3.5
  - 2.9
- - 2.9
  - 2.6
  - 2.5
  - 2.9
  - 3.5
mu_umum: 2.9
g_sd: 0.4
sigma: 0.45
tau: 0.35
eta: 0.08
gamma: 1.5
semester_berjalan:
- 4
- 9
kuota_pilihan:
  5: 3
  6: 4
  7: 3
  8: 3
portofolio:
  sertifikat:
    lambda: 0.35
    beta: 1.2
  prestasi:
    lambda: 0.25
    beta: 1.0
    peluang_tingkat:
    - 0.6
    - 0.3
    - 0.1
  workshop_seminar:
    lambda: 1.5
    beta: 0.3
  organisasi:
    lambda: 1.0
  peluang_belum_terverifikasi: 0.1
  poin_skm:
    sertifikat: 15
    prestasi:
      lokal: 10
      nasional: 20
      internasional: 30
    workshop_seminar: 5
    organisasi: 10
```

sha256 dataset (sama dengan `python -m app.generate --model jalur`): `251db99a90296dd037c351c4d20f91231f0b095ab15668a5854c05be925cc5a7`

## 2. Metode

- Nested cross-validation: luar `StratifiedKFold(5, shuffle, seed)` untuk angka di bawah; dalam `StratifiedKFold(5)` untuk memilih hiperparameter (GridSearchCV, skor macro-F1).
- Decision Tree: grid `{'max_depth': [3, 4, 5]}`.
- Logistic Regression multinomial dengan StandardScaler di dalam Pipeline (skala di-fit per fold): grid `{'lr__C': [0.1, 1.0, 10.0]}`.
- Baseline kelas mayoritas: `DummyClassifier(most_frequent)`.
- Baseline aturan: jalur dengan rumpun utama = rumpun `nilai_rumpun_*` tertinggi.
- Semua kandidat dievaluasi pada fold luar yang sama. Confusion matrix dan F1 per kelas dari prediksi out-of-fold.

## 3. Hasil

SD di laporan ini adalah SD populasi antar-fold (ddof = 0); SD sampel (ddof = 1) sekitar 12 % lebih besar untuk 5 fold.

| Kandidat | Macro-F1 (rata-rata ± SD 5 fold) | Akurasi (rata-rata ± SD) |
|---|---|---|
| Decision Tree (model utama) | 0.440 ± 0.032 | 0.491 ± 0.024 |
| Logistic Regression multinomial (pembanding) | 0.589 ± 0.012 | 0.611 ± 0.016 |
| Baseline kelas mayoritas | 0.095 ± 0.000 | 0.309 ± 0.001 |
| Baseline aturan | 0.571 ± 0.028 | 0.581 ± 0.029 |

**Decision Tree vs baseline aturan:** selisih macro-F1 per fold -0.146, -0.050, -0.169, -0.136, -0.152 (rata-rata -0.131 ± 0.042); pohon lebih baik di 0 dari 5 fold.

Pohon **tidak mengungguli** baseline aturan di fold mana pun.

**Decision Tree vs Logistic Regression:** selisih macro-F1 rata-rata -0.149 ± 0.025 (pohon lebih baik di 0 dari 5 fold).

**Diagnostik: mengapa pohon tertinggal** (eksperimen tambahan, **tidak dipakai model final**; nested CV dan fold yang sama):

| Varian Decision Tree | Macro-F1 |
|---|---|
| max_depth 3-5, fitur spec (model utama) | 0.440 ± 0.032 |
| max_depth 6-10, fitur spec | 0.463 ± 0.022 |
| max_depth 3-5, nilai rumpun relatif (nilai_rumpun_k dikurangi rata-rata 5 rumpun) | 0.545 ± 0.028 |

Label jalur ditentukan oleh rumpun yang **relatif** paling kuat, sedangkan kemampuan umum `g` menggeser semua nilai rumpun seorang mahasiswa naik atau turun bersama. Pohon membelah pada ambang **absolut** satu fitur per simpul, sehingga perbandingan antarrumpun sulit diwakili dengan kedalaman <= 5; memperdalam pohon hampir tidak membantu, sedangkan fitur relatif membantu. Logistic Regression dan aturan rumpun tertinggi secara alami membandingkan antarrumpun. Perubahan fitur atau pilihan model adalah keputusan pemilik ADV dan belum diterapkan.

Selisih macro-F1 per fold luar (fold yang sama untuk semua kandidat):

| Fold | Pohon − aturan | LR − aturan | Pohon − LR |
|---|---|---|---|
| 1 | -0.146 | +0.036 | -0.182 |
| 2 | -0.050 | +0.054 | -0.104 |
| 3 | -0.169 | -0.012 | -0.157 |
| 4 | -0.136 | +0.022 | -0.157 |
| 5 | -0.152 | -0.007 | -0.145 |
| Rata-rata ± SD | -0.131 ± 0.042 | +0.018 ± 0.025 | -0.149 ± 0.025 |
| Lebih baik di | 0/5 fold | 3/5 fold | 0/5 fold |

### Keputusan model yang di-serve: Logistic Regression (`career-b-v2`)

Keputusan pemilik ADV setelah review T3-T4 (29-11-2026):

- Pohon (`career-b-v1`) kalah dari baseline aturan di semua fold. Bila pohon di-serve, mode AI-menyala akan lebih buruk daripada fallback `rule_only`.
- Arsitektur Phase 1 menyebut "decision tree atau logistic regression"; keduanya kandidat yang direncanakan dan dievaluasi dalam nested CV yang sama, jadi pemilihan LR bukan model baru setelah melihat data uji.
- `career-b-v1` disimpan sebagai riwayat di `ai-service/models/` dan **tidak di-serve**.

**Pada data sintetis, LR setara dengan baseline aturan, tidak signifikan lebih baik** (LR − aturan +0.018 ± 0.025, lebih baik di 3 dari 5 fold). Ini sesuai cara label dibentuk: jalur laten menentukan rumpun mana yang **relatif** paling kuat (μ[t, rumpun utama] tertinggi), sehingga aturan "rumpun nilai tertinggi" sudah hampir optimal untuk informasi nilai; LR membandingkan antarrumpun secara linear dan memperoleh hasil serupa. Nilai tambah LR dibanding aturan adalah (1) **probabilitas untuk kelima jalur** (proyeksi karier dan deteksi dua jalur yang berdekatan), dan (2) **pemanfaatan portofolio** (sertifikat per rumpun, prestasi), yang tidak dipakai aturan. Nilai tambahnya **bukan akurasi**.

Rasionalisasi LR di serving: kontribusi fitur k untuk kelas c = `coef[c, k] × z_k`, dengan z_k fitur terstandar (StandardScaler model). Tiga kontribusi teratas kelas terprediksi dikirim beserta nilai asli dan label fitur; untuk jalur kedua dikirim selisih kontribusi (pembeda).

Hiperparameter terpilih per fold luar:

| Fold | Decision Tree | Logistic Regression |
|---|---|---|
| 1 | `{'max_depth': 5}` | `{'lr__C': 10.0}` |
| 2 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |
| 3 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |
| 4 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |
| 5 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |

**Model final** (GridSearchCV pada seluruh data): `{'lr__C': 1.0}`.

F1 per kelas (out-of-fold):

| Kelas | Decision Tree | Logistic Regression multinomial | Baseline kelas mayoritas | Baseline aturan |
|---|---|---|---|---|
| Software Engineering | 0.520 | 0.628 | 0.473 | 0.583 |
| Data/AI | 0.527 | 0.637 | 0.000 | 0.627 |
| Jaringan & Keamanan | 0.539 | 0.661 | 0.000 | 0.627 |
| Sistem Informasi | 0.446 | 0.552 | 0.000 | 0.559 |
| UI/UX | 0.192 | 0.470 | 0.000 | 0.460 |

Confusion matrix Logistic Regression multinomial (pembanding) (baris = label sebenarnya, kolom = prediksi, out-of-fold):

| Sebenarnya \ Prediksi | Software Engineering | Data/AI | Jaringan & Keamanan | Sistem Informasi | UI/UX |
|---|---|---|---|---|---|
| Software Engineering | 418 | 87 | 48 | 41 | 25 |
| Data/AI | 105 | 323 | 27 | 38 | 7 |
| Jaringan & Keamanan | 65 | 37 | 230 | 17 | 6 |
| Sistem Informasi | 57 | 51 | 21 | 168 | 26 |
| UI/UX | 68 | 16 | 15 | 22 | 82 |

Confusion matrix Decision Tree (model utama) (baris = label sebenarnya, kolom = prediksi, out-of-fold):

| Sebenarnya \ Prediksi | Software Engineering | Data/AI | Jaringan & Keamanan | Sistem Informasi | UI/UX |
|---|---|---|---|---|---|
| Software Engineering | 389 | 87 | 59 | 71 | 13 |
| Data/AI | 177 | 243 | 31 | 42 | 7 |
| Jaringan & Keamanan | 108 | 40 | 179 | 25 | 3 |
| Sistem Informasi | 101 | 37 | 22 | 144 | 19 |
| UI/UX | 102 | 16 | 18 | 41 | 26 |

Confusion matrix Baseline aturan (baris = label sebenarnya, kolom = prediksi, out-of-fold):

| Sebenarnya \ Prediksi | Software Engineering | Data/AI | Jaringan & Keamanan | Sistem Informasi | UI/UX |
|---|---|---|---|---|---|
| Software Engineering | 351 | 67 | 45 | 74 | 82 |
| Data/AI | 101 | 296 | 29 | 46 | 28 |
| Jaringan & Keamanan | 67 | 31 | 209 | 29 | 19 |
| Sistem Informasi | 32 | 37 | 14 | 194 | 46 |
| UI/UX | 34 | 13 | 15 | 28 | 113 |

## 3b. Kalibrasi (probabilitas out-of-fold)

Brier multikelas = rata-rata sum_c (p_c - y_c)^2 (0 = sempurna); pembanding = Brier bila selalu memprediksi proporsi kelas data latih. ECE = rata-rata tertimbang |keyakinan - akurasi| per bin. Keyakinan = probabilitas kelas terprediksi.

| Kandidat | Brier | Brier prior | ECE |
|---|---|---|---|
| Decision Tree (model utama) | 0.674 | 0.774 | 0.080 |
| Logistic Regression multinomial (pembanding) **(di-serve)** | 0.538 | 0.774 | 0.025 |

Tabel reliabilitas model yang di-serve (Logistic Regression multinomial (pembanding)):

| Bin keyakinan | n | Rata-rata keyakinan | Akurasi aktual | Selisih |
|---|---|---|---|---|
| 0.0-0.2 | 0 | – | – | – |
| 0.2-0.4 | 237 | 0.353 | 0.392 | +0.039 |
| 0.4-0.6 | 873 | 0.500 | 0.535 | +0.035 |
| 0.6-0.8 | 630 | 0.695 | 0.702 | +0.006 |
| 0.8-1.0 | 260 | 0.868 | 0.842 | -0.026 |

Kalibrasi model yang di-serve: **baik (ECE < 0,05)**. Tidak ada kalibrasi ulang (Platt/isotonic) yang diterapkan.

## 3c. Uji perilaku (monotonik, ceteris paribus)

200 profil dasar diambil acak dari data latih; satu fitur diubah, fitur lain tetap (perubahan sengaja tidak konsisten dengan fitur turunan lain, untuk menguji fungsi model). Pelanggaran = probabilitas kelas sasaran turun.

| Perubahan | Kelas sasaran | Pelanggaran | Penurunan maks | Kenaikan rata-rata |
|---|---|---|---|---|
| `nilai_rumpun_pemrograman + 0,5` | Software Engineering | 0/200 (0.0 %) | 0.000 | +0.150 |
| `n_sertifikat_pemrograman + 1` | Software Engineering | 0/200 (0.0 %) | 0.000 | +0.037 |
| `nilai_rumpun_data_ai + 0,5` | Data/AI | 0/200 (0.0 %) | 0.000 | +0.140 |
| `n_sertifikat_data_ai + 1` | Data/AI | 0/200 (0.0 %) | 0.000 | +0.043 |
| `nilai_rumpun_jaringan_keamanan + 0,5` | Jaringan & Keamanan | 0/200 (0.0 %) | 0.000 | +0.097 |
| `n_sertifikat_jaringan_keamanan + 1` | Jaringan & Keamanan | 0/200 (0.0 %) | 0.000 | +0.039 |
| `nilai_rumpun_sistem_informasi + 0,5` | Sistem Informasi | 0/200 (0.0 %) | 0.000 | +0.110 |
| `n_sertifikat_sistem_informasi + 1` | Sistem Informasi | 75/200 (37.5 %) | 0.006 | +0.001 |
| `nilai_rumpun_uiux + 0,5` | UI/UX | 0/200 (0.0 %) | 0.000 | +0.060 |
| `n_sertifikat_uiux + 1` | UI/UX | 0/200 (0.0 %) | 0.000 | +0.038 |

Contoh pelanggaran terbesar per uji:

- `n_sertifikat_sistem_informasi + 1`: P(Sistem Informasi) 0.448 -> 0.442; profil: nilai_rumpun_pemrograman=3.63, nilai_rumpun_data_ai=3, nilai_rumpun_jaringan_keamanan=2.25, nilai_rumpun_sistem_informasi=4, nilai_rumpun_uiux=2.5, n_sertifikat_pemrograman=1, n_sertifikat_data_ai=0, n_sertifikat_jaringan_keamanan=0, n_sertifikat_sistem_informasi=1, n_sertifikat_uiux=0, skor_prestasi=0, n_workshop_seminar=0, skm_total=40, ipk_kumulatif=3.29

Untuk LR multinomial, P(c) pasti tidak turun terhadap kenaikan fitur k bila koefisien kelas c untuk fitur k adalah yang terbesar di antara kelas. Syarat ini per uji:

| Fitur | Koefisien kelas sasaran | Koefisien terbesar (kelas) | Syarat terpenuhi |
|---|---|---|---|
| `nilai_rumpun_pemrograman` | +1.051 | +1.051 (Software Engineering) | ya |
| `n_sertifikat_pemrograman` | +0.187 | +0.187 (Software Engineering) | ya |
| `nilai_rumpun_data_ai` | +1.348 | +1.348 (Data/AI) | ya |
| `n_sertifikat_data_ai` | +0.266 | +0.266 (Data/AI) | ya |
| `nilai_rumpun_jaringan_keamanan` | +1.147 | +1.147 (Jaringan & Keamanan) | ya |
| `n_sertifikat_jaringan_keamanan` | +0.300 | +0.300 (Jaringan & Keamanan) | ya |
| `nilai_rumpun_sistem_informasi` | +1.198 | +1.198 (Sistem Informasi) | ya |
| `n_sertifikat_sistem_informasi` | +0.026 | +0.061 (Software Engineering) | **tidak** |
| `nilai_rumpun_uiux` | +1.132 | +1.132 (UI/UX) | ya |
| `n_sertifikat_uiux` | +0.378 | +0.378 (UI/UX) | ya |

Pelanggaran hanya terjadi pada uji yang syaratnya tidak terpenuhi: model tidak mempelajari fitur itu sebagai sinyal khas kelas sasarannya. Temuan ini dilaporkan, **tidak** diperbaiki dengan memaksa koefisien. Tes otomatis menganggap pelanggaran **berarti** bila probabilitas turun lebih dari 0,01.

## 3d. Penjaga di luar distribusi

Rentang data latih per fitur (persentil 1 dan 99) disimpan di `.meta.json` (`rentang_latih`). Respons serving menambahkan `peringatan` berisi fitur di luar rentang itu.

Proporsi profil data latih yang akan mendapat >= 1 peringatan: **9.1 %** (acuan frekuensi peringatan; fitur hitungan dengan massa di 0 tidak pernah memicu batas bawah).

| Fitur | P1 | P99 |
|---|---|---|
| `nilai_rumpun_pemrograman` | 1.553 | 4.000 |
| `nilai_rumpun_data_ai` | 1.400 | 4.000 |
| `nilai_rumpun_jaringan_keamanan` | 1.281 | 4.000 |
| `nilai_rumpun_sistem_informasi` | 1.421 | 4.000 |
| `nilai_rumpun_uiux` | 1.000 | 4.000 |
| `n_sertifikat_pemrograman` | 0.000 | 4.000 |
| `n_sertifikat_data_ai` | 0.000 | 4.000 |
| `n_sertifikat_jaringan_keamanan` | 0.000 | 4.000 |
| `n_sertifikat_sistem_informasi` | 0.000 | 4.000 |
| `n_sertifikat_uiux` | 0.000 | 4.000 |
| `skor_prestasi` | 0.000 | 5.000 |
| `n_workshop_seminar` | 0.000 | 4.000 |
| `skm_total` | 0.000 | 210.000 |
| `ipk_kumulatif` | 1.910 | 3.780 |

## 3e. Uji kewajaran

Harapan ditulis sebelum melihat hasil; model tidak diubah demi tabel ini.

| Profil | Deskripsi | Harapan | Prediksi (keyakinan) | Sesuai | Di luar rentang |
|---|---|---|---|---|---|
| `rani` | Akun demo (Nilai Data & AI tertinggi (3,94) + sertifikat dan prestasi Data & AI) | Data/AI | Data/AI (0.55) | ya | – |
| `andi` | Akun demo (Tidak ada rumpun menonjol; tertinggi SI (2,76) lalu UI/UX (2,63)) | Sistem Informasi / UI/UX | Sistem Informasi (0.42) | ya | – |
| `jaringan_kuat` | Smt 7; rumpun jaringan A, lainnya B; MK pilihan jaringan; 3 sertifikat jaringan | Jaringan & Keamanan | Jaringan & Keamanan (0.89) | ya | – |
| `uiux_kuat` | Smt 7; rumpun UI/UX A, lainnya B; MK pilihan UI/UX; 2 sertifikat UI/UX; prestasi nasional | UI/UX | UI/UX (0.67) | ya | – |
| `si_kuat` | Smt 6; rumpun SI A, lainnya B; MK pilihan SI; 1 sertifikat SI | Sistem Informasi | Sistem Informasi (0.69) | ya | – |
| `pemrograman_kuat` | Smt 6; rumpun pemrograman A, lainnya B+; MK pilihan pemrograman; 2 sertifikat pemrograman | Software Engineering | Software Engineering (0.66) | ya | – |

Sesuai harapan: 6 dari 6 profil.

## 4. Model final (dipakai serving)

- Versi: `career-b-v2` (LogisticRegression multinomial (StandardScaler + LogisticRegression)); artefak `ai-service/models/career-b-v2.joblib` (sha256 `4932e4da0c7484f4fa457d3dfebbe146af9f502922db75139bc2641a6a5384ee`).
- `spec_sha256` `d47f819acbd48bf113700a971f993146508e8364c46c59e5457a45fe556a1447`; hiperparameter `{'lr__C': 1.0}`.

Koefisien LR pada fitur terstandar (z = (x − rata-rata) / SD dari data latih); kontribusi = koefisien × z:

| Fitur | Rata-rata | SD | Software Engineering | Data/AI | Jaringan & Keamanan | Sistem Informasi | UI/UX |
|---|---|---|---|---|---|---|---|
| `nilai_rumpun_pemrograman` | 3.070 | 0.612 | +1.051 | -0.014 | -0.383 | -0.477 | -0.177 |
| `nilai_rumpun_data_ai` | 2.933 | 0.647 | -0.056 | +1.348 | -0.591 | -0.117 | -0.584 |
| `nilai_rumpun_jaringan_keamanan` | 2.774 | 0.664 | -0.180 | -0.263 | +1.147 | -0.293 | -0.411 |
| `nilai_rumpun_sistem_informasi` | 2.930 | 0.625 | -0.181 | -0.386 | -0.642 | +1.198 | +0.012 |
| `nilai_rumpun_uiux` | 2.815 | 0.707 | -0.080 | -0.553 | -0.589 | +0.090 | +1.132 |
| `n_sertifikat_pemrograman` | 0.614 | 1.008 | +0.187 | -0.043 | +0.066 | -0.193 | -0.017 |
| `n_sertifikat_data_ai` | 0.544 | 0.958 | -0.017 | +0.266 | +0.082 | -0.189 | -0.141 |
| `n_sertifikat_jaringan_keamanan` | 0.460 | 0.859 | -0.021 | +0.026 | +0.300 | -0.262 | -0.042 |
| `n_sertifikat_sistem_informasi` | 0.508 | 0.936 | +0.061 | +0.027 | -0.080 | +0.026 | -0.034 |
| `n_sertifikat_uiux` | 0.446 | 0.846 | +0.075 | -0.181 | -0.028 | -0.243 | +0.378 |
| `skor_prestasi` | 0.728 | 1.241 | -0.045 | -0.047 | +0.050 | -0.047 | +0.090 |
| `n_workshop_seminar` | 1.062 | 1.062 | +0.045 | +0.049 | +0.007 | -0.137 | +0.036 |
| `skm_total` | 57.447 | 44.983 | -0.051 | -0.105 | -0.257 | +0.567 | -0.154 |
| `ipk_kumulatif` | 2.940 | 0.418 | -0.325 | -0.097 | +0.627 | -0.267 | +0.062 |
| (intersep) | | | +0.916 | +0.367 | -0.270 | -0.191 | -0.822 |

## 5. Keterbatasan

- Data sintetis: struktur hubungan fitur-label ditanamkan oleh generator; skor tinggi berarti model memulihkan asumsi generator, bukan bukti akurasi pada mahasiswa nyata. Validasi dengan data nyata (anonim, berizin) diperlukan sebelum dipakai untuk keputusan.
- Noise label eta = 0.08 membatasi skor maksimum yang dapat dicapai.
- Generator B tidak mensimulasikan pengulangan MK; sertifikat tanpa rumpun tidak masuk fitur `n_sertifikat_*`.
- Satu kurikulum (TIF-2020); hasil tidak berlaku untuk kurikulum lain tanpa membangkitkan ulang data dan melatih ulang.

## 6. Reproduksi

```powershell
docker build -t filkomhub-ai:dev ./ai-service
docker run --rm -v "${PWD}/ai-service:/srv" -v "${PWD}/app/Modules/Advisor/docs:/reports" filkomhub-ai:dev python train.py --model jalur --report /reports/evaluasi-model-b.md
```

Pustaka: {'python': '3.12.16', 'numpy': '2.1.3', 'scikit-learn': '1.5.2', 'joblib': '1.4.2'}.

