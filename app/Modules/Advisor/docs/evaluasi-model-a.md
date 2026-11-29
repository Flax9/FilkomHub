# Laporan evaluasi Model A: risiko studi (model + aturan konsistensi label) (`risk-a-v2`)

> **DATA SINTETIS.** Seluruh angka di laporan ini dihitung pada data yang dibangkitkan generator
> `ai-service/app/generator_a.py` dengan parameter di bawah,
> **bukan** data mahasiswa nyata. Angka ini mengukur seberapa baik model memulihkan struktur yang
> kita tanamkan sendiri di generator; **tidak boleh** diklaim sebagai akurasi terhadap mahasiswa nyata.

Dibuat oleh `python train.py --model risiko` pada 2026-11-28. N = 3000 mahasiswa sintetis, 12 fitur, 3 kelas, seed 20261130.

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
| `semester_selesai` | 5.163 | 2.256 | 2.000 | 11.000 |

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

sha256 dataset (sama dengan `python -m app.generate --model risiko`): `cd32dd1109bf20d0cfb0851505003ba1370f3da4d0dfb0326ef0955fc6bf243c`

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
| Decision Tree (model utama) | 0.722 ± 0.014 | 0.811 ± 0.006 |
| Logistic Regression multinomial (pembanding) | 0.695 ± 0.021 | 0.806 ± 0.014 |
| Baseline kelas mayoritas | 0.264 ± 0.000 | 0.656 ± 0.001 |
| Baseline aturan | 0.492 ± 0.016 | 0.515 ± 0.014 |

**Decision Tree vs baseline aturan:** selisih macro-F1 per fold +0.236, +0.210, +0.242, +0.240, +0.223 (rata-rata +0.230 ± 0.012); pohon lebih baik di 5 dari 5 fold.

Pohon **mengungguli** baseline aturan di semua fold.

**Decision Tree vs Logistic Regression:** selisih macro-F1 rata-rata +0.027 ± 0.028 (pohon lebih baik di 4 dari 5 fold).

Selisih macro-F1 per fold luar (fold yang sama untuk semua kandidat):

| Fold | Pohon − aturan | LR − aturan | Pohon − LR |
|---|---|---|---|
| 1 | +0.236 | +0.209 | +0.027 |
| 2 | +0.210 | +0.217 | -0.007 |
| 3 | +0.242 | +0.221 | +0.021 |
| 4 | +0.240 | +0.161 | +0.078 |
| 5 | +0.223 | +0.207 | +0.016 |
| Rata-rata ± SD | +0.230 ± 0.012 | +0.203 ± 0.022 | +0.027 ± 0.028 |
| Lebih baik di | 5/5 fold | 5/5 fold | 4/5 fold |

### Keterbatasan mode fallback `rule_only`

Baseline aturan (sekaligus fallback saat AI mati) cenderung **pesimis**: 900 dari 1969 mahasiswa berlabel Rendah diberi Sedang (out-of-fold). Sesuai keputusan pemilik ADV, aturan **tidak diubah** karena aturan yang sama dipakai sebagai baseline evaluasi; keterbatasan ini dicatat untuk mode fallback.

Hiperparameter terpilih per fold luar:

| Fold | Decision Tree | Logistic Regression |
|---|---|---|
| 1 | `{'class_weight': None, 'max_depth': 3}` | `{'lr__C': 1.0, 'lr__class_weight': None}` |
| 2 | `{'class_weight': None, 'max_depth': 4}` | `{'lr__C': 1.0, 'lr__class_weight': None}` |
| 3 | `{'class_weight': None, 'max_depth': 4}` | `{'lr__C': 10.0, 'lr__class_weight': None}` |
| 4 | `{'class_weight': None, 'max_depth': 4}` | `{'lr__C': 0.1, 'lr__class_weight': None}` |
| 5 | `{'class_weight': None, 'max_depth': 3}` | `{'lr__C': 10.0, 'lr__class_weight': None}` |

**Model final** (GridSearchCV pada seluruh data): `{'class_weight': None, 'max_depth': 3}`.

F1 per kelas (out-of-fold):

| Kelas | Decision Tree | Logistic Regression multinomial | Baseline kelas mayoritas | Baseline aturan |
|---|---|---|---|---|
| Rendah | 0.896 | 0.898 | 0.793 | 0.641 |
| Sedang | 0.605 | 0.547 | 0.000 | 0.282 |
| Tinggi | 0.666 | 0.642 | 0.000 | 0.554 |

Confusion matrix Decision Tree (model utama) (baris = label sebenarnya, kolom = prediksi, out-of-fold):

| Sebenarnya \ Prediksi | Rendah | Sedang | Tinggi |
|---|---|---|---|
| Rendah | 1837 | 117 | 15 |
| Sedang | 217 | 364 | 69 |
| Tinggi | 76 | 73 | 232 |

Confusion matrix Baseline aturan (baris = label sebenarnya, kolom = prediksi, out-of-fold):

| Sebenarnya \ Prediksi | Rendah | Sedang | Tinggi |
|---|---|---|---|
| Rendah | 985 | 900 | 84 |
| Sedang | 77 | 261 | 312 |
| Tinggi | 41 | 42 | 298 |

## 3a. Perbandingan v1 dan v2 (DEF-ADV-012)

**DEF-ADV-012** (Medium, ditemukan pada uji kewajaran prediksi data demo oleh Claude): `risk-a-v1` memprediksi Rani **rendah** 0,88, padahal label Rendah = lulus <= semester 9, sedangkan Rani sudah semester 9, kurang 19 SKS, dan semester ini hanya skripsi. Akar masalah: label didefinisikan dalam semester absolut, tetapi v1 tidak punya fitur posisi semester. Perbaikan: fitur `semester_selesai` (semester berjalan - 1) ditambahkan ke spec (konteks waktu yang dibutuhkan definisi label, bukan pemicu early warning); data, generator, dan parameter tidak diubah.

| Versi | Fitur | Hiperparameter | Macro-F1 pohon | Akurasi pohon | F1 Rendah | F1 Sedang | F1 Tinggi |
|---|---|---|---|---|---|---|---|
| `risk-a-v1` | 11 | `{'class_weight': None, 'max_depth': 3}` | 0.730 ± 0.009 | 0.809 | 0.891 | 0.610 | 0.689 |
| `risk-a-v2` | 12 | `{'class_weight': None, 'max_depth': 3}` | 0.722 ± 0.014 | 0.811 | 0.896 | 0.605 | 0.666 |

Prediksi v1 untuk setiap profil uji kewajaran ada di kolom v1 bagian 3e.

## 3a-2. Aturan konsistensi label (keputusan pemilik ADV, perbaikan DEF-ADV-012)

Model A yang di-serve adalah **model + aturan konsistensi label**: setelah prediksi pohon, P(Rendah) = 0 bila semester berjalan > 9, atau semester berjalan = 9 dan SKS lulus + SKS berjalan < 144 (min_sks dari spec); sisa probabilitas dinormalisasi proporsional, tingkat = argmax baru. Aturan diturunkan dari definisi label (Rendah = lulus <= semester 9), bukan disetel dari data. Konteks (semester berjalan, SKS lulus, SKS berjalan) dikirim terpisah dari fitur; generator A menyediakan konteks yang sama (beban SKS pada semester observasi).

Metrik out-of-fold **sebelum dan sesudah** aturan (fold luar yang sama):

| Kandidat | Macro-F1 | Akurasi | F1 Rendah | F1 Sedang | F1 Tinggi | Brier | ECE |
|---|---|---|---|---|---|---|---|
| Decision Tree | 0.722 ± 0.014 | 0.811 | 0.896 | 0.605 | 0.666 | 0.297 | 0.021 |
| Decision Tree + aturan **(di-serve)** | 0.728 ± 0.014 | 0.815 | 0.899 | 0.616 | 0.668 | 0.292 | 0.026 |
| Logistic Regression multinomial | 0.695 ± 0.021 | 0.806 | 0.898 | 0.547 | 0.642 | 0.309 | 0.055 |
| Logistic Regression multinomial + aturan | 0.709 ± 0.023 | 0.815 | 0.903 | 0.582 | 0.642 | 0.297 | 0.048 |

Aturan berlaku pada 9.1 % mahasiswa data latih. Di antara mereka, 14 berlabel Rendah (hanya mungkin lewat noise label eta), sehingga aturan dapat menurunkan skor pada sampel noise itu.

Confusion matrix Decision Tree + aturan (out-of-fold):

| Sebenarnya \ Prediksi | Rendah | Sedang | Tinggi |
|---|---|---|---|
| Rendah | 1837 | 117 | 15 |
| Sedang | 207 | 374 | 69 |
| Tinggi | 75 | 73 | 233 |

Bagian 3b (kalibrasi) dan 3c (uji perilaku) di bawah memakai probabilitas pohon **sebelum** aturan; kalibrasi sesudah aturan ada di tabel di atas. Aturan hanya memindahkan massa dari Rendah, sehingga arah uji perilaku P(Tinggi) tidak dapat memburuk karenanya.

## 3b. Kalibrasi (probabilitas out-of-fold)

Brier multikelas = rata-rata sum_c (p_c - y_c)^2 (0 = sempurna); pembanding = Brier bila selalu memprediksi proporsi kelas data latih. ECE = rata-rata tertimbang |keyakinan - akurasi| per bin. Keyakinan = probabilitas kelas terprediksi.

| Kandidat | Brier | Brier prior | ECE |
|---|---|---|---|
| Decision Tree (model utama) **(di-serve)** | 0.297 | 0.506 | 0.021 |
| Logistic Regression multinomial (pembanding) | 0.309 | 0.506 | 0.055 |

Tabel reliabilitas model yang di-serve (Decision Tree (model utama)):

| Bin keyakinan | n | Rata-rata keyakinan | Akurasi aktual | Selisih |
|---|---|---|---|---|
| 0.0-0.2 | 0 | – | – | – |
| 0.2-0.4 | 0 | – | – | – |
| 0.4-0.6 | 198 | 0.551 | 0.530 | -0.021 |
| 0.6-0.8 | 596 | 0.718 | 0.668 | -0.050 |
| 0.8-1.0 | 2206 | 0.888 | 0.875 | -0.013 |

Kalibrasi model yang di-serve: **baik (ECE < 0,05)**. Tidak ada kalibrasi ulang (Platt/isotonic) yang diterapkan.

## 3c. Uji perilaku (monotonik, ceteris paribus)

200 profil dasar diambil acak dari data latih; satu fitur diubah, fitur lain tetap (perubahan sengaja tidak konsisten dengan fitur turunan lain, untuk menguji fungsi model). Pelanggaran = probabilitas kelas sasaran turun.

| Perubahan | Kelas sasaran | Pelanggaran | Penurunan maks | Kenaikan rata-rata |
|---|---|---|---|---|
| `n_mk_tidak_lulus + 3` | Tinggi | 28/200 (14.0 %) | 0.019 | +0.004 |
| `ip_rata_3_terakhir - 0,5` | Tinggi | 0/200 (0.0 %) | 0.000 | +0.021 |
| `rasio_sks_lulus_target - 0,15` | Tinggi | 0/200 (0.0 %) | 0.000 | +0.000 |

Contoh pelanggaran terbesar per uji:

- `n_mk_tidak_lulus + 3`: P(Tinggi) 0.036 -> 0.017; profil: ip_rata_3_terakhir=2.85, tren_ip=0.077, variasi_ip=0.557, penurunan_ip_terbesar=1.84, n_mk_tidak_lulus=4, rasio_mk_tidak_lulus=0.0833, n_mk_diulang=4, rasio_sks_lulus_target=0.931, n_mk_wajib_tertunda=0, rasio_skm=0.25, ipk_kumulatif=3.08, semester_selesai=8

Untuk pohon, probabilitas adalah proporsi kelas di daun, sehingga perubahan satu fitur dapat memindahkan profil ke daun lain dengan proporsi Tinggi sedikit lebih kecil. Tes otomatis (`tests/test_behavior.py`) menganggap pelanggaran **berarti** bila P(Tinggi) turun lebih dari 0,05, dan mengizinkan paling banyak 5 % profil per uji; pelanggaran kecil di bawah itu tetap dilaporkan di tabel ini.

## 3d. Penjaga di luar distribusi

Rentang data latih per fitur (persentil 1 dan 99) disimpan di `.meta.json` (`rentang_latih`). Respons serving menambahkan `peringatan` berisi fitur di luar rentang itu.

Proporsi profil data latih yang akan mendapat >= 1 peringatan: **8.5 %** (acuan frekuensi peringatan; fitur hitungan dengan massa di 0 tidak pernah memicu batas bawah).

| Fitur | P1 | P99 |
|---|---|---|
| `ip_rata_3_terakhir` | 0.656 | 3.940 |
| `tren_ip` | -0.840 | 0.740 |
| `variasi_ip` | 0.025 | 0.740 |
| `penurunan_ip_terbesar` | 0.000 | 1.810 |
| `n_mk_tidak_lulus` | 0.000 | 17.000 |
| `rasio_mk_tidak_lulus` | 0.000 | 0.464 |
| `n_mk_diulang` | 0.000 | 14.000 |
| `rasio_sks_lulus_target` | 0.468 | 1.069 |
| `n_mk_wajib_tertunda` | 0.000 | 13.000 |
| `rasio_skm` | 0.000 | 1.150 |
| `ipk_kumulatif` | 1.360 | 3.920 |
| `semester_selesai` | 2.000 | 11.000 |

## 3e. Uji kewajaran

Harapan ditulis sebelum melihat hasil; model tidak diubah demi tabel ini.

| Profil | Deskripsi | Harapan | Prediksi model + aturan (keyakinan) | Sesuai | Di luar rentang | Sebelum aturan | Aturan berlaku | v1 |
|---|---|---|---|---|---|---|---|---|
| `rani` | Akun demo (Smt 9, kurang 19 SKS, smt ini hanya skripsi: lulus paling cepat smt 10 (label Sedang)) | Sedang | Sedang (0.70) | ya | – | Rendah (0.88) | ya | Rendah (0.88) |
| `andi` | Akun demo (Smt 13, IP 3 smt terakhir 1,33, 140/144 SKS: lulus smt 13-14 atau tidak lulus) | Sedang / Tinggi | Sedang (0.88) | ya | `semester_selesai` | Sedang (0.72) | ya | Sedang (0.72) |
| `ipk_tinggi_smt4` | Smt 4 berjalan; semua MK A/B+, tanpa MK gagal | Rendah | Rendah (0.88) | ya | – | Rendah (0.88) | – | Rendah (0.88) |
| `lancar_smt8` | Smt 8 berjalan; semua MK B, MK pilihan sesuai paket, tanpa MK gagal | Rendah | Rendah (0.88) | ya | `variasi_ip` | Rendah (0.88) | – | Rendah (0.88) |
| `smt11_banyak_gagal` | Smt 11 berjalan; nilai bawaan C, 8 MK wajib awal E (diulang dengan C), sedikit MK pilihan | Tinggi | Tinggi (0.59) | ya | – | Tinggi (0.57) | ya | Tinggi (0.57) |
| `smt10_tertinggal` | Smt 10 berjalan; nilai bawaan C+, 4 MK wajib E tidak diulang, MK pilihan minim | Sedang / Tinggi | Sedang (0.96) | ya | – | Rendah (0.54) | ya | Rendah (0.54) |

Sesuai harapan: 6 dari 6 profil.

## 4. Model final (dipakai serving)

- Versi: `risk-a-v2` (DecisionTreeClassifier); artefak `ai-service/models/risk-a-v2.joblib` (sha256 `3b20b728dc3c20319524f148288b7b17dc0d230ebaded8258871699049db509d`).
- `spec_sha256` `be462550a24896ad74b115322b2f2d266124b5612cf5f4bec643d003094a8a35`; hiperparameter `{'class_weight': None, 'max_depth': 3}`.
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

