"""Bangun ulang tests/fixtures/feature_parity.json dari feature_parity_input.json.

    python -m app.fixture_tool

Jalankan HANYA bila definisi fitur atau spec sengaja diubah; tes Python dan PHP memakai berkas
hasilnya sebagai acuan bersama (paritas). Berkas hasil memuat hash spec per model.
"""

from __future__ import annotations

import json
from pathlib import Path

from .features import extract, risk_context
from .spec import MODELS, load_spec, model_hash

FIXTURES = Path(__file__).resolve().parent.parent / "tests" / "fixtures"


def build() -> dict:
    spec = load_spec()
    data = json.loads((FIXTURES / "feature_parity_input.json").read_text(encoding="utf-8"))
    for st in data["mahasiswa"]:
        st["expected"] = {m: extract(spec, m, st) for m in MODELS}
        st["expected"]["konteks_risiko"] = risk_context(spec, st)
    return {
        "keterangan": "DIHASILKAN oleh python -m app.fixture_tool dari feature_parity_input.json. Jangan diedit manual.",
        "spec_version": spec["spec_version"],
        "spec_sha256": {m: model_hash(spec, m) for m in MODELS},
        "mahasiswa": data["mahasiswa"],
    }


def main() -> None:
    out = FIXTURES / "feature_parity.json"
    out.write_text(json.dumps(build(), indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"ditulis {out}")


if __name__ == "__main__":
    main()
