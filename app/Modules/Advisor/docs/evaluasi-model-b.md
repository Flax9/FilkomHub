# Laporan evaluasi Model B: jalur karier (`career-b-v1`)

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

Hiperparameter terpilih per fold luar:

| Fold | Decision Tree | Logistic Regression |
|---|---|---|
| 1 | `{'max_depth': 5}` | `{'lr__C': 10.0}` |
| 2 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |
| 3 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |
| 4 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |
| 5 | `{'max_depth': 5}` | `{'lr__C': 1.0}` |

**Model final** (GridSearchCV pada seluruh data): `{'max_depth': 5}`.

F1 per kelas (out-of-fold):

| Kelas | Decision Tree | Logistic Regression multinomial | Baseline kelas mayoritas | Baseline aturan |
|---|---|---|---|---|
| Software Engineering | 0.520 | 0.628 | 0.473 | 0.583 |
| Data/AI | 0.527 | 0.637 | 0.000 | 0.627 |
| Jaringan & Keamanan | 0.539 | 0.661 | 0.000 | 0.627 |
| Sistem Informasi | 0.446 | 0.552 | 0.000 | 0.559 |
| UI/UX | 0.192 | 0.470 | 0.000 | 0.460 |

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

## 4. Model final (dipakai serving)

- Versi: `career-b-v1`; artefak `ai-service/models/career-b-v1.joblib` (sha256 `f2d16bd69a9feefcc633078f469cc1ac358b05942f9dc8be379f97c74346ff2c`).
- Kedalaman aktual 5, 32 daun; `spec_sha256` `d47f819acbd48bf113700a971f993146508e8364c46c59e5457a45fe556a1447`.

Kepentingan fitur (impurity, model final):

| Fitur | Kepentingan |
|---|---|
| `nilai_rumpun_pemrograman` | 0.250 |
| `nilai_rumpun_data_ai` | 0.210 |
| `nilai_rumpun_jaringan_keamanan` | 0.201 |
| `nilai_rumpun_sistem_informasi` | 0.189 |
| `nilai_rumpun_uiux` | 0.112 |
| `ipk_kumulatif` | 0.013 |
| `n_sertifikat_sistem_informasi` | 0.009 |
| `n_sertifikat_pemrograman` | 0.009 |
| `skm_total` | 0.008 |

Struktur pohon:

```
|--- nilai_rumpun_data_ai <= 3.264
|   |--- nilai_rumpun_jaringan_keamanan <= 3.330
|   |   |--- nilai_rumpun_pemrograman <= 3.230
|   |   |   |--- nilai_rumpun_sistem_informasi <= 2.929
|   |   |   |   |--- nilai_rumpun_uiux <= 3.146
|   |   |   |   |   |--- class: Data/AI
|   |   |   |   |--- nilai_rumpun_uiux >  3.146
|   |   |   |   |   |--- class: UI/UX
|   |   |   |--- nilai_rumpun_sistem_informasi >  2.929
|   |   |   |   |--- nilai_rumpun_uiux <= 3.562
|   |   |   |   |   |--- class: Sistem Informasi
|   |   |   |   |--- nilai_rumpun_uiux >  3.562
|   |   |   |   |   |--- class: UI/UX
|   |   |--- nilai_rumpun_pemrograman >  3.230
|   |   |   |--- nilai_rumpun_uiux <= 3.562
|   |   |   |   |--- nilai_rumpun_pemrograman <= 3.766
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |   |--- nilai_rumpun_pemrograman >  3.766
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |--- nilai_rumpun_uiux >  3.562
|   |   |   |   |--- nilai_rumpun_sistem_informasi <= 3.814
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |   |--- nilai_rumpun_sistem_informasi >  3.814
|   |   |   |   |   |--- class: Sistem Informasi
|   |--- nilai_rumpun_jaringan_keamanan >  3.330
|   |   |--- nilai_rumpun_pemrograman <= 3.523
|   |   |   |--- nilai_rumpun_sistem_informasi <= 3.487
|   |   |   |   |--- nilai_rumpun_jaringan_keamanan <= 3.578
|   |   |   |   |   |--- class: Jaringan & Keamanan
|   |   |   |   |--- nilai_rumpun_jaringan_keamanan >  3.578
|   |   |   |   |   |--- class: Jaringan & Keamanan
|   |   |   |--- nilai_rumpun_sistem_informasi >  3.487
|   |   |   |   |--- nilai_rumpun_jaringan_keamanan <= 3.943
|   |   |   |   |   |--- class: Sistem Informasi
|   |   |   |   |--- nilai_rumpun_jaringan_keamanan >  3.943
|   |   |   |   |   |--- class: Jaringan & Keamanan
|   |   |--- nilai_rumpun_pemrograman >  3.523
|   |   |   |--- nilai_rumpun_jaringan_keamanan <= 3.870
|   |   |   |   |--- nilai_rumpun_data_ai <= 2.438
|   |   |   |   |   |--- class: Jaringan & Keamanan
|   |   |   |   |--- nilai_rumpun_data_ai >  2.438
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |--- nilai_rumpun_jaringan_keamanan >  3.870
|   |   |   |   |--- ipk_kumulatif <= 3.320
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |   |--- ipk_kumulatif >  3.320
|   |   |   |   |   |--- class: Jaringan & Keamanan
|--- nilai_rumpun_data_ai >  3.264
|   |--- nilai_rumpun_pemrograman <= 3.854
|   |   |--- nilai_rumpun_sistem_informasi <= 3.783
|   |   |   |--- nilai_rumpun_uiux <= 2.854
|   |   |   |   |--- nilai_rumpun_jaringan_keamanan <= 3.410
|   |   |   |   |   |--- class: Data/AI
|   |   |   |   |--- nilai_rumpun_jaringan_keamanan >  3.410
|   |   |   |   |   |--- class: Data/AI
|   |   |   |--- nilai_rumpun_uiux >  2.854
|   |   |   |   |--- nilai_rumpun_data_ai <= 3.694
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |   |--- nilai_rumpun_data_ai >  3.694
|   |   |   |   |   |--- class: Data/AI
|   |   |--- nilai_rumpun_sistem_informasi >  3.783
|   |   |   |--- n_sertifikat_sistem_informasi <= 0.500
|   |   |   |   |--- nilai_rumpun_data_ai <= 3.536
|   |   |   |   |   |--- class: Sistem Informasi
|   |   |   |   |--- nilai_rumpun_data_ai >  3.536
|   |   |   |   |   |--- class: Data/AI
|   |   |   |--- n_sertifikat_sistem_informasi >  0.500
|   |   |   |   |--- nilai_rumpun_data_ai <= 3.469
|   |   |   |   |   |--- class: UI/UX
|   |   |   |   |--- nilai_rumpun_data_ai >  3.469
|   |   |   |   |   |--- class: Sistem Informasi
|   |--- nilai_rumpun_pemrograman >  3.854
|   |   |--- n_sertifikat_pemrograman <= 1.500
|   |   |   |--- nilai_rumpun_sistem_informasi <= 2.917
|   |   |   |   |--- nilai_rumpun_data_ai <= 3.361
|   |   |   |   |   |--- class: Jaringan & Keamanan
|   |   |   |   |--- nilai_rumpun_data_ai >  3.361
|   |   |   |   |   |--- class: Data/AI
|   |   |   |--- nilai_rumpun_sistem_informasi >  2.917
|   |   |   |   |--- ipk_kumulatif <= 3.655
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |   |--- ipk_kumulatif >  3.655
|   |   |   |   |   |--- class: Data/AI
|   |   |--- n_sertifikat_pemrograman >  1.500
|   |   |   |--- nilai_rumpun_data_ai <= 3.823
|   |   |   |   |--- nilai_rumpun_sistem_informasi <= 2.303
|   |   |   |   |   |--- class: Jaringan & Keamanan
|   |   |   |   |--- nilai_rumpun_sistem_informasi >  2.303
|   |   |   |   |   |--- class: Software Engineering
|   |   |   |--- nilai_rumpun_data_ai >  3.823
|   |   |   |   |--- skm_total <= 167.500
|   |   |   |   |   |--- class: Data/AI
|   |   |   |   |--- skm_total >  167.500
|   |   |   |   |   |--- class: Software Engineering
```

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

