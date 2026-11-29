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


def build_rules() -> dict:
    """Kasus batas aturan fallback rule_only: jalur (rumpun tertinggi), risiko (B.4), dan aturan
    konsistensi label. Acuan paritas RuleOnlyAIAdapter (Laravel)."""
    import numpy as np

    from . import consistency
    from .rules import career_rule, risk_rule_explained
    from .spec import class_codes

    spec = load_spec()
    parity = build()["mahasiswa"]
    base_c = parity[0]["expected"]["jalur"]
    base_r = parity[0]["expected"]["risiko"]
    zeros_c = {k: 0.0 for k in base_c}

    career = [{"id": s["id"], "fitur": s["expected"]["jalur"]} for s in parity]
    career += [
        {"id": "seri_si_uiux", "fitur": zeros_c | {"nilai_rumpun_sistem_informasi": 3.0, "nilai_rumpun_uiux": 3.0}},
        {"id": "semua_nol", "fitur": zeros_c},
        {"id": "jaringan_tertinggi", "fitur": zeros_c | {"nilai_rumpun_jaringan_keamanan": 3.9, "nilai_rumpun_data_ai": 3.89}},
    ]
    for c in career:
        c["expected"] = career_rule(spec, c["fitur"])

    rendah = base_r | {"ipk_kumulatif": 3.4, "rasio_sks_lulus_target": 1.0, "n_mk_wajib_tertunda": 0, "n_mk_diulang": 0, "tren_ip": 0.0}
    variants = {
        "rendah": {}, "ipk_2_49": {"ipk_kumulatif": 2.49}, "ipk_2_50": {"ipk_kumulatif": 2.5}, "ipk_2_99": {"ipk_kumulatif": 2.99},
        "ipk_3_00": {"ipk_kumulatif": 3.0}, "rasio_0_74": {"rasio_sks_lulus_target": 0.74}, "rasio_0_75": {"rasio_sks_lulus_target": 0.75},
        "tertunda_3": {"n_mk_wajib_tertunda": 3}, "tertunda_4": {"n_mk_wajib_tertunda": 4}, "diulang_1": {"n_mk_diulang": 1},
        "diulang_2": {"n_mk_diulang": 2}, "tren_-0_16": {"tren_ip": -0.16}, "tren_-0_15": {"tren_ip": -0.15},
        "gabungan_tinggi": {"ipk_kumulatif": 2.1, "rasio_sks_lulus_target": 0.6, "n_mk_wajib_tertunda": 5},
    }
    contexts = {
        "smt8": {"semester_berjalan": 8, "sks_lulus": 120, "sks_berjalan": 18},
        "smt9_144": {"semester_berjalan": 9, "sks_lulus": 138, "sks_berjalan": 6},
        "smt9_143": {"semester_berjalan": 9, "sks_lulus": 137, "sks_berjalan": 6},
        "smt10": {"semester_berjalan": 10, "sks_lulus": 140, "sks_berjalan": 10},
    }
    classes = class_codes(spec, "risiko")
    risk = []
    for vid, override in variants.items():
        for cid, ctx in contexts.items():
            feats = rendah | override
            level, met = risk_rule_explained(feats)
            onehot = np.eye(len(classes))[classes.index(level)]
            p, reason = consistency.adjust(spec, classes, onehot, ctx)
            risk.append({"id": f"{vid}/{cid}", "fitur": feats, "konteks": ctx,
                         "expected": {"tingkat_aturan": level, "kondisi": met,
                                      "tingkat": classes[int(np.argmax(p))], "alasan_konsistensi": reason}})
    for s in parity:
        level, met = risk_rule_explained(s["expected"]["risiko"])
        ctx = s["expected"]["konteks_risiko"]
        onehot = np.eye(len(classes))[classes.index(level)]
        p, reason = consistency.adjust(spec, classes, onehot, ctx)
        risk.append({"id": s["id"], "fitur": s["expected"]["risiko"], "konteks": ctx,
                     "expected": {"tingkat_aturan": level, "kondisi": met, "tingkat": classes[int(np.argmax(p))], "alasan_konsistensi": reason}})
    return {"keterangan": "DIHASILKAN oleh python -m app.fixture_tool. Acuan paritas aturan fallback rule_only "
                          "(app/rules.py + app/consistency.py) dengan RuleOnlyAIAdapter (Laravel). Jangan diedit manual.",
            "jalur": career, "risiko": risk}


def main() -> None:
    out = FIXTURES / "feature_parity.json"
    out.write_text(json.dumps(build(), indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"ditulis {out}")
    rules = FIXTURES / "rules_parity.json"
    rules.write_text(json.dumps(build_rules(), indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"ditulis {rules}")


if __name__ == "__main__":
    main()
