"""Bangkitkan dataset sintetis lalu tulis CSV fitur + label.

    python -m app.generate --model jalur  --out data/jalur.csv
    python -m app.generate --model risiko --out data/risiko.csv [--n 500] [--seed 1]

Mencetak sha256 berkas agar hasil dapat dibandingkan antarmesin (seed dan versi pustaka sama
=> berkas identik).
"""

from __future__ import annotations

import argparse
import csv
import hashlib
from pathlib import Path

from . import generator_a, generator_b
from .features import extract
from .spec import feature_names, load_spec

GENERATORS = {"jalur": generator_b, "risiko": generator_a}


def dataset(model: str, n: int | None = None, seed: int | None = None) -> tuple[list[str], list[list]]:
    spec = load_spec()
    names = feature_names(spec, model)
    rows = []
    for st in GENERATORS[model].generate(spec, n=n, seed=seed):
        feats = extract(spec, model, st)
        rows.append([st["id"]] + [repr(float(feats[k])) for k in names] + [st["label"], st["label_laten"]])
    return ["id", *names, "label", "label_laten"], rows


def main() -> None:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--model", choices=sorted(GENERATORS), required=True)
    p.add_argument("--out", required=True)
    p.add_argument("--n", type=int)
    p.add_argument("--seed", type=int)
    a = p.parse_args()

    header, rows = dataset(a.model, a.n, a.seed)
    out = Path(a.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    with open(out, "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f, lineterminator="\n")
        w.writerow(header)
        w.writerows(rows)
    digest = hashlib.sha256(out.read_bytes()).hexdigest()
    print(f"{a.model}: {len(rows)} baris -> {out} (sha256 {digest})")


if __name__ == "__main__":
    main()
