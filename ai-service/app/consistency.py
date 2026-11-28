"""Aturan konsistensi label Model A (DEF-ADV-012), post-processing setelah prediksi pohon.

Label "rendah" = lulus <= semester_rendah_maks (spec: models.risiko.aturan_konsistensi). Bila
konteks mahasiswa membuat itu mustahil, P(rendah) = 0 dan sisa probabilitas dinormalisasi
proporsional; tingkat = argmax baru. Dipakai SAMA oleh evaluasi (train.py), serving (app.serving),
dan diteruskan ke Laravel lewat respons ("penyesuaian").

Mustahil lulus <= semester_rendah_maks bila:
  - semester_berjalan > semester_rendah_maks, atau
  - semester_berjalan = semester_rendah_maks dan sks_lulus + sks_berjalan < min_sks.
"""

from __future__ import annotations

from typing import Any

import numpy as np


def rule(spec: dict) -> dict[str, Any]:
    r = spec["models"]["risiko"]["aturan_konsistensi"]
    return {**r, "min_sks": int(spec["shared"]["kurikulum"]["min_sks"])}


def applies(spec: dict, context: dict[str, int]) -> str | None:
    """Alasan aturan berlaku (kalimat), atau None."""
    r = rule(spec)
    sem, lim = int(context["semester_berjalan"]), int(r["semester_rendah_maks"])
    if sem > lim:
        return f"Semester berjalan {sem} > {lim}: lulus <= semester {lim} tidak lagi mungkin."
    total = int(context["sks_lulus"]) + int(context["sks_berjalan"])
    if sem == lim and total < r["min_sks"]:
        return (f"Semester berjalan {sem} dan SKS lulus {context['sks_lulus']} + SKS berjalan "
                f"{context['sks_berjalan']} = {total} < {r['min_sks']}: lulus <= semester {lim} tidak lagi mungkin.")
    return None


def adjust(spec: dict, classes: list[str], proba: np.ndarray, context: dict[str, int]) -> tuple[np.ndarray, str | None]:
    """Satu baris probabilitas -> (probabilitas setelah aturan, alasan atau None)."""
    reason = applies(spec, context)
    if reason is None:
        return proba, None
    k = classes.index(rule(spec)["kelas_dinolkan"])
    p = np.array(proba, dtype=float).copy()
    p[k] = 0.0
    rest = p.sum()
    if rest > 0:
        p = p / rest
    else:  # seluruh massa di kelas yang dinolkan: pindahkan ke kelas berikutnya
        p[min(k + 1, len(p) - 1)] = 1.0
    return p, reason


def adjust_matrix(spec: dict, classes: list[str], P: np.ndarray, contexts: list[dict[str, int]]) -> tuple[np.ndarray, np.ndarray]:
    """Banyak baris -> (probabilitas setelah aturan, mask baris yang disesuaikan)."""
    out = P.copy()
    mask = np.zeros(len(P), dtype=bool)
    for i, ctx in enumerate(contexts):
        out[i], reason = adjust(spec, classes, P[i], ctx)
        mask[i] = reason is not None
    return out, mask
