"""Utilitas bersama generator data sintetis."""

from __future__ import annotations

from pathlib import Path
from typing import Any

import numpy as np
import yaml

CONFIG_DIR = Path(__file__).resolve().parent.parent / "config"


def load_config(name: str) -> dict[str, Any]:
    with open(CONFIG_DIR / f"generator_{name}.yaml", encoding="utf-8") as f:
        return yaml.safe_load(f)


def grade_from_point(spec: dict, point: float) -> str:
    """Bulatkan bobot kontinu ke nilai huruf terdekat (aplikasi hanya melihat huruf)."""
    scale = spec["shared"]["skala_nilai"]
    p = float(np.clip(point, 0.0, 4.0))
    return min(scale, key=lambda g: (abs(scale[g] - p), -scale[g]))


def flip_label(rng: np.random.Generator, label: int, n_classes: int, eta: float) -> int:
    """Noise label: dengan peluang eta, ganti ke kelas lain secara seragam."""
    if rng.random() >= eta:
        return label
    others = [k for k in range(n_classes) if k != label]
    return int(others[rng.integers(len(others))])


def unverified_status(rng: np.random.Generator, p: float) -> str:
    if rng.random() >= p:
        return "Terverifikasi"
    return "Menunggu" if rng.random() < 0.5 else "Ditolak"
