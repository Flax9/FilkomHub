"""Aturan sederhana: baseline evaluasi DAN fallback rule_only di Laravel (RuleOnlyAIAdapter, T7).

Model B (jalur): jalur dengan rumpun utama = rumpun berskor nilai_rumpun tertinggi
    (seri: urutan shared.rumpun_kompetensi).
Model A (risiko), keputusan pemilik ADV 29-11-2026:
    tinggi  bila ipk_kumulatif < 2,50 atau rasio_sks_lulus_target < 0,75 atau n_mk_wajib_tertunda >= 4
    sedang  bila ipk_kumulatif < 3,00 atau n_mk_diulang >= 2 atau tren_ip < -0,15
    rendah  selain itu
"""

from __future__ import annotations

import numpy as np
from sklearn.base import BaseEstimator, ClassifierMixin

RISK_RULE = {
    "tinggi": {"ipk_kumulatif_lt": 2.50, "rasio_sks_lulus_target_lt": 0.75, "n_mk_wajib_tertunda_gte": 4},
    "sedang": {"ipk_kumulatif_lt": 3.00, "n_mk_diulang_gte": 2, "tren_ip_lt": -0.15},
}


def career_rule(spec: dict, features: dict[str, float]) -> str:
    clusters = spec["shared"]["rumpun_kompetensi"]
    top = max(clusters, key=lambda k: (features[f"nilai_rumpun_{k}"], -clusters.index(k)))
    return next(k["kode"] for k in spec["models"]["jalur"]["kelas"] if k["rumpun_utama"] == top)


def _conditions(level: str, features: dict[str, float]) -> list[dict]:
    out = []
    for key, threshold in RISK_RULE[level].items():
        name, op = key.rsplit("_", 1)
        value = features[name]
        met = value < threshold if op == "lt" else value >= threshold
        if met:
            out.append({"fitur": name, "operator": "<" if op == "lt" else ">=", "ambang": threshold, "nilai": value})
    return out


def risk_rule_explained(features: dict[str, float]) -> tuple[str, list[dict]]:
    """Tingkat menurut aturan B.4 + kondisi yang terpenuhi (rasionalisasi mode fallback).

    Sama dengan RuleOnlyAIAdapter::riskRule() di Laravel (paritas: tests/fixtures/rules_parity.json).
    """
    for level in ("tinggi", "sedang"):
        met = _conditions(level, features)
        if met:
            return level, met
    return "rendah", []


def risk_rule(features: dict[str, float]) -> str:
    return risk_rule_explained(features)[0]


class RuleClassifier(ClassifierMixin, BaseEstimator):
    """Pembungkus scikit-learn agar aturan dievaluasi dengan fold CV yang sama dengan model."""

    def __init__(self, model: str = "jalur", feature_names: tuple = (), class_codes: tuple = (), spec: dict | None = None):
        self.model = model
        self.feature_names = feature_names
        self.class_codes = class_codes
        self.spec = spec

    def fit(self, X, y):
        self.classes_ = np.arange(len(self.class_codes))
        return self

    def predict(self, X):
        out = []
        for row in np.asarray(X):
            feats = dict(zip(self.feature_names, row))
            code = career_rule(self.spec, feats) if self.model == "jalur" else risk_rule(feats)
            out.append(self.class_codes.index(code))
        return np.asarray(out)
