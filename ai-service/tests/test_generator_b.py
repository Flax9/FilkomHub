"""Generator data sintetis Model B (jalur karier)."""

from collections import Counter

import pytest

from app import generator_b
from app.features import career_features
from app.generator_common import load_config
from app.spec import catalog, class_codes, load_spec

SPEC = load_spec()
CFG = load_config("b")
N = 1200


@pytest.fixture(scope="module")
def data():
    return generator_b.generate(SPEC, n=N)


def test_deterministik_dengan_seed(data):
    # Seed sama -> urutan acak sama, jadi 50 mahasiswa pertama identik dengan dataset penuh.
    assert generator_b.generate(SPEC, n=50) == data[:50]
    assert generator_b.generate(SPEC, n=50, seed=1) == generator_b.generate(SPEC, n=50, seed=1)
    assert generator_b.generate(SPEC, n=50, seed=1) != generator_b.generate(SPEC, n=50, seed=2)


def test_proporsi_kelas_laten_mengikuti_pi(data):
    c = Counter(s["label_laten"] for s in data)
    for k, p in zip(class_codes(SPEC, "jalur"), CFG["pi"]):
        assert abs(c[k] / N - p) < 0.04, k


def test_noise_label_mendekati_eta(data):
    flipped = sum(1 for s in data if s["label"] != s["label_laten"])
    assert abs(flipped / N - CFG["eta"]) < 0.025


def test_format_mentah_dan_semester_berjalan(data):
    cat = catalog(SPEC)
    lo, hi = CFG["semester_berjalan"]
    for s in data:
        assert lo <= s["current_semester"] <= hi
        for code, sem, grade in s["history"]:
            assert code in cat
            assert sem <= s["current_semester"]
            # MK semester berjalan belum bernilai; semester sebelumnya bernilai.
            assert (grade is None) == (sem == s["current_semester"])
        codes = [c for c, _, _ in s["history"]]
        assert len(codes) == len(set(codes))     # Model B tidak mensimulasikan pengulangan


def test_fitur_dalam_rentang_spec(data):
    ranges = {f["nama"]: (f["min"], f["max"]) for f in SPEC["models"]["jalur"]["fitur"]}
    for s in data:
        for k, v in career_features(SPEC, s).items():
            lo, hi = ranges[k]
            assert lo <= v <= hi, (s["id"], k, v)


def test_sebaran_ipk_realistis(data):
    """Dengan kemampuan umum g (g_sd 0,40) SD IPK berada di 0,35-0,60 (tanpa g hanya ~0,21)."""
    ipk = [career_features(SPEC, s)["ipk_kumulatif"] for s in data]
    mean = sum(ipk) / len(ipk)
    sd = (sum((x - mean) ** 2 for x in ipk) / len(ipk)) ** 0.5
    assert 0.35 <= sd <= 0.60, sd


def test_rumpun_jalur_lebih_tinggi_pada_rata_rata(data):
    # Sanity generator: rata-rata nilai rumpun utama jalur laten > rata-rata rumpun lain.
    main = {k["kode"]: k["rumpun_utama"] for k in SPEC["models"]["jalur"]["kelas"]}
    for path, cluster in main.items():
        rows = [career_features(SPEC, s) for s in data if s["label_laten"] == path]
        own = sum(r[f"nilai_rumpun_{cluster}"] for r in rows) / len(rows)
        others = [sum(r[f"nilai_rumpun_{k}"] for r in rows) / len(rows) for k in main.values() if k != cluster]
        assert own > max(others), path
