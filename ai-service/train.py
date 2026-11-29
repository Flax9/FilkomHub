"""Training dan evaluasi Model B (jalur karier) dan Model A (risiko studi) pada DATA SINTETIS.

    python train.py --model jalur  --report /reports/evaluasi-model-b.md
    python train.py --model risiko --report /reports/evaluasi-model-a.md
    (opsional: --n, --seed, --folds, --out-dir; untuk tes cepat)

Prosedur (sama untuk kedua model):
- Data dibangkitkan generator (seed tetap), fitur dihitung app.features (sama dengan Laravel).
- Nested CV: luar StratifiedKFold(5) untuk angka laporan; dalam StratifiedKFold(5) untuk memilih
  hiperparameter (GridSearchCV, skor macro-F1), sehingga angka laporan tidak bias karena tuning.
- Kandidat: Decision Tree (max_depth 3-5; risiko juga class_weight) sebagai model utama karena
  rasionalisasi; Logistic Regression multinomial berskala (StandardScaler dalam Pipeline);
  baseline kelas mayoritas; baseline aturan (app.rules, sama dengan fallback rule_only).
- Model final (keputusan pemilik ADV setelah review T3-T4): Model B = Logistic Regression
  (career-b-v2; career-b-v1 pohon disimpan sebagai riwayat, tidak di-serve), Model A = Decision
  Tree (risk-a-v1). Hiperparameter final dipilih GridSearchCV pada seluruh data.
Keluaran: models/<versi>.joblib, models/<versi>.meta.json, dan laporan Markdown.
"""

from __future__ import annotations

import argparse
import hashlib
import io
import json
import platform
import sys
from datetime import date
from pathlib import Path

import joblib
import numpy as np
import sklearn
import yaml
from sklearn.dummy import DummyClassifier
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, confusion_matrix, f1_score
from sklearn.model_selection import GridSearchCV, StratifiedKFold
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.tree import DecisionTreeClassifier, export_text

from app import analysis, consistency, generator_a, generator_b
from app.features import extract, risk_context
from app.generate import dataset
from app.generator_common import load_config
from app.rules import RISK_RULE, RuleClassifier
from app.spec import class_codes, feature_names, load_spec, model_hash

ROOT = Path(__file__).resolve().parent
SETTINGS = {
    "jalur": {"version": "career-b-v2", "final": "lr", "generator": generator_b, "config": "b", "label": "Model B: jalur karier",
              "dt_grid": {"max_depth": [3, 4, 5]}, "lr_grid": {"lr__C": [0.1, 1.0, 10.0]}},
    "risiko": {"version": "risk-a-v2", "final": "dt", "generator": generator_a, "config": "a", "label": "Model A: risiko studi (model + aturan konsistensi label)",
               "dt_grid": {"max_depth": [3, 4, 5], "class_weight": [None, "balanced"]},
               "lr_grid": {"lr__C": [0.1, 1.0, 10.0], "lr__class_weight": [None, "balanced"]}},
}
ESTIMATORS = ["dt", "lr", "mayoritas", "aturan"]
NAMES = {"dt": "Decision Tree (model utama)", "lr": "Logistic Regression multinomial (pembanding)",
         "mayoritas": "Baseline kelas mayoritas", "aturan": "Baseline aturan"}


def build_data(model: str, n: int | None, seed: int | None):
    spec = load_spec()
    s = SETTINGS[model]
    cfg = load_config(s["config"])
    students = s["generator"].generate(spec, cfg, n=n, seed=seed)
    names, classes = feature_names(spec, model), class_codes(spec, model)
    X = np.array([[extract(spec, model, st)[k] for k in names] for st in students], dtype=float)
    y = np.array([classes.index(st["label"]) for st in students])
    latent = np.array([classes.index(st["label_laten"]) for st in students])
    return spec, cfg, names, classes, X, y, latent


def risk_contexts(spec: dict, cfg: dict, n: int | None, seed: int | None) -> list[dict[str, int]]:
    """Konteks aturan konsistensi label per mahasiswa (generator A dengan seed sama = data identik)."""
    return [risk_context(spec, st) for st in generator_a.generate(spec, cfg, n=n, seed=seed)]


def after_rule(spec, classes, y, res, contexts) -> dict[str, dict]:
    """Metrik out-of-fold SESUDAH aturan konsistensi label untuk dt dan lr (fold yang sama)."""
    out = {}
    for w in ("dt", "lr"):
        P, mask = consistency.adjust_matrix(spec, classes, res[w]["proba"], contexts)
        pred = P.argmax(axis=1)
        folds = res["_fold"]
        f1s = [f1_score(y[folds == f], pred[folds == f], average="macro", labels=range(len(classes)), zero_division=0)
               for f in sorted(set(folds.tolist()))]
        accs = [accuracy_score(y[folds == f], pred[folds == f]) for f in sorted(set(folds.tolist()))]
        out[w] = {"f1": f1s, "acc": accs, "proba": P, "oof": pred, "disesuaikan": mask,
                  "f1_per_kelas": f1_score(y, pred, average=None, labels=range(len(classes)), zero_division=0).tolist(),
                  "cm": confusion_matrix(y, pred, labels=range(len(classes))).tolist(),
                  "kalibrasi": analysis.calibration(y, P, len(classes))}
    return out


def make(model: str, which: str, spec: dict, names: list[str], classes: list[str], seed: int, folds: int):
    inner = StratifiedKFold(n_splits=folds, shuffle=True, random_state=seed)
    s = SETTINGS[model]
    if which == "dt":
        return GridSearchCV(DecisionTreeClassifier(random_state=seed), s["dt_grid"], cv=inner, scoring="f1_macro")
    if which == "lr":
        pipe = Pipeline([("scale", StandardScaler()), ("lr", LogisticRegression(max_iter=5000))])
        return GridSearchCV(pipe, s["lr_grid"], cv=inner, scoring="f1_macro")
    if which == "mayoritas":
        return DummyClassifier(strategy="most_frequent")
    return RuleClassifier(model=model, feature_names=tuple(names), class_codes=tuple(classes), spec=spec)


def evaluate(model, spec, names, classes, X, y, seed, folds):
    outer = StratifiedKFold(n_splits=folds, shuffle=True, random_state=seed)
    res = {w: {"f1": [], "acc": [], "oof": np.zeros_like(y), "params": [], "proba": np.zeros((len(y), len(classes)))} for w in ESTIMATORS}
    res["_fold"] = np.zeros(len(y), dtype=int)
    for fold, (train, test) in enumerate(outer.split(X, y)):
        res["_fold"][test] = fold
        for w in ESTIMATORS:
            est = make(model, w, spec, names, classes, seed, folds).fit(X[train], y[train])
            pred = est.predict(X[test])
            res[w]["oof"][test] = pred
            if w in ("dt", "lr"):  # probabilitas out-of-fold untuk kalibrasi
                p = est.predict_proba(X[test])
                res[w]["proba"][np.ix_(test, est.classes_)] = p
            res[w]["f1"].append(f1_score(y[test], pred, average="macro", labels=range(len(classes)), zero_division=0))
            res[w]["acc"].append(accuracy_score(y[test], pred))
            res[w]["params"].append(getattr(est, "best_params_", None))
    for w in ESTIMATORS:
        r = res[w]
        r["f1_per_kelas"] = f1_score(y, r["oof"], average=None, labels=range(len(classes)), zero_division=0).tolist()
        r["cm"] = confusion_matrix(y, r["oof"], labels=range(len(classes))).tolist()
    return res


def diagnostics_jalur(spec, names, X, y, seed, folds) -> dict[str, str]:
    """Eksperimen diagnostik Model B (tidak dipakai model final): pohon lebih dalam dan nilai relatif."""
    outer = StratifiedKFold(n_splits=folds, shuffle=True, random_state=seed)
    inner = StratifiedKFold(n_splits=folds, shuffle=True, random_state=seed)

    def nested(data, grid):
        scores = [f1_score(y[te], GridSearchCV(DecisionTreeClassifier(random_state=seed), grid, cv=inner, scoring="f1_macro")
                           .fit(data[tr], y[tr]).predict(data[te]), average="macro") for tr, te in outer.split(data, y)]
        return ms(scores)

    idx = [names.index(f"nilai_rumpun_{k}") for k in spec["shared"]["rumpun_kompetensi"]]
    rel = X.copy()
    rel[:, idx] = X[:, idx] - X[:, idx].mean(axis=1, keepdims=True)
    return {"dt_dalam": nested(X, {"max_depth": [6, 8, 10]}), "dt_relatif": nested(rel, {"max_depth": [3, 4, 5]})}


DEMO = ROOT / "tests" / "fixtures" / "demo_students.json"
# Harapan untuk akun demo (lihat laporan). Rani smt 9, kurang 19 SKS, smt ini hanya skripsi ->
# tidak mungkin lulus <= semester 9, jadi menurut definisi label paling wajar "sedang".
DEMO_EXPECT = {
    "jalur": {"rani": (["data_ai"], "Nilai Data & AI tertinggi (3,94) + sertifikat dan prestasi Data & AI"),
              "andi": (["sistem_informasi", "uiux"], "Tidak ada rumpun menonjol; tertinggi SI (2,76) lalu UI/UX (2,63)")},
    "risiko": {"rani": (["sedang"], "Smt 9, kurang 19 SKS, smt ini hanya skripsi: lulus paling cepat smt 10 (label Sedang)"),
               "andi": (["sedang", "tinggi"], "Smt 13, IP 3 smt terakhir 1,33, 140/144 SKS: lulus smt 13-14 atau tidak lulus")},
}


def sanity(model, spec, names, classes, final, out_dir: Path, ranges: dict) -> list[dict]:
    """Prediksi model final untuk akun demo dan profil buatan dengan harapan tertulis."""
    labels = {k["kode"]: k["label"] for k in spec["models"][model]["kelas"]}
    cases = []
    for st in json.loads(DEMO.read_text(encoding="utf-8"))["mahasiswa"]:
        harapan, alasan = DEMO_EXPECT[model][st["id"]]
        cases.append({"id": st["id"], "deskripsi": f"Akun demo ({alasan})", "harapan": harapan, "mahasiswa": st})
    cases += analysis.sanity_profiles(spec)[model]

    v1 = None
    if model == "risiko" and (out_dir / "risk-a-v1.joblib").exists():
        v1_meta = json.loads((out_dir / "risk-a-v1.meta.json").read_text(encoding="utf-8"))
        v1 = (joblib.load(out_dir / "risk-a-v1.joblib"), v1_meta["fitur"])

    rows = []
    for c in cases:
        feats = extract(spec, model, c["mahasiswa"])
        x = np.array([[feats[k] for k in names]])
        p0 = np.zeros(len(classes))
        p0[final.classes_] = final.predict_proba(x)[0]
        reason = None
        p = p0
        if model == "risiko":  # Model A = pohon + aturan konsistensi label (DEF-ADV-012)
            p, reason = consistency.adjust(spec, classes, p0, risk_context(spec, c["mahasiswa"]))
        k = int(np.argmax(p))
        row = {"id": c["id"], "deskripsi": c["deskripsi"], "harapan": c["harapan"], "prediksi": classes[k],
               "keyakinan": float(p[k]), "sesuai": classes[k] in c["harapan"],
               "probabilitas": {cl: float(v) for cl, v in zip(classes, p)},
               "di_luar_rentang": analysis.out_of_range(feats, ranges), "label_harapan": [labels[h] for h in c["harapan"]]}
        if model == "risiko":
            row["sebelum_aturan"] = {"prediksi": classes[int(np.argmax(p0))], "keyakinan": float(p0.max())}
            row["penyesuaian"] = reason
        if v1 is not None:
            est, v1_names = v1
            pv = np.zeros(len(classes))
            pv[est.classes_] = est.predict_proba(np.array([[feats[n] for n in v1_names]]))[0]
            row["v1"] = {"prediksi": classes[int(np.argmax(pv))], "keyakinan": float(pv.max())}
        rows.append(row)
    return rows


def sha256_bytes(b: bytes) -> str:
    return hashlib.sha256(b).hexdigest()


def data_sha(model: str, n, seed) -> str:
    header, rows = dataset(model, n, seed)
    buf = io.StringIO()
    import csv
    w = csv.writer(buf, lineterminator="\n")
    w.writerow(header)
    w.writerows(rows)
    return sha256_bytes(buf.getvalue().encode("utf-8"))


def ms(values) -> str:
    return f"{np.mean(values):.3f} ± {np.std(values):.3f}"


def report_md(model, spec, cfg, names, classes, X, y, latent, res, final, meta) -> str:
    s = SETTINGS[model]
    labels = {k["kode"]: k["label"] for k in spec["models"][model]["kelas"]}
    N, F = X.shape
    L = []
    L += [f"# Laporan evaluasi {s['label']} (`{s['version']}`)", ""]
    L += ["> **DATA SINTETIS.** Seluruh angka di laporan ini dihitung pada data yang dibangkitkan generator",
          "> `ai-service/app/" + ("generator_b.py" if model == "jalur" else "generator_a.py") + "` dengan parameter di bawah,",
          "> **bukan** data mahasiswa nyata. Angka ini mengukur seberapa baik model memulihkan struktur yang",
          "> kita tanamkan sendiri di generator; **tidak boleh** diklaim sebagai akurasi terhadap mahasiswa nyata.", ""]
    L += [f"Dibuat oleh `python train.py --model {model}` pada {meta['dilatih_pada']}. "
          f"N = {N} mahasiswa sintetis, {F} fitur, {len(classes)} kelas, seed {meta['generator']['seed']}.", ""]

    L += ["## 1. Data", "", "| Kelas | Label (dengan noise) | Laten (tanpa noise) |", "|---|---|---|"]
    for i, k in enumerate(classes):
        L.append(f"| {labels[k]} | {int((y == i).sum())} ({(y == i).mean():.1%}) | {int((latent == i).sum())} ({(latent == i).mean():.1%}) |")
    L += ["", f"Noise label teramati: {(y != latent).mean():.1%} (parameter eta = {cfg['eta']}).", ""]
    if model == "risiko":
        lat = {k: (latent == i).mean() for i, k in enumerate(classes)}
        L += ["**Penyimpangan dari target kasar rencana.** Rencana menyebut target kasar proporsi laten "
              "55/30/15 % (rendah/sedang/tinggi). Hasil generator dengan parameter awal yang disetujui adalah "
              f"{lat['rendah'] * 100:.1f}/{lat['sedang'] * 100:.1f}/{lat['tinggi'] * 100:.1f} %. Sesuai keputusan pemilik ADV, "
              "parameter **tidak disetel** demi proporsi atau skor. Akibatnya kelas Tinggi kecil, sehingga "
              "macro-F1 dan F1 kelas Tinggi lebih sensitif terhadap pembagian fold.", ""]
    L += ["Statistik fitur:", "", "| Fitur | Rata-rata | SD | Min | Maks |", "|---|---|---|---|---|"]
    for j, k in enumerate(names):
        L.append(f"| `{k}` | {X[:, j].mean():.3f} | {X[:, j].std():.3f} | {X[:, j].min():.3f} | {X[:, j].max():.3f} |")
    L += ["", "Parameter generator (`config/generator_" + s["config"] + ".yaml`):", "", "```yaml",
          yaml.safe_dump(cfg, sort_keys=False, allow_unicode=True).rstrip(), "```", ""]
    L += [f"sha256 dataset (sama dengan `python -m app.generate --model {model}`): `{meta['data_sha256']}`", ""]

    L += ["## 2. Metode", "",
          f"- Nested cross-validation: luar `StratifiedKFold({meta['folds']}, shuffle, seed)` untuk angka di bawah; "
          f"dalam `StratifiedKFold({meta['folds']})` untuk memilih hiperparameter (GridSearchCV, skor macro-F1).",
          f"- Decision Tree: grid `{s['dt_grid']}`.",
          f"- Logistic Regression multinomial dengan StandardScaler di dalam Pipeline (skala di-fit per fold): grid `{s['lr_grid']}`.",
          "- Baseline kelas mayoritas: `DummyClassifier(most_frequent)`.",
          ("- Baseline aturan: jalur dengan rumpun utama = rumpun `nilai_rumpun_*` tertinggi."
           if model == "jalur" else
           f"- Baseline aturan (sekaligus fallback `rule_only`): {json.dumps(RISK_RULE, ensure_ascii=False)}; selain itu rendah."),
          "- Semua kandidat dievaluasi pada fold luar yang sama. Confusion matrix dan F1 per kelas dari prediksi out-of-fold.", ""]

    L += ["## 3. Hasil", "", "SD di laporan ini adalah SD populasi antar-fold (ddof = 0); SD sampel (ddof = 1) sekitar 12 % lebih besar untuk 5 fold.", "",
          "| Kandidat | Macro-F1 (rata-rata ± SD 5 fold) | Akurasi (rata-rata ± SD) |", "|---|---|---|"]
    for w in ESTIMATORS:
        L.append(f"| {NAMES[w]} | {ms(res[w]['f1'])} | {ms(res[w]['acc'])} |")
    diff = np.array(res["dt"]["f1"]) - np.array(res["aturan"]["f1"])
    wins = int((diff > 0).sum())
    L += ["", f"**Decision Tree vs baseline aturan:** selisih macro-F1 per fold {', '.join(f'{d:+.3f}' for d in diff)} "
              f"(rata-rata {diff.mean():+.3f} ± {diff.std():.3f}); pohon lebih baik di {wins} dari {len(diff)} fold."]
    verdict = ("Pohon **mengungguli** baseline aturan di semua fold." if wins == len(diff) else
               "Pohon **tidak konsisten mengungguli** baseline aturan (lihat selisih per fold)." if wins > 0 else
               "Pohon **tidak mengungguli** baseline aturan di fold mana pun.")
    dl = np.array(res["dt"]["f1"]) - np.array(res["lr"]["f1"])
    L += ["", verdict, "", f"**Decision Tree vs Logistic Regression:** selisih macro-F1 rata-rata {dl.mean():+.3f} ± {dl.std():.3f} "
          f"(pohon lebih baik di {int((dl > 0).sum())} dari {len(dl)} fold).", ""]

    if "diagnostik" in meta:
        d = meta["diagnostik"]
        L += ["**Diagnostik: mengapa pohon tertinggal** (eksperimen tambahan, **tidak dipakai model final**; "
              "nested CV dan fold yang sama):", "",
              "| Varian Decision Tree | Macro-F1 |", "|---|---|",
              f"| max_depth 3-5, fitur spec (model utama) | {ms(res['dt']['f1'])} |",
              f"| max_depth 6-10, fitur spec | {d['dt_dalam']} |",
              f"| max_depth 3-5, nilai rumpun relatif (nilai_rumpun_k dikurangi rata-rata 5 rumpun) | {d['dt_relatif']} |", "",
              "Label jalur ditentukan oleh rumpun yang **relatif** paling kuat, sedangkan kemampuan umum `g` "
              "menggeser semua nilai rumpun seorang mahasiswa naik atau turun bersama. Pohon membelah pada ambang "
              "**absolut** satu fitur per simpul, sehingga perbandingan antarrumpun sulit diwakili dengan kedalaman <= 5; "
              "memperdalam pohon hampir tidak membantu, sedangkan fitur relatif membantu. Logistic Regression dan "
              "aturan rumpun tertinggi secara alami membandingkan antarrumpun. Perubahan fitur atau pilihan model "
              "adalah keputusan pemilik ADV dan belum diterapkan.", ""]

    dt_r, lr_r = np.array(res["dt"]["f1"]) - np.array(res["aturan"]["f1"]), np.array(res["lr"]["f1"]) - np.array(res["aturan"]["f1"])
    L += ["Selisih macro-F1 per fold luar (fold yang sama untuk semua kandidat):", "",
          "| Fold | Pohon − aturan | LR − aturan | Pohon − LR |", "|---|---|---|---|"]
    for i in range(len(dt_r)):
        L.append(f"| {i + 1} | {dt_r[i]:+.3f} | {lr_r[i]:+.3f} | {dl[i]:+.3f} |")
    L += [f"| Rata-rata ± SD | {dt_r.mean():+.3f} ± {dt_r.std():.3f} | {lr_r.mean():+.3f} ± {lr_r.std():.3f} | {dl.mean():+.3f} ± {dl.std():.3f} |",
          f"| Lebih baik di | {int((dt_r > 0).sum())}/{len(dt_r)} fold | {int((lr_r > 0).sum())}/{len(lr_r)} fold | {int((dl > 0).sum())}/{len(dl)} fold |", ""]

    if model == "jalur":
        L += ["### Keputusan model yang di-serve: Logistic Regression (`career-b-v2`)", "",
              "Keputusan pemilik ADV setelah review T3-T4 (29-11-2026):", "",
              "- Pohon (`career-b-v1`) kalah dari baseline aturan di semua fold. Bila pohon di-serve, mode AI-menyala "
              "akan lebih buruk daripada fallback `rule_only`.",
              "- Arsitektur Phase 1 menyebut \"decision tree atau logistic regression\"; keduanya kandidat yang "
              "direncanakan dan dievaluasi dalam nested CV yang sama, jadi pemilihan LR bukan model baru setelah melihat data uji.",
              "- `career-b-v1` disimpan sebagai riwayat di `ai-service/models/` dan **tidak di-serve**.", "",
              f"**Pada data sintetis, LR setara dengan baseline aturan, tidak signifikan lebih baik** (LR − aturan "
              f"{lr_r.mean():+.3f} ± {lr_r.std():.3f}, lebih baik di {int((lr_r > 0).sum())} dari {len(lr_r)} fold). "
              "Ini sesuai cara label dibentuk: jalur laten menentukan rumpun mana yang **relatif** paling kuat "
              "(μ[t, rumpun utama] tertinggi), sehingga aturan \"rumpun nilai tertinggi\" sudah hampir optimal untuk "
              "informasi nilai; LR membandingkan antarrumpun secara linear dan memperoleh hasil serupa. "
              "Nilai tambah LR dibanding aturan adalah (1) **probabilitas untuk kelima jalur** (proyeksi karier dan "
              "deteksi dua jalur yang berdekatan), dan (2) **pemanfaatan portofolio** (sertifikat per rumpun, prestasi), "
              "yang tidak dipakai aturan. Nilai tambahnya **bukan akurasi**.", "",
              "Rasionalisasi LR di serving: kontribusi fitur k untuk kelas c = `coef[c, k] × z_k`, dengan z_k fitur "
              "terstandar (StandardScaler model). Tiga kontribusi teratas kelas terprediksi dikirim beserta nilai asli "
              "dan label fitur; untuk jalur kedua dikirim selisih kontribusi (pembeda).", ""]
    else:
        cm = np.array(res["aturan"]["cm"])
        low, mid = classes.index("rendah"), classes.index("sedang")
        L += ["### Keterbatasan mode fallback `rule_only`", "",
              f"Baseline aturan (sekaligus fallback saat AI mati) cenderung **pesimis**: {cm[low, mid]} dari "
              f"{int(cm[low].sum())} mahasiswa berlabel Rendah diberi Sedang (out-of-fold). Sesuai keputusan pemilik ADV, "
              "aturan **tidak diubah** karena aturan yang sama dipakai sebagai baseline evaluasi; keterbatasan ini "
              "dicatat untuk mode fallback.", ""]

    L += ["Hiperparameter terpilih per fold luar:", "", "| Fold | Decision Tree | Logistic Regression |", "|---|---|---|"]
    for i, (pd, pl) in enumerate(zip(res["dt"]["params"], res["lr"]["params"]), 1):
        L.append(f"| {i} | `{pd}` | `{pl}` |")
    L += ["", f"**Model final** (GridSearchCV pada seluruh data): `{meta['hiperparameter']}`.", ""]

    L += ["F1 per kelas (out-of-fold):", "", "| Kelas | " + " | ".join(NAMES[w].split(" (")[0] for w in ESTIMATORS) + " |",
          "|---|" + "---|" * len(ESTIMATORS)]
    for i, k in enumerate(classes):
        L.append(f"| {labels[k]} | " + " | ".join(f"{res[w]['f1_per_kelas'][i]:.3f}" for w in ESTIMATORS) + " |")
    L.append("")
    for w in (("lr", "dt", "aturan") if s["final"] == "lr" else ("dt", "aturan")):
        L += [f"Confusion matrix {NAMES[w]} (baris = label sebenarnya, kolom = prediksi, out-of-fold):", "",
              "| Sebenarnya \\ Prediksi | " + " | ".join(labels[k] for k in classes) + " |",
              "|---|" + "---|" * len(classes)]
        for i, k in enumerate(classes):
            L.append(f"| {labels[k]} | " + " | ".join(str(v) for v in res[w]["cm"][i]) + " |")
        L.append("")

    L += analysis_sections(model, classes, labels, res, meta)

    L += ["## 4. Model final (dipakai serving)", "",
          f"- Versi: `{s['version']}` ({meta['algoritma']}); artefak `ai-service/models/{s['version']}.joblib` (sha256 `{meta['artefak_sha256']}`).",
          f"- `spec_sha256` `{meta['spec_sha256']}`; hiperparameter `{meta['hiperparameter']}`."]
    if s["final"] == "dt":
        L += [f"- Kedalaman aktual {final.get_depth()}, {final.get_n_leaves()} daun.", "",
              "Kepentingan fitur (impurity, model final):", "", "| Fitur | Kepentingan |", "|---|---|"]
        for k, v in sorted(zip(names, final.feature_importances_), key=lambda kv: -kv[1]):
            if v > 0:
                L.append(f"| `{k}` | {v:.3f} |")
        L += ["", "Struktur pohon:", "", "```", export_text(final, feature_names=names, decimals=3, class_names=[labels[k] for k in classes]).rstrip(), "```", ""]
    else:
        scaler, lr = final.named_steps["scale"], final.named_steps["lr"]
        L += ["", "Koefisien LR pada fitur terstandar (z = (x − rata-rata) / SD dari data latih); kontribusi = koefisien × z:", "",
              "| Fitur | Rata-rata | SD | " + " | ".join(labels[k] for k in classes) + " |",
              "|---|---|---|" + "---|" * len(classes)]
        for j, k in enumerate(names):
            L.append(f"| `{k}` | {scaler.mean_[j]:.3f} | {scaler.scale_[j]:.3f} | " + " | ".join(f"{lr.coef_[c, j]:+.3f}" for c in range(len(classes))) + " |")
        L += ["| (intersep) | | | " + " | ".join(f"{v:+.3f}" for v in lr.intercept_) + " |", ""]

    L += ["## 5. Keterbatasan", "",
          "- Data sintetis: struktur hubungan fitur-label ditanamkan oleh generator; skor tinggi berarti model memulihkan "
          "asumsi generator, bukan bukti akurasi pada mahasiswa nyata. Validasi dengan data nyata (anonim, berizin) diperlukan sebelum dipakai untuk keputusan.",
          f"- Noise label eta = {cfg['eta']} membatasi skor maksimum yang dapat dicapai.",
          ("- Generator B tidak mensimulasikan pengulangan MK; sertifikat tanpa rumpun tidak masuk fitur `n_sertifikat_*`."
           if model == "jalur" else
           "- Generator A tidak mensimulasikan prasyarat MK, memakai batas 24 SKS di semester 1 (aplikasi: 15 bila belum ada IP), "
           "dan titik observasi s dibatasi semester lulus sehingga fitur hitungan (mis. `n_mk_tidak_lulus`) ikut bertambah dengan lama studi."),
          "- Satu kurikulum (TIF-2020); hasil tidak berlaku untuk kurikulum lain tanpa membangkitkan ulang data dan melatih ulang.", ""]
    L += ["## 6. Reproduksi", "", "```powershell", "docker build -t filkomhub-ai:dev ./ai-service",
          f"docker run --rm -v \"${{PWD}}/ai-service:/srv\" -v \"${{PWD}}/app/Modules/Advisor/docs:/reports\" filkomhub-ai:dev python train.py --model {model} --report /reports/{Path(meta['laporan']).name}",
          "```", "", f"Pustaka: {meta['pustaka']}.", ""]
    return "\n".join(L)


def analysis_sections(model, classes, labels, res, meta) -> list[str]:
    """Bagian laporan: v1 vs v2 (risiko), kalibrasi, uji perilaku, penjaga distribusi, uji kewajaran."""
    served = meta["kalibrasi_di_serve"]
    L: list[str] = []

    if model == "risiko":
        v1_path = ROOT / "models" / "risk-a-v1.meta.json"
        L += ["## 3a. Perbandingan v1 dan v2 (DEF-ADV-012)", "",
              "**DEF-ADV-012** (Medium, ditemukan pada uji kewajaran prediksi data demo oleh Claude): `risk-a-v1` "
              "memprediksi Rani **rendah** 0,88, padahal label Rendah = lulus <= semester 9, sedangkan Rani sudah "
              "semester 9, kurang 19 SKS, dan semester ini hanya skripsi. Akar masalah: label didefinisikan dalam "
              "semester absolut, tetapi v1 tidak punya fitur posisi semester. Perbaikan: fitur `semester_selesai` "
              "(semester berjalan - 1) ditambahkan ke spec (konteks waktu yang dibutuhkan definisi label, bukan pemicu "
              "early warning); data, generator, dan parameter tidak diubah.", ""]
        if v1_path.exists():
            v1 = json.loads(v1_path.read_text(encoding="utf-8"))
            L += ["| Versi | Fitur | Hiperparameter | Macro-F1 pohon | Akurasi pohon | " + " | ".join(f"F1 {labels[k]}" for k in classes) + " |",
                  "|---|---|---|---|---|" + "---|" * len(classes)]
            for name, mt in (("risk-a-v1", v1), (meta["model_version"], meta)):
                e = mt["evaluasi"]["dt"]
                L.append(f"| `{name}` | {len(mt['fitur'])} | `{mt['hiperparameter']}` | {e['macro_f1_rata']:.3f} ± {e['macro_f1_sd']:.3f} | "
                         f"{e['akurasi_rata']:.3f} | " + " | ".join(f"{e['f1_per_kelas'][k]:.3f}" for k in classes) + " |")
            L += ["", "Prediksi v1 untuk setiap profil uji kewajaran ada di kolom v1 bagian 3e.", ""]

    if model == "risiko" and "evaluasi_dengan_aturan" in meta:
        r = meta["aturan_konsistensi"]
        L += ["## 3a-2. Aturan konsistensi label (keputusan pemilik ADV, perbaikan DEF-ADV-012)", "",
              f"Model A yang di-serve adalah **model + aturan konsistensi label**: setelah prediksi pohon, P(Rendah) = 0 "
              f"bila semester berjalan > {r['semester_rendah_maks']}, atau semester berjalan = {r['semester_rendah_maks']} dan "
              f"SKS lulus + SKS berjalan < {r['min_sks']} (min_sks dari spec); sisa probabilitas dinormalisasi proporsional, "
              "tingkat = argmax baru. Aturan diturunkan dari definisi label (Rendah = lulus <= semester "
              f"{r['semester_rendah_maks']}), bukan disetel dari data. Konteks (semester berjalan, SKS lulus, SKS berjalan) "
              "dikirim terpisah dari fitur; generator A menyediakan konteks yang sama (beban SKS pada semester observasi).", "",
              "Metrik out-of-fold **sebelum dan sesudah** aturan (fold luar yang sama):", "",
              "| Kandidat | Macro-F1 | Akurasi | " + " | ".join(f"F1 {labels[k]}" for k in classes) + " | Brier | ECE |",
              "|---|---|---|" + "---|" * len(classes) + "---|---|"]
        for w in ("dt", "lr"):
            e, cal = meta["evaluasi"][w], meta["kalibrasi"][w]
            a = meta["evaluasi_dengan_aturan"][w]
            tag = " **(di-serve)**" if w == served else ""
            L.append(f"| {NAMES[w].split(' (')[0]} | {e['macro_f1_rata']:.3f} ± {e['macro_f1_sd']:.3f} | {e['akurasi_rata']:.3f} | "
                     + " | ".join(f"{e['f1_per_kelas'][k]:.3f}" for k in classes) + f" | {cal['brier']:.3f} | {cal['ece']:.3f} |")
            L.append(f"| {NAMES[w].split(' (')[0]} + aturan{tag} | {a['macro_f1_rata']:.3f} ± {a['macro_f1_sd']:.3f} | {a['akurasi_rata']:.3f} | "
                     + " | ".join(f"{a['f1_per_kelas'][k]:.3f}" for k in classes) + f" | {a['kalibrasi']['brier']:.3f} | {a['kalibrasi']['ece']:.3f} |")
        a = meta["evaluasi_dengan_aturan"][served]
        L += ["", f"Aturan berlaku pada {a['disesuaikan_persen']:.1f} % mahasiswa data latih. Di antara mereka, "
                  f"{a['disesuaikan_label_rendah']} berlabel Rendah (hanya mungkin lewat noise label eta), sehingga aturan "
                  "dapat menurunkan skor pada sampel noise itu.", "",
              f"Confusion matrix {NAMES[served].split(' (')[0]} + aturan (out-of-fold):", "",
              "| Sebenarnya \\ Prediksi | " + " | ".join(labels[k] for k in classes) + " |", "|---|" + "---|" * len(classes)]
        for i, k in enumerate(classes):
            L.append(f"| {labels[k]} | " + " | ".join(str(v) for v in a["cm"][i]) + " |")
        L += ["", "Bagian 3b (kalibrasi) dan 3c (uji perilaku) di bawah memakai probabilitas pohon **sebelum** aturan; "
                  "kalibrasi sesudah aturan ada di tabel di atas. Aturan hanya memindahkan massa dari Rendah, sehingga "
                  "arah uji perilaku P(Tinggi) tidak dapat memburuk karenanya.", ""]

    L += ["## 3b. Kalibrasi (probabilitas out-of-fold)", "",
          "Brier multikelas = rata-rata sum_c (p_c - y_c)^2 (0 = sempurna); pembanding = Brier bila selalu memprediksi "
          "proporsi kelas data latih. ECE = rata-rata tertimbang |keyakinan - akurasi| per bin. Keyakinan = probabilitas kelas terprediksi.", "",
          "| Kandidat | Brier | Brier prior | ECE |", "|---|---|---|---|"]
    for w in ("dt", "lr"):
        c = meta["kalibrasi"][w]
        L.append(f"| {NAMES[w]}{' **(di-serve)**' if w == served else ''} | {c['brier']:.3f} | {c['brier_prior']:.3f} | {c['ece']:.3f} |")
    c = meta["kalibrasi"][served]
    L += ["", f"Tabel reliabilitas model yang di-serve ({NAMES[served]}):", "",
          "| Bin keyakinan | n | Rata-rata keyakinan | Akurasi aktual | Selisih |", "|---|---|---|---|---|"]
    for r in c["reliabilitas"]:
        if r["n"]:
            L.append(f"| {r['bin']} | {r['n']} | {r['keyakinan']:.3f} | {r['akurasi']:.3f} | {r['akurasi'] - r['keyakinan']:+.3f} |")
        else:
            L.append(f"| {r['bin']} | 0 | – | – | – |")
    verdict = ("baik (ECE < 0,05)" if c["ece"] < 0.05 else "cukup (ECE 0,05-0,10)" if c["ece"] < 0.10 else "buruk (ECE >= 0,10); kalibrasi ulang perlu diusulkan")
    L += ["", f"Kalibrasi model yang di-serve: **{verdict}**. Tidak ada kalibrasi ulang (Platt/isotonic) yang diterapkan.", ""]

    L += ["## 3c. Uji perilaku (monotonik, ceteris paribus)", "",
          "200 profil dasar diambil acak dari data latih; satu fitur diubah, fitur lain tetap (perubahan sengaja tidak "
          "konsisten dengan fitur turunan lain, untuk menguji fungsi model). Pelanggaran = probabilitas kelas sasaran turun.", "",
          "| Perubahan | Kelas sasaran | Pelanggaran | Penurunan maks | Kenaikan rata-rata |", "|---|---|---|---|---|"]
    for b in meta["uji_perilaku"]:
        L.append(f"| `{b['uji']}` | {labels[b['kelas']]} | {b['pelanggaran']}/{b['n']} ({b['persen']:.1f} %) | {b['penurunan_maks']:.3f} | {b['kenaikan_rata']:+.3f} |")
    bad = [b for b in meta["uji_perilaku"] if b["pelanggaran"]]
    if not bad:
        L += ["", "Tidak ada pelanggaran.", ""]
    else:
        L += ["", "Contoh pelanggaran terbesar per uji:", ""]
        for b in bad:
            ex = b["contoh"]
            L.append(f"- `{b['uji']}`: P({labels[b['kelas']]}) {ex['sebelum']:.3f} -> {ex['sesudah']:.3f}; profil: "
                     + ", ".join(f"{k}={v:.3g}" for k, v in ex["fitur"].items()))
        L.append("")
    if model == "risiko":
        L += ["Untuk pohon, probabilitas adalah proporsi kelas di daun, sehingga perubahan satu fitur dapat memindahkan "
              "profil ke daun lain dengan proporsi Tinggi sedikit lebih kecil. Tes otomatis (`tests/test_behavior.py`) "
              "menganggap pelanggaran **berarti** bila P(Tinggi) turun lebih dari 0,05, dan mengizinkan paling banyak "
              "5 % profil per uji; pelanggaran kecil di bawah itu tetap dilaporkan di tabel ini.", ""]
    else:
        L += ["Untuk LR multinomial, P(c) pasti tidak turun terhadap kenaikan fitur k bila koefisien kelas c untuk "
              "fitur k adalah yang terbesar di antara kelas. Syarat ini per uji:", "",
              "| Fitur | Koefisien kelas sasaran | Koefisien terbesar (kelas) | Syarat terpenuhi |", "|---|---|---|---|"]
        for b in meta["uji_perilaku"]:
            k = b["koefisien"]
            L.append(f"| `{b['uji'].split(' ')[0]}` | {k['koef_sasaran']:+.3f} | {k['koef_maks']:+.3f} ({labels[k['kelas_koef_maks']]}) | "
                     f"{'ya' if k['syarat_terpenuhi'] else '**tidak**'} |")
        L += ["", "Pelanggaran hanya terjadi pada uji yang syaratnya tidak terpenuhi: model tidak mempelajari fitur itu "
              "sebagai sinyal khas kelas sasarannya. Temuan ini dilaporkan, **tidak** diperbaiki dengan memaksa "
              "koefisien. Tes otomatis menganggap pelanggaran **berarti** bila probabilitas turun lebih dari 0,01.", ""]

    L += ["## 3d. Penjaga di luar distribusi", "",
          "Rentang data latih per fitur (persentil 1 dan 99) disimpan di `.meta.json` (`rentang_latih`). Respons serving "
          "menambahkan `peringatan` berisi fitur di luar rentang itu.", "",
          f"Proporsi profil data latih yang akan mendapat >= 1 peringatan: **{meta['peringatan_latih_persen']:.1f} %** "
          "(acuan frekuensi peringatan; fitur hitungan dengan massa di 0 tidak pernah memicu batas bawah).", "",
          "| Fitur | P1 | P99 |", "|---|---|---|"]
    for k, r in meta["rentang_latih"].items():
        L.append(f"| `{k}` | {r['p1']:.3f} | {r['p99']:.3f} |")
    L.append("")

    L += ["## 3e. Uji kewajaran", "", "Harapan ditulis sebelum melihat hasil; model tidak diubah demi tabel ini.", "",
          ("| Profil | Deskripsi | Harapan | Prediksi model + aturan (keyakinan) | Sesuai | Di luar rentang | Sebelum aturan | Aturan berlaku | v1 |"
           if model == "risiko" else "| Profil | Deskripsi | Harapan | Prediksi (keyakinan) | Sesuai | Di luar rentang |"),
          "|---|---|---|---|---|---|" + ("---|---|---|" if model == "risiko" else "")]
    for r in meta["uji_kewajaran"]:
        line = (f"| `{r['id']}` | {r['deskripsi']} | {' / '.join(r['label_harapan'])} | {labels[r['prediksi']]} ({r['keyakinan']:.2f}) | "
                f"{'ya' if r['sesuai'] else '**tidak**'} | {', '.join(f'`{x}`' for x in r['di_luar_rentang']) or '–'} |")
        if model == "risiko":
            sb = r["sebelum_aturan"]
            line += f" {labels[sb['prediksi']]} ({sb['keyakinan']:.2f}) | {'ya' if r['penyesuaian'] else '–'} |"
            line += f" {labels[r['v1']['prediksi']]} ({r['v1']['keyakinan']:.2f}) |" if "v1" in r else " – |"
        L.append(line)
    n_ok = sum(r["sesuai"] for r in meta["uji_kewajaran"])
    L += ["", f"Sesuai harapan: {n_ok} dari {len(meta['uji_kewajaran'])} profil.", ""]
    return L


def run(model: str, report: str | None, out_dir: str | None = None, n: int | None = None, seed: int | None = None, folds: int = 5) -> dict:
    spec, cfg, names, classes, X, y, latent = build_data(model, n, seed)
    seed_used = cfg["seed"] if seed is None else seed
    res = evaluate(model, spec, names, classes, X, y, seed_used, folds)

    final_kind = SETTINGS[model]["final"]
    search = make(model, final_kind, spec, names, classes, seed_used, folds).fit(X, y)
    final = search.best_estimator_

    out = Path(out_dir) if out_dir else ROOT / "models"
    out.mkdir(parents=True, exist_ok=True)
    version = SETTINGS[model]["version"]
    buf = io.BytesIO()
    joblib.dump(final, buf)
    (out / f"{version}.joblib").write_bytes(buf.getvalue())

    meta = {
        "model_version": version,
        "model": model,
        "algoritma": "DecisionTreeClassifier" if final_kind == "dt" else "LogisticRegression multinomial (StandardScaler + LogisticRegression)",
        "rasionalisasi": ("jalur_keputusan: fitur, ambang, nilai, arah pada simpul yang dilalui" if final_kind == "dt"
                          else "faktor: kontribusi = coef[c, k] * z_k (fitur terstandar), 3 teratas kelas terprediksi"),
        "hiperparameter": search.best_params_,
        "fitur": names,
        "kelas": classes,
        "spec_version": spec["spec_version"],
        "spec_sha256": model_hash(spec, model),
        "generator": {"berkas": f"config/generator_{SETTINGS[model]['config']}.yaml", "n": len(y), "seed": seed_used, "parameter": cfg},
        "data_sha256": data_sha(model, n, seed),
        "folds": folds,
        "evaluasi": {w: {"macro_f1_rata": float(np.mean(res[w]["f1"])), "macro_f1_sd": float(np.std(res[w]["f1"])),
                         "akurasi_rata": float(np.mean(res[w]["acc"])), "f1_per_kelas": dict(zip(classes, res[w]["f1_per_kelas"]))}
                     for w in ESTIMATORS},
        "artefak_sha256": sha256_bytes(buf.getvalue()),
        "pustaka": {"python": platform.python_version(), "numpy": np.__version__, "scikit-learn": sklearn.__version__, "joblib": joblib.__version__},
        "dilatih_pada": date.today().isoformat(),
        "laporan": report or "",
        "catatan": "Dilatih pada DATA SINTETIS; tidak diklaim akurat untuk mahasiswa nyata.",
    }
    if model == "jalur":
        meta["diagnostik"] = diagnostics_jalur(spec, names, X, y, seed_used, folds)
        meta["riwayat_tidak_di_serve"] = {"career-b-v1": "Decision Tree max_depth 5; kalah dari baseline aturan di 5/5 fold (review T3-T4)."}
    else:
        meta["riwayat_tidak_di_serve"] = {"risk-a-v1": "Decision Tree 11 fitur tanpa semester_selesai; DEF-ADV-012 (Rani semester 9 diprediksi rendah)."}

    # Kalibrasi (probabilitas out-of-fold kandidat yang di-serve dan pembandingnya).
    meta["kalibrasi"] = {w: analysis.calibration(y, res[w]["proba"], len(classes)) for w in ("dt", "lr")}
    meta["kalibrasi_di_serve"] = final_kind
    # Penjaga di luar distribusi: persentil 1 dan 99 data latih per fitur.
    meta["rentang_latih"] = analysis.training_ranges(X, names)
    meta["peringatan_latih_persen"] = analysis.flagged_share(X, names, meta["rentang_latih"]) * 100
    # Uji perilaku dan uji kewajaran model final.
    meta["uji_perilaku"] = analysis.behavior_checks(model, final, spec, X, names, classes)
    meta["uji_kewajaran"] = sanity(model, spec, names, classes, final, out, meta["rentang_latih"])
    if model == "risiko":
        # Evaluasi "model + aturan konsistensi label" pada probabilitas out-of-fold yang sama.
        after = after_rule(spec, classes, y, res, risk_contexts(spec, cfg, n, seed))
        meta["aturan_konsistensi"] = consistency.rule(spec)
        meta["evaluasi_dengan_aturan"] = {
            w: {"macro_f1_rata": float(np.mean(a["f1"])), "macro_f1_sd": float(np.std(a["f1"])),
                "akurasi_rata": float(np.mean(a["acc"])), "f1_per_kelas": dict(zip(classes, a["f1_per_kelas"])),
                "kalibrasi": a["kalibrasi"], "cm": a["cm"], "disesuaikan_persen": float(a["disesuaikan"].mean() * 100),
                "disesuaikan_label_rendah": int(((y == classes.index("rendah")) & a["disesuaikan"]).sum())}
            for w, a in after.items()}
        meta["model_di_serve"] = f"{version} + aturan konsistensi label"
    (out / f"{version}.meta.json").write_text(json.dumps(meta, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    if report:
        Path(report).write_text(report_md(model, spec, cfg, names, classes, X, y, latent, res, final, meta) + "\n", encoding="utf-8")
    return {"meta": meta, "res": res, "final": final}


def main() -> None:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--model", choices=sorted(SETTINGS), required=True)
    p.add_argument("--report")
    p.add_argument("--out-dir")
    p.add_argument("--n", type=int)
    p.add_argument("--seed", type=int)
    p.add_argument("--folds", type=int, default=5)
    a = p.parse_args()
    r = run(a.model, a.report, a.out_dir, a.n, a.seed, a.folds)
    m = r["meta"]
    print(f"{m['model_version']}: {m['hiperparameter']} | macro-F1 " + ", ".join(
        f"{w} {m['evaluasi'][w]['macro_f1_rata']:.3f}±{m['evaluasi'][w]['macro_f1_sd']:.3f}" for w in ESTIMATORS)
        + f" | artefak {m['artefak_sha256'][:12]}", file=sys.stdout)


if __name__ == "__main__":
    main()
