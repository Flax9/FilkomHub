"""Generator data sintetis Model A (risiko studi)."""

from collections import Counter

import pytest

from app import generator_a
from app.features import risk_features, semester_gpa
from app.generator_common import load_config
from app.spec import catalog, class_codes, credit_limit, load_spec

SPEC = load_spec()
CFG = load_config("a")
N = 800


@pytest.fixture(scope="module")
def data():
    return generator_a.generate(SPEC, n=N)


def test_deterministik_dengan_seed(data):
    assert generator_a.generate(SPEC, n=40) == data[:40]
    assert generator_a.generate(SPEC, n=40, seed=7) != generator_a.generate(SPEC, n=40, seed=8)


def test_mensimulasikan_pengulangan_mk(data):
    repeated = [s for s in data if len({c for c, _, _ in s["history"]}) < len(s["history"])]
    assert len(repeated) / N > 0.20
    # Pengulangan muncul sebagai pengambilan kedua MK yang sebelumnya E atau D/D+.
    cat = catalog(SPEC)
    for s in repeated[:50]:
        seen: dict[str, str] = {}
        for code, sem, grade in sorted(s["history"], key=lambda r: r[1]):
            if code in seen:
                assert seen[code] in ("E", "D", "D+"), (s["id"], code)
            seen[code] = grade
            assert code in cat


def test_batas_sks_dipatuhi_setiap_semester(data):
    """Batas dihitung ulang secara independen dari pengambilan simulasi (bukan dari trace)."""
    cat = catalog(SPEC)
    for s in data:
        sgpa = semester_gpa(SPEC, s["_sim"]["attempts"])
        load = Counter()
        for code, sem, _ in s["_sim"]["attempts"]:
            load[sem] += int(cat[code]["sks"])
        for t in s["_sim"]["trace"]:
            j = t["semester"]
            earlier = [k for k in sgpa if k < j]
            expected_limit = credit_limit(SPEC, sgpa[max(earlier)] if earlier else None)
            assert t["batas"] == expected_limit, (s["id"], t)
            assert load[j] == t["beban"] <= expected_limit, (s["id"], j, load[j], expected_limit)
    # IP rendah benar-benar membatasi beban.
    assert any(t["batas"] == 15 for s in data for t in s["_sim"]["trace"])


def test_fitur_hanya_dari_semester_sebelum_observasi(data):
    for s in data:
        cur = s["current_semester"]
        lo, hi = CFG["observasi"]
        assert lo <= cur <= max(lo, hi)
        if s["_sim"]["lulus_semester"]:
            assert cur <= max(lo, s["_sim"]["lulus_semester"])
        for _, sem, grade in s["history"]:
            assert sem <= cur
            assert (grade is None) == (sem == cur)


def test_label_dari_hasil_studi_dan_noise(data):
    for s in data:
        g = s["_sim"]["lulus_semester"]
        expected = "rendah" if g and g <= 9 else "sedang" if g and g <= 14 else "tinggi"
        assert s["label_laten"] == expected
    c = Counter(s["label_laten"] for s in data)
    assert all(c[k] > 0 for k in class_codes(SPEC, "risiko"))
    flipped = sum(1 for s in data if s["label"] != s["label_laten"])
    assert abs(flipped / N - CFG["eta"]) < 0.03


def test_risiko_laten_berkorelasi_dengan_hasil(data):
    mean_r = {k: sum(s["_sim"]["r"] for s in data if s["label_laten"] == k) / max(1, sum(1 for s in data if s["label_laten"] == k))
              for k in class_codes(SPEC, "risiko")}
    assert mean_r["rendah"] < mean_r["sedang"] < mean_r["tinggi"]


def test_fitur_dalam_rentang_spec(data):
    ranges = {f["nama"]: (f["min"], f["max"]) for f in SPEC["models"]["risiko"]["fitur"]}
    for s in data:
        for k, v in risk_features(SPEC, s).items():
            lo, hi = ranges[k]
            assert lo <= v <= hi, (s["id"], k, v)
