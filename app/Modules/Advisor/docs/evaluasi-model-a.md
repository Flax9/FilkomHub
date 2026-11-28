# Laporan evaluasi Model A: risiko studi (`risk-a-v1`)

> **DATA SINTETIS.** Seluruh angka di laporan ini dihitung pada data yang dibangkitkan generator
> `ai-service/app/generator_a.py` dengan parameter di bawah,
> **bukan** data mahasiswa nyata. Angka ini mengukur seberapa baik model memulihkan struktur yang
> kita tanamkan sendiri di generator; **tidak boleh** diklaim sebagai akurasi terhadap mahasiswa nyata.

Dibuat oleh `python train.py --model risiko` pada 2026-11-28. N = 3000 mahasiswa sintetis, 11 fitur, 3 kelas, seed 20261130.

## 1. Data

| Kelas | Label (dengan noise) | Laten (tanpa noise) |
|---|---|---|
| Rendah | 1969 (65.6%) | 2100 (70.0%) |
| Sedang | 650 (21.7%) | 597 (19.9%) |
| Tinggi | 381 (12.7%) | 303 (10.1%) |

Noise label teramati: 8.0% (parameter eta = 0.07).

**Penyimpangan dari target kasar rencana.** Rencana menyebut target kasar proporsi laten 55/30/15 % (rendah/sedang/tinggi). Hasil generator dengan parameter awal yang disetujui adalah 70.0/19.9/10.1 %. Sesuai keputusan pemilik ADV, parameter **tidak disetel** demi proporsi atau skor. Akibatnya kelas Tinggi kecil, sehingga macro-F1 dan F1 kelas Tinggi lebih sensitif terhadap pembagian fold.

Statistik fitur:

| Fitur | Rata-rata | SD | Min | Maks |
|---|---|---|---|---|
| `ip_rata_3_terakhir` | 2.852 | 0.782 | 0.000 | 4.000 |
| `tren_ip` | -0.007 | 0.277 | -1.950 | 1.660 |
| `variasi_ip` | 0.318 | 0.167 | 0.000 | 1.003 |
| `penurunan_ip_terbesar` | 0.592 | 0.448 | 0.000 | 2.310 |
| `n_mk_tidak_lulus` | 2.413 | 3.591 | 0.000 | 42.000 |
| `rasio_mk_tidak_lulus` | 0.074 | 0.098 | 0.000 | 0.763 |
| `n_mk_diulang` | 2.219 | 3.040 | 0.000 | 21.000 |
| `rasio_sks_lulus_target` | 0.946 | 0.133 | 0.222 | 1.069 |
| `n_mk_wajib_tertunda` | 1.220 | 2.570 | 0.000 | 24.000 |
| `rasio_skm` | 0.332 | 0.268 | 0.000 | 1.800 |
| `ipk_kumulatif` | 2.995 | 0.622 | 0.590 | 4.000 |

Parameter generator (`config/generator_a.yaml`):

```yaml
n: 3000
seed: 20261130
kemampuan:
  b0: 3.1
  b_r: 0.45
  b_sd: 0.25
tren:
  d_r: 0.06
  d_sd: 0.04
volatilitas:
  w0: 0.25
  w_r: 0.1
tau: 0.35
gagal:
  f0: -3.0
  f_r: 1.1
p_ulang: 0.7
p_perbaikan: 0.3
beban_target: 18
semester_pilihan_mulai: 5
observasi:
- 3
- 12
label:
  rendah_maks: 9
  sedang_maks: 14
eta: 0.07
portofolio:
  lambda: 5.0
  k_r: 0.3
  peluang_kategori:
    sertifikat: 0.3
    prestasi: 0.15
    workshop_seminar: 0.35
    organisasi: 0.2
  peluang_belum_terverifikasi: 0.1
  poin_skm:
    sertifikat: 15
    prestasi: 20
    workshop_seminar: 5
    organisasi: 10
```

sha256 dataset (sama dengan `python -m app.generate --model risiko`): `2af778b3b67024e4a9935ce814397eae6f5d5ce759fb95a7d6550fb8cc8e7359`

## 2. Metode

- Nested cross-validation: luar `StratifiedKFold(5, shuffle, seed)` untuk angka di bawah; dalam `StratifiedKFold(5)` untuk memilih hiperparameter (GridSearchCV, skor macro-F1).
- Decision Tree: grid `{'max_depth': [3, 4, 5], 'class_weight': [None, 'balanced']}`.
- Logistic Regression multinomial dengan StandardScaler di dalam Pipeline (skala di-fit per fold): grid `{'lr__C': [0.1, 1.0, 10.0], 'lr__class_weight': [None, 'balanced']}`.
- Baseline kelas mayoritas: `DummyClassifier(most_frequent)`.
- Baseline aturan (sekaligus fallback `rule_only`): {"tinggi": {"ipk_kumulatif_lt": 2.5, "rasio_sks_lulus_target_lt": 0.75, "n_mk_wajib_tertunda_gte": 4}, "sedang": {"ipk_kumulatif_lt": 3.0, "n_mk_diulang_gte": 2, "tren_ip_lt": -0.15}}; selain itu rendah.
- Semua kandidat dievaluasi pada fold luar yang sama. Confusion matrix dan F1 per kelas dari prediksi out-of-fold.

## 3. Hasil

SD di laporan ini adalah SD populasi antar-fold (ddof = 0); SD sampel (ddof = 1) sekitar 12 % lebih besar untuk 5 fold.

| Kandidat | Macro-F1 (rata-rata ± SD 5 fold) | Akurasi (rata-rata ± SD) |
|---|---|---|
| Decision Tree (model utama) | 0.730 ± 0.009 | 0.809 ± 0.009 |
| Logistic Regression multinomial (pembanding) | 0.694 ± 0.020 | 0.806 ± 0.016 |
| Baseline kelas mayoritas | 0.264 ± 0.000 | 0.656 ± 0.001 |
| Baseline aturan | 0.492 ± 0.016 | 0.515 ± 0.014 |

**Decision Tree vs baseline aturan:** selisih macro-F1 per fold +0.236, +0.246, +0.254, +0.229, +0.223 (rata-rata +0.238 ± 0.011); pohon lebih baik di 5 dari 5 fold.

Pohon **mengungguli** baseline aturan di semua fold.

**Decision Tree vs Logistic Regression:** selisih macro-F1 rata-rata +0.036 ± 0.022 (pohon lebih baik di 5 dari 5 fold).

Selisih macro-F1 per fold luar (fold yang sama untuk semua kandidat):

| Fold | Pohon − aturan | LR − aturan | Pohon − LR |
|---|---|---|---|
| 1 | +0.236 | +0.208 | +0.028 |
| 2 | +0.246 | +0.198 | +0.048 |
| 3 | +0.254 | +0.242 | +0.012 |
| 4 | +0.229 | +0.157 | +0.073 |
| 5 | +0.223 | +0.203 | +0.020 |
| Rata-rata ± SD | +0.238 ± 0.011 | +0.201 ± 0.027 | +0.036 ± 0.022 |
| Lebih baik di | 5/5 fold | 5/5 fold | 5/5 fold |

### Keterbatasan mode fallback `rule_only`

Baseline aturan (sekaligus fallback saat AI mati) cenderung **pesimis**: 900 dari 1969 mahasiswa berlabel Rendah diberi Sedang (out-of-fold). Sesuai keputusan pemilik ADV, aturan **tidak diubah** karena aturan yang sama dipakai sebagai baseline evaluasi; keterbatasan ini dicatat untuk mode fallback.

Hiperparameter terpilih per fold luar:

| Fold | Decision Tree | Logistic Regression |
|---|---|---|
| 1 | `{'class_weight': None, 'max_depth': 3}` | `{'lr__C': 10.0, 'lr__class_weight': None}` |
| 2 | `{'class_weight': None, 'max_depth': 3}` | `{'lr__C': 10.0, 'lr__class_weight': None}` |
| 3 | `{'class_weight': 'balanced', 'max_depth': 4}` | `{'lr__C': 1.0, 'lr__class_weight': None}` |
| 4 | `{'class_weight': None, 'max_depth': 3}` | `{'lr__C': 0.1, 'lr__class_weight': None}` |
| 5 | `{'class_weight': None, 'max_depth': 3}` | `{'lr__C': 10.0, 'lr__class_weight': None}` |

**Model final** (GridSearchCV pada seluruh data): `{'class_weight': None, 'max_depth': 3}`.

F1 per kelas (out-of-fold):

| Kelas | Decision Tree | Logistic Regression multinomial | Baseline kelas mayoritas | Baseline aturan |
|---|---|---|---|---|
| Rendah | 0.891 | 0.899 | 0.793 | 0.641 |
| Sedang | 0.610 | 0.547 | 0.000 | 0.282 |
| Tinggi | 0.689 | 0.636 | 0.000 | 0.554 |

Confusion matrix Decision Tree (model utama) (baris = label sebenarnya, kolom = prediksi, out-of-fold):

| Sebenarnya \ Prediksi | Rendah | Sedang | Tinggi |
|---|---|---|---|
| Rendah | 1809 | 145 | 15 |
| Sedang | 210 | 379 | 61 |
| Tinggi | 72 | 69 | 240 |

Confusion matrix Baseline aturan (baris = label sebenarnya, kolom = prediksi, out-of-fold):

| Sebenarnya \ Prediksi | Rendah | Sedang | Tinggi |
|---|---|---|---|
| Rendah | 985 | 900 | 84 |
| Sedang | 77 | 261 | 312 |
| Tinggi | 41 | 42 | 298 |

## 4. Model final (dipakai serving)

- Versi: `risk-a-v1` (DecisionTreeClassifier); artefak `ai-service/models/risk-a-v1.joblib` (sha256 `adafbb61dac93fb682feb231d7011b8f9ec266272fa046d2034a4bd213d1b9b2`).
- `spec_sha256` `5b2b685237788b441735bfba9dd47e7076e666203cc514d9fc7d8830145f015c`; hiperparameter `{'class_weight': None, 'max_depth': 3}`.
- Kedalaman aktual 3, 8 daun.

Kepentingan fitur (impurity, model final):

| Fitur | Kepentingan |
|---|---|
| `ip_rata_3_terakhir` | 0.690 |
| `ipk_kumulatif` | 0.231 |
| `n_mk_tidak_lulus` | 0.057 |
| `rasio_mk_tidak_lulus` | 0.014 |
| `variasi_ip` | 0.008 |

Struktur pohon:

```
|--- ip_rata_3_terakhir <= 2.422
|   |--- ipk_kumulatif <= 2.175
|   |   |--- ip_rata_3_terakhir <= 1.632
|   |   |   |--- class: Tinggi
|   |   |--- ip_rata_3_terakhir >  1.632
|   |   |   |--- class: Tinggi
|   |--- ipk_kumulatif >  2.175
|   |   |--- rasio_mk_tidak_lulus <= 0.260
|   |   |   |--- class: Sedang
|   |   |--- rasio_mk_tidak_lulus >  0.260
|   |   |   |--- class: Tinggi
|--- ip_rata_3_terakhir >  2.422
|   |--- n_mk_tidak_lulus <= 4.500
|   |   |--- ipk_kumulatif <= 2.655
|   |   |   |--- class: Rendah
|   |   |--- ipk_kumulatif >  2.655
|   |   |   |--- class: Rendah
|   |--- n_mk_tidak_lulus >  4.500
|   |   |--- variasi_ip <= 0.325
|   |   |   |--- class: Rendah
|   |   |--- variasi_ip >  0.325
|   |   |   |--- class: Sedang
```

## 5. Keterbatasan

- Data sintetis: struktur hubungan fitur-label ditanamkan oleh generator; skor tinggi berarti model memulihkan asumsi generator, bukan bukti akurasi pada mahasiswa nyata. Validasi dengan data nyata (anonim, berizin) diperlukan sebelum dipakai untuk keputusan.
- Noise label eta = 0.07 membatasi skor maksimum yang dapat dicapai.
- Generator A tidak mensimulasikan prasyarat MK, memakai batas 24 SKS di semester 1 (aplikasi: 15 bila belum ada IP), dan titik observasi s dibatasi semester lulus sehingga fitur hitungan (mis. `n_mk_tidak_lulus`) ikut bertambah dengan lama studi.
- Satu kurikulum (TIF-2020); hasil tidak berlaku untuk kurikulum lain tanpa membangkitkan ulang data dan melatih ulang.

## 6. Reproduksi

```powershell
docker build -t filkomhub-ai:dev ./ai-service
docker run --rm -v "${PWD}/ai-service:/srv" -v "${PWD}/app/Modules/Advisor/docs:/reports" filkomhub-ai:dev python train.py --model risiko --report /reports/evaluasi-model-a.md
```

Pustaka: {'python': '3.12.16', 'numpy': '2.1.3', 'scikit-learn': '1.5.2', 'joblib': '1.4.2'}.

