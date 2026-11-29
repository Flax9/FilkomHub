"""Aturan konsistensi label Model A (DEF-ADV-012): batas semester 9/10, SKS tepat 144, normalisasi."""

import json
from pathlib import Path

import numpy as np
import pytest

import train
from app import consistency
from app.features import risk_context
from app.serving import load_model
from app.spec import class_codes, load_spec

SPEC = load_spec()
CLASSES = class_codes(SPEC, "risiko")  # rendah, sedang, tinggi
P = np.array([0.6, 0.3, 0.1])


def ctx(sem, lulus=100, jalan=0):
    return {"semester_berjalan": sem, "sks_lulus": lulus, "sks_berjalan": jalan}


def test_parameter_aturan_dari_spec():
    r = consistency.rule(SPEC)
    assert r["semester_rendah_maks"] == 9
    assert r["min_sks"] == SPEC["shared"]["kurikulum"]["min_sks"] == 144
    assert r["kelas_dinolkan"] == "rendah"


@pytest.mark.parametrize("c,berlaku", [
    (ctx(8, 100, 0), False),          # semester 8: masih mungkin lulus <= 9
    (ctx(9, 120, 24), False),         # 120 + 24 = 144 tepat: masih mungkin
    (ctx(9, 120, 23), True),          # 143 < 144
    (ctx(9, 125, 6), True),           # pola Rani: skripsi saja
    (ctx(10, 144, 0), True),          # semester 10: lulus <= 9 mustahil apa pun SKS-nya
    (ctx(13, 140, 9), True),
])
def test_batas_semester_dan_sks(c, berlaku):
    assert (consistency.applies(SPEC, c) is not None) == berlaku


def test_normalisasi_proporsional_dan_argmax_baru():
    p, reason = consistency.adjust(SPEC, CLASSES, P, ctx(10))
    assert reason and "tidak lagi mungkin" in reason
    assert p[0] == 0.0
    assert p.sum() == pytest.approx(1.0)
    assert p[1] / p[2] == pytest.approx(P[1] / P[2])   # proporsi sedang:tinggi tetap 3:1
    assert np.argmax(p) == 1


def test_tanpa_aturan_probabilitas_tidak_berubah():
    p, reason = consistency.adjust(SPEC, CLASSES, P, ctx(9, 130, 18))
    assert reason is None and np.array_equal(p, P)


def test_seluruh_massa_di_rendah_dipindah_ke_sedang():
    p, _ = consistency.adjust(SPEC, CLASSES, np.array([1.0, 0.0, 0.0]), ctx(11))
    assert p.tolist() == [0.0, 1.0, 0.0]


def test_konteks_generator_a_sama_dengan_fungsi_aplikasi():
    """Generator menyediakan beban SKS semester observasi sebagai MK bernilai None."""
    spec, cfg, *_ = train.build_data("risiko", 200, None)
    from app import generator_a
    st = generator_a.generate(spec, cfg, n=200)
    contexts = train.risk_contexts(spec, cfg, 200, None)
    assert contexts == [risk_context(spec, s) for s in st]
    assert all(c["semester_berjalan"] == s["current_semester"] for c, s in zip(contexts, st))
    assert sum(c["sks_berjalan"] > 0 for c in contexts) / len(contexts) > 0.9


def test_aturan_tidak_pernah_menolak_label_laten_rendah():
    """Konsistensi dengan generator: mahasiswa yang benar-benar lulus <= 9 tidak pernah terkena aturan."""
    from app import generator_a
    st = generator_a.generate(SPEC, n=1500)
    for s in st:
        if s["label_laten"] == "rendah":
            assert consistency.applies(SPEC, risk_context(SPEC, s)) is None, s["id"]


def test_uji_kewajaran_model_a_6_dari_6_dengan_aturan(tmp_path):
    """Target DEF-ADV-012: Rani dan smt10_tertinggal tidak lagi Rendah."""
    m = load_model("risiko")
    spec, cfg, names, classes, X, y, _ = train.build_data("risiko", 300, None)
    from app.analysis import training_ranges
    rows = train.sanity("risiko", spec, names, classes, m.estimator, tmp_path, training_ranges(X, names))
    by_id = {r["id"]: r for r in rows}
    assert by_id["rani"]["prediksi"] != "rendah" and by_id["rani"]["penyesuaian"]
    assert by_id["smt10_tertinggal"]["prediksi"] != "rendah"
    assert all(r["sesuai"] for r in rows), [(r["id"], r["prediksi"], r["harapan"]) for r in rows if not r["sesuai"]]


def test_fixture_demo_rani_kena_aturan():
    rani = next(s for s in json.loads((Path(__file__).parent / "fixtures" / "demo_students.json").read_text(encoding="utf-8"))["mahasiswa"] if s["id"] == "rani")
    c = risk_context(SPEC, rani)
    assert c == {"semester_berjalan": 9, "sks_lulus": 125, "sks_berjalan": 6}
    assert consistency.applies(SPEC, c) is not None


def test_fixture_paritas_aturan_sesuai_implementasi():
    """rules_parity.json = acuan RuleOnlyAIAdapter (PHP). Bila gagal, aturan berubah: bangun ulang
    dengan python -m app.fixture_tool dan pastikan RuleOnlyParityTest (PHP) ikut lulus."""
    from app.fixture_tool import build_rules
    saved = json.loads((Path(__file__).parent / "fixtures" / "rules_parity.json").read_text(encoding="utf-8"))
    assert build_rules() == saved
