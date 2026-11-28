"""Spesifikasi fitur bersama (feature_spec.json) untuk generator, training, dan serving.

Hash per model dihitung dari JSON kanonik {spec_version, shared, model}. Laravel
(App\\Modules\\Advisor\\Services\\Ai\\FeatureSpec) memakai aturan kanonik yang sama:
kunci objek diurutkan, tanpa spasi, Unicode tidak di-escape, pecahan nol dipertahankan (4.0).
"""

from __future__ import annotations

import hashlib
import json
from decimal import ROUND_HALF_UP, Decimal
from functools import lru_cache
from pathlib import Path
from typing import Any

SPEC_PATH = Path(__file__).resolve().parent.parent / "feature_spec.json"

MODELS = ("jalur", "risiko")


@lru_cache(maxsize=4)
def load_spec(path: str | None = None) -> dict[str, Any]:
    with open(path or SPEC_PATH, encoding="utf-8") as f:
        return json.load(f)


def canonical(obj: Any) -> str:
    return json.dumps(obj, sort_keys=True, separators=(",", ":"), ensure_ascii=False)


def model_hash(spec: dict[str, Any], model: str) -> str:
    if model not in spec["models"]:
        raise KeyError(f"Model tidak dikenal: {model}")
    payload = {"spec_version": spec["spec_version"], "shared": spec["shared"], "model": spec["models"][model]}
    return hashlib.sha256(canonical(payload).encode("utf-8")).hexdigest()


def feature_names(spec: dict[str, Any], model: str) -> list[str]:
    return [f["nama"] for f in spec["models"][model]["fitur"]]


def class_codes(spec: dict[str, Any], model: str) -> list[str]:
    return [k["kode"] for k in spec["models"][model]["kelas"]]


def catalog(spec: dict[str, Any]) -> dict[str, dict[str, Any]]:
    """Kode MK -> {sks, semester, jenis, rumpun, prasyarat}."""
    return {mk["kode"]: mk for mk in spec["shared"]["kurikulum"]["mata_kuliah"]}


def round_half_up(value: float, digits: int = 2) -> float:
    """Sama dengan round() PHP (half away from zero, nilai positif). round() Python = banker's."""
    q = Decimal(1).scaleb(-digits)
    return float(Decimal(repr(value)).quantize(q, rounding=ROUND_HALF_UP))


def credit_limit(spec: dict[str, Any], previous_ip: float | None) -> int:
    """Batas SKS menurut IP semester sebelumnya (sama dengan StudyPlanValidator)."""
    if previous_ip is None:
        return int(spec["shared"]["batas_sks_semester_pertama"])
    for row in sorted(spec["shared"]["batas_sks_per_ip"], key=lambda r: -r["min_ip"]):
        if previous_ip >= row["min_ip"]:
            return int(row["max_credits"])
    return int(min(r["max_credits"] for r in spec["shared"]["batas_sks_per_ip"]))
