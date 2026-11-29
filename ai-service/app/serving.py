"""Pemuatan artefak dan prediksi untuk serving (dipakai app.main).

Model yang di-serve (keputusan pemilik ADV setelah review T3-T4):
- jalur  -> career-b-v2 (Logistic Regression). Rasionalisasi = faktor: kontribusi fitur k untuk
            kelas c = coef[c, k] * z_k (z = fitur terstandar oleh StandardScaler model).
- risiko -> risk-a-v2 (Decision Tree, 12 fitur; risk-a-v1 riwayat). Rasionalisasi = jalur keputusan (fitur, ambang, nilai, arah).
career-b-v1 (pohon) disimpan sebagai riwayat dan tidak di-serve.

Saat start, setiap artefak diperiksa: sha256 berkas = meta.artefak_sha256 dan meta.spec_sha256 =
hash spec saat ini. Bila tidak cocok, layanan gagal start (lebih aman daripada melayani model
yang dilatih dengan definisi fitur lain).
"""

from __future__ import annotations

import hashlib
import json
import math
import os
from dataclasses import dataclass
from pathlib import Path
from typing import Any

import joblib
import numpy as np

from . import consistency
from .spec import class_codes, feature_names, load_spec, model_hash

MODELS_DIR = Path(__file__).resolve().parent.parent / "models"
DEFAULT_VERSIONS = {"jalur": "career-b-v2", "risiko": "risk-a-v2"}
TOP_FACTORS = 3


class ArtifactError(RuntimeError):
    pass


@dataclass
class LoadedModel:
    model: str
    version: str
    estimator: Any
    meta: dict
    names: list[str]
    classes: list[str]
    labels: dict[str, str]
    feature_labels: dict[str, str]
    ranges: dict[str, tuple[float, float]]
    spec_sha256: str
    train_ranges: dict[str, dict[str, float]]


def warnings_for(m: LoadedModel, row: list[float]) -> list[dict]:
    """Fitur di luar rentang data latih (persentil 1-99): dasar kalimat 'keyakinan rendah' di UI."""
    out = []
    for k, v in zip(m.names, row):
        r = m.train_ranges.get(k)
        if r and not r["p1"] <= v <= r["p99"]:
            out.append({"fitur": k, "label": m.feature_labels[k], "nilai": v, "p1": r["p1"], "p99": r["p99"],
                        "arah": "di bawah" if v < r["p1"] else "di atas"})
    return out


def load_model(model: str, version: str | None = None, models_dir: Path | None = None, spec: dict | None = None) -> LoadedModel:
    spec = spec or load_spec()
    version = version or os.environ.get(f"AI_MODEL_{model.upper()}", DEFAULT_VERSIONS[model])
    base = (models_dir or MODELS_DIR) / version
    artifact, meta_path = base.with_suffix(".joblib"), base.with_suffix(".meta.json")
    if not artifact.exists() or not meta_path.exists():
        raise ArtifactError(f"Artefak {version} tidak ditemukan di {base.parent}.")

    meta = json.loads(meta_path.read_text(encoding="utf-8"))
    raw = artifact.read_bytes()
    if hashlib.sha256(raw).hexdigest() != meta["artefak_sha256"]:
        raise ArtifactError(f"sha256 {artifact.name} tidak sama dengan meta; artefak rusak atau diganti.")
    current = model_hash(spec, model)
    if meta["spec_sha256"] != current or meta["model"] != model:
        raise ArtifactError(f"{version} dilatih dengan spec lain ({meta['spec_sha256'][:12]} != {current[:12]}); latih ulang.")

    estimator = joblib.load(artifact)  # hanya artefak milik layanan ini, sudah diverifikasi sha256-nya
    fitur = spec["models"][model]["fitur"]
    return LoadedModel(
        model=model, version=version, estimator=estimator, meta=meta,
        names=feature_names(spec, model), classes=class_codes(spec, model),
        labels={k["kode"]: k["label"] for k in spec["models"][model]["kelas"]},
        feature_labels={f["nama"]: f["label"] for f in fitur},
        ranges={f["nama"]: (float(f["min"]), float(f["max"])) for f in fitur},
        spec_sha256=current,
        train_ranges=meta.get("rentang_latih") or {},
    )


def validate_features(m: LoadedModel, features: dict[str, float]) -> list[float]:
    """Nama fitur harus persis spec; nilai numerik terhingga dalam rentang. Mengembalikan urutan spec."""
    missing = [k for k in m.names if k not in features]
    extra = [k for k in features if k not in m.names]
    if missing or extra:
        raise ValueError(f"Fitur tidak sesuai spec: kurang {missing}, lebih {extra}.")
    row = []
    for k in m.names:
        v = features[k]
        if isinstance(v, bool) or not isinstance(v, (int, float)) or not math.isfinite(v):
            raise ValueError(f"Nilai fitur {k} harus angka terhingga.")
        lo, hi = m.ranges[k]
        if not lo <= v <= hi:
            raise ValueError(f"Nilai fitur {k} = {v} di luar rentang [{lo}, {hi}].")
        row.append(float(v))
    return row


def _probabilities(m: LoadedModel, X: np.ndarray) -> np.ndarray:
    proba = m.estimator.predict_proba(X)
    out = np.zeros((X.shape[0], len(m.classes)))
    out[:, m.estimator.classes_] = proba  # kelas di estimator = indeks kelas spec
    return out


def predict_career(m: LoadedModel, features: dict[str, float]) -> dict:
    row = validate_features(m, features)
    X = np.array([row])
    p = _probabilities(m, X)[0]
    order = np.argsort(-p, kind="stable")
    top, second = int(order[0]), int(order[1])

    scaler, lr = m.estimator.named_steps["scale"], m.estimator.named_steps["lr"]
    z = scaler.transform(X)[0]
    contrib = lr.coef_ * z  # [kelas, fitur]

    def factors(values: np.ndarray) -> list[dict]:
        # z dan rata_rata_latih (T9): arah fitur terhadap rata-rata data latih, untuk kalimat
        # "di atas/di bawah rata-rata data contoh" di Laravel. Tambahan, kontrak lama tetap.
        idx = np.argsort(-values, kind="stable")[:TOP_FACTORS]
        return [{"fitur": m.names[j], "label": m.feature_labels[m.names[j]], "nilai": row[j],
                 "kontribusi": round(float(values[j]), 4), "z": round(float(z[j]), 4),
                 "rata_rata_latih": round(float(scaler.mean_[j]), 4)} for j in idx]

    return {
        "model_version": m.version,
        "spec_sha256": m.spec_sha256,
        "kelas": m.classes[top],
        "label": m.labels[m.classes[top]],
        "probabilitas": {c: round(float(p[i]), 4) for i, c in enumerate(m.classes)},
        "faktor": factors(contrib[top]),
        "peringatan": warnings_for(m, row),
        "jalur_kedua": {
            "kelas": m.classes[second],
            "label": m.labels[m.classes[second]],
            "probabilitas": round(float(p[second]), 4),
            "selisih_probabilitas": round(float(p[top] - p[second]), 4),
            # Fitur yang paling membedakan jalur teratas dari jalur kedua (kontribusi teratas - kedua).
            "faktor_pembeda": factors(contrib[top] - contrib[second]),
        },
    }


def decision_path(m: LoadedModel, row: list[float]) -> list[dict]:
    tree = m.estimator.tree_
    nodes = m.estimator.decision_path(np.array([row])).indices
    steps = []
    for node in nodes:
        if tree.children_left[node] == tree.children_right[node]:  # daun
            continue
        j, threshold = int(tree.feature[node]), float(tree.threshold[node])
        steps.append({"fitur": m.names[j], "label": m.feature_labels[m.names[j]], "ambang": round(threshold, 4),
                      "nilai": row[j], "arah": "<=" if row[j] <= threshold else ">"})
    return steps


def predict_risk(m: LoadedModel, items: list[tuple[str, dict[str, float], dict[str, int]]]) -> dict:
    """Model A = pohon + aturan konsistensi label (DEF-ADV-012).

    `tingkat` dan `probabilitas` adalah hasil SETELAH aturan; `penyesuaian` berisi aturan yang
    diterapkan beserta tingkat dan probabilitas sebelum aturan (null bila aturan tidak berlaku).
    `jalur_keputusan` tetap jalur pohon (sebelum aturan).
    """
    spec = load_spec()
    rows = [validate_features(m, f) for _, f, _ in items]
    P = _probabilities(m, np.array(rows))
    hasil = []
    for (sid, _, ctx), row, p0 in zip(items, rows, P):
        p, reason = consistency.adjust(spec, m.classes, p0, ctx)
        k = int(np.argmax(p))
        adjusted = None
        if reason is not None:
            k0 = int(np.argmax(p0))
            adjusted = {"aturan": consistency.rule(spec)["nama"], "alasan": reason,
                        "tingkat_sebelum": m.classes[k0],
                        "probabilitas_sebelum": {c: round(float(p0[i]), 4) for i, c in enumerate(m.classes)}}
        hasil.append({"id": sid, "tingkat": m.classes[k], "label": m.labels[m.classes[k]],
                      "probabilitas": {c: round(float(p[i]), 4) for i, c in enumerate(m.classes)},
                      "penyesuaian": adjusted,
                      "jalur_keputusan": decision_path(m, row),
                      "peringatan": warnings_for(m, row)})
    return {"model_version": m.version, "spec_sha256": m.spec_sha256, "hasil": hasil}
