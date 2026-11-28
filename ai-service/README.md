# ai-service: lapisan AI modul Advisor (ADV)

Wilayah ADV (lihat `CONTRIBUTING.md`). Berisi spesifikasi fitur bersama, generator **data
sintetis**, dan (tahap berikutnya) training serta serving dua model:

| Model | Tugas | Kelas | Fitur |
|---|---|---|---|
| B `jalur` | Proyeksi jalur karier (ADV-F-05/06) | software_engineering, data_ai, jaringan_keamanan, sistem_informasi, uiux | 14 |
| A `risiko` | Prediksi risiko studi (pelengkap early warning C-2) | rendah, sedang, tinggi | 11 |

> **Data sintetis.** Seluruh data latih dibangkitkan oleh generator di folder ini, bukan data
> mahasiswa nyata. Angka evaluasi tidak boleh diklaim berlaku untuk mahasiswa nyata.

## Struktur

| Berkas | Isi |
|---|---|
| `feature_spec.json` | Spesifikasi fitur (nama, urutan, rentang, definisi) per model + aturan bersama (skala nilai, katalog TIF-2020, batas SKS). Dibaca Python **dan** Laravel (`App\Modules\Advisor\Services\Ai\FeatureSpec`). Hash per model mencegah training-serving skew. |
| `app/features.py` | Ekstraksi fitur dari data mentah; identik dengan `CareerFeatureExtractor` / `RiskFeatureExtractor` (PHP). |
| `app/generator_b.py`, `config/generator_b.yaml` | Generator Model B: jalur laten → kemampuan per rumpun → nilai huruf per MK + portofolio. |
| `app/generator_a.py`, `config/generator_a.yaml` | Generator Model A: risiko laten → lintasan IP, kegagalan, **pengulangan MK**, batas SKS per IP; label dari hasil studi simulasi. |
| `app/generate.py` | Tulis dataset CSV (fitur + label) dan sha256-nya. |
| `app/stats.py` | Statistik ringkas (proporsi kelas, statistik fitur, bukti batas SKS). |
| `app/fixture_tool.py` | Bangun ulang `tests/fixtures/feature_parity.json` (acuan paritas Python ↔ PHP). |

## Menjalankan (Docker, dari akar repo)

Build image sekali (atau setelah `requirements*.txt` berubah):

```bash
docker build -t filkomhub-ai:dev ./ai-service
```

PowerShell (Windows):

```powershell
docker run --rm -v "${PWD}/ai-service:/srv" filkomhub-ai:dev pytest -v
docker run --rm -v "${PWD}/ai-service:/srv" filkomhub-ai:dev python -m app.stats --model jalur
docker run --rm -v "${PWD}/ai-service:/srv" filkomhub-ai:dev python -m app.stats --model risiko
docker run --rm -v "${PWD}/ai-service:/srv" filkomhub-ai:dev python -m app.generate --model jalur --out data/jalur.csv
docker run --rm -v "${PWD}/ai-service:/srv" filkomhub-ai:dev python -m app.generate --model risiko --out data/risiko.csv
```

Git Bash (Windows) perlu `MSYS_NO_PATHCONV=1` dan path Windows:

```bash
MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W)/ai-service:/srv" filkomhub-ai:dev pytest -v
```

Linux/macOS: ganti `${PWD}` dengan `$(pwd)`.

Opsi generator: `--n` (jumlah mahasiswa) dan `--seed`. Tanpa opsi, nilai dari `config/*.yaml`.
`data/` tidak di-commit; dataset selalu dapat dibangkitkan ulang.

### Acuan reprodusibilitas

Dengan image ini (Python 3.12.16, numpy 2.1.3, scikit-learn 1.5.2) dan config bawaan:

| Perintah | sha256 CSV |
|---|---|
| `python -m app.generate --model jalur --out data/jalur.csv` (N 2.000, seed 20261129, dengan kemampuan umum `g_sd` 0,40) | `251db99a90296dd037c351c4d20f91231f0b095ab15668a5854c05be925cc5a7` |
| `python -m app.generate --model risiko --out data/risiko.csv` (N 3.000, seed 20261130) | `2af778b3b67024e4a9935ce814397eae6f5d5ce759fb95a7d6550fb8cc8e7359` |

Versi numpy berbeda dapat mengubah urutan bilangan acak, sehingga hash ikut berubah.
Hash `jalur` sebelum penambahan `g` (review T1–T2) adalah `7322aa28…b1c5be`.

## Training dan evaluasi (T3–T4)

```powershell
docker run --rm -v "${PWD}/ai-service:/srv" -v "${PWD}/app/Modules/Advisor/docs:/reports" filkomhub-ai:dev python train.py --model jalur  --report /reports/evaluasi-model-b.md
docker run --rm -v "${PWD}/ai-service:/srv" -v "${PWD}/app/Modules/Advisor/docs:/reports" filkomhub-ai:dev python train.py --model risiko --report /reports/evaluasi-model-a.md
```

Keluaran: `models/career-b-v1.{joblib,meta.json}`, `models/risk-a-v1.{joblib,meta.json}`, dan laporan
`app/Modules/Advisor/docs/evaluasi-model-{b,a}.md`. Nested CV (luar 5 fold untuk angka, dalam 5 fold
untuk hiperparameter); Decision Tree vs Logistic Regression vs baseline mayoritas vs baseline
aturan (`app/rules.py`, sama dengan fallback `rule_only`). Training reprodusibel:

| Artefak | sha256 |
|---|---|
| `models/career-b-v1.joblib` | `f2d16bd69a9feefcc633078f469cc1ac358b05942f9dc8be379f97c74346ff2c` |
| `models/risk-a-v1.joblib` | `adafbb61dac93fb682feb231d7011b8f9ec266272fa046d2034a4bd213d1b9b2` |

`data_sha256` di setiap `.meta.json` sama dengan sha256 CSV `app.generate` di atas.

Artefak `.joblib` hanya aman dimuat oleh layanan ini dengan versi scikit-learn yang sama
(1.5.2); jangan memuat berkas `.joblib` dari sumber lain.

**Model yang di-serve** (keputusan pemilik ADV setelah review T3–T4): Model B = **Logistic
Regression `career-b-v2`** (pohon `career-b-v1` kalah dari baseline aturan di 5/5 fold; disimpan
sebagai riwayat, tidak di-serve), Model A = **Decision Tree `risk-a-v1`**. Versi dapat diganti
lewat env `AI_MODEL_JALUR` / `AI_MODEL_RISIKO`.

## Serving (T5)

Service `ai-service` di `docker-compose.yml` (port **tidak** dibuka ke host; hanya container lain
di jaringan compose yang dapat memanggil `http://ai-service:8000`):

```powershell
docker compose up -d --build ai-service
docker compose ps ai-service                                  # status (healthy)
docker compose exec app curl -s http://ai-service:8000/health  # uji dari container app
docker compose run --rm ai-service pytest -v                   # semua tes Python
```

Saat start, kedua model dimuat sekali; layanan **gagal start** bila sha256 artefak tidak sama
dengan meta atau `spec_sha256` model tidak sama dengan spec saat ini.

| Endpoint | Masukan | Keluaran |
|---|---|---|
| `GET /health` | – | `status`, `spec_version`, per model: `model_version`, `algoritma`, `spec_sha256` |
| `POST /predict/jalur` | `{spec_sha256, fitur: {14 fitur}}` | `model_version`, `kelas`, `label`, `probabilitas` (5 jalur), `faktor` (3 kontribusi teratas: `fitur`, `label`, `nilai`, `kontribusi`), `jalur_kedua` (`kelas`, `probabilitas`, `selisih_probabilitas`, `faktor_pembeda`) |
| `POST /predict/risiko` | `{spec_sha256, items: [{id, fitur: {11 fitur}}]}` (1–500) | `model_version`, `hasil[]`: `id`, `tingkat`, `label`, `probabilitas` (3 kelas), `jalur_keputusan` (`fitur`, `label`, `ambang`, `nilai`, `arah`) |

Kode status: 409 bila `spec_sha256` berbeda (Laravel memakai fallback `rule_only`); 422 bila fitur
kurang/lebih, bukan angka, atau di luar rentang spec, atau ukuran batch di luar 1–500.

Kontribusi LR untuk kelas c = `coef[c, k] × z_k` (z = fitur terstandar). Kontribusi positif dapat
berasal dari fitur bernilai **rendah** bila koefisiennya negatif (mis. nilai pemrograman rendah
"mendukung" jalur Sistem Informasi relatif terhadap jalur lain); tampilan perlu menyatakannya.

### Paritas fitur dengan Laravel

`tests/fixtures/feature_parity.json` adalah acuan bersama: `pytest` (tests/test_features.py) dan
PHPUnit (`tests/Modules/Advisor/FeatureParityTest.php`) harus sama-sama lulus. Bila definisi
fitur sengaja diubah: ubah `feature_spec.json` / `app/features.py` dan extractor PHP, jalankan
`python -m app.fixture_tool`, lalu kedua rangkaian tes.

## Keterbatasan yang diketahui (dicatat juga di HANDOFF.md)

- Model B tidak mensimulasikan pengulangan MK; Model A tidak mensimulasikan prasyarat MK.
- Sertifikat tanpa rumpun tidak masuk fitur `n_sertifikat_*` (hanya `skm_total`).
- Generator A memakai batas 24 SKS untuk semester 1 (`batas_sks_semester_pertama`); aplikasi
  memberi batas 15 SKS bila belum ada IP.
- Satu kurikulum (TIF-2020) di spec.
