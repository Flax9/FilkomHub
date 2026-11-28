"""Statistik ringkas data sintetis (untuk review dan laporan).

    python -m app.stats --model jalur
    python -m app.stats --model risiko [--n 3000] [--seed 20261130]

Mencetak tabel Markdown: proporsi kelas (label dan laten), noise label teramati, statistik tiap
fitur, dan untuk risiko: persentase mahasiswa dengan MK diulang serta bukti batas SKS dipatuhi.
"""

from __future__ import annotations

import argparse
from collections import Counter

import numpy as np

from . import generator_a, generator_b
from .features import extract
from .spec import class_codes, feature_names, load_spec


def _fmt(x: float) -> str:
    return f"{x:.3f}"


def report(model: str, n: int | None = None, seed: int | None = None) -> str:
    spec = load_spec()
    gen = generator_b if model == "jalur" else generator_a
    students = gen.generate(spec, n=n, seed=seed)
    names = feature_names(spec, model)
    X = np.array([[extract(spec, model, s)[k] for k in names] for s in students], dtype=float)
    N = len(students)
    lines = [f"## Data sintetis model `{model}` (N = {N})", ""]

    lab = Counter(s["label"] for s in students)
    lat = Counter(s["label_laten"] for s in students)
    lines += ["| Kelas | Label (dengan noise) | Laten |", "|---|---|---|"]
    for k in class_codes(spec, model):
        lines.append(f"| {k} | {lab[k]} ({lab[k] / N:.1%}) | {lat[k]} ({lat[k] / N:.1%}) |")
    flipped = sum(1 for s in students if s["label"] != s["label_laten"])
    lines += ["", f"Noise label teramati: {flipped} ({flipped / N:.1%})", ""]

    lines += ["| Fitur | Rata-rata | SD | Min | P50 | Maks |", "|---|---|---|---|---|---|"]
    for j, k in enumerate(names):
        col = X[:, j]
        lines.append(f"| {k} | {_fmt(col.mean())} | {_fmt(col.std())} | {_fmt(col.min())} | {_fmt(np.median(col))} | {_fmt(col.max())} |")

    if model == "risiko":
        with_retake = sum(1 for s in students if len({c for c, _, _ in s["history"]}) < len(s["history"]))
        traces = [t for s in students for t in s["_sim"]["trace"]]
        over = sum(1 for t in traces if t["beban"] > t["batas"])
        at_cap = sum(1 for t in traces if t["beban"] == t["batas"])
        by_limit = Counter(t["batas"] for t in traces)
        max_by_limit = {lim: max(t["beban"] for t in traces if t["batas"] == lim) for lim in sorted(by_limit)}
        grad = Counter(s["_sim"]["lulus_semester"] for s in students)
        lines += [
            "",
            f"Mahasiswa dengan MK diulang (dalam riwayat teramati): {with_retake} ({with_retake / N:.1%})",
            f"Semester tersimulasi: {len(traces)}; beban > batas SKS: **{over}**; beban = batas: {at_cap}",
            "Beban maksimum per batas SKS: " + ", ".join(f"batas {k}: maks {v}" for k, v in max_by_limit.items()),
            "Semester lulus (simulasi lengkap): " + ", ".join(
                f"{k if k is not None else 'tidak lulus'}: {v}" for k, v in sorted(grad.items(), key=lambda kv: (kv[0] is None, kv[0] or 0))),
        ]
    return "\n".join(lines)


def main() -> None:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--model", choices=["jalur", "risiko"], required=True)
    p.add_argument("--n", type=int)
    p.add_argument("--seed", type=int)
    a = p.parse_args()
    print(report(a.model, a.n, a.seed))


if __name__ == "__main__":
    main()
