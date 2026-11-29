"""Training dan evaluasi (T3-T4) pada dataset kecil, serta aturan baseline/fallback."""

import json

import joblib
import pytest

import train
from app.rules import career_rule, risk_rule
from app.spec import class_codes, feature_names, load_spec, model_hash

SPEC = load_spec()


@pytest.fixture(scope="module", params=["jalur", "risiko"])
def trained(request, tmp_path_factory):
    model = request.param
    out = tmp_path_factory.mktemp(model)
    report = out / "laporan.md"
    result = train.run(model, str(report), str(out), n=400, folds=3)
    return model, out, report, result


def test_artefak_dan_meta(trained):
    model, out, _, result = trained
    meta = json.loads((out / f"{train.SETTINGS[model]['version']}.meta.json").read_text(encoding="utf-8"))
    assert meta["model_version"] == train.SETTINGS[model]["version"]
    assert meta["spec_sha256"] == model_hash(SPEC, model)
    assert meta["fitur"] == feature_names(SPEC, model)
    assert meta["kelas"] == class_codes(SPEC, model)
    assert set(meta["evaluasi"]) == {"dt", "lr", "mayoritas", "aturan"}
    assert "SINTETIS" in meta["catatan"]

    clf = joblib.load(out / f"{train.SETTINGS[model]['version']}.joblib")
    assert clf.n_features_in_ == len(meta["fitur"])
    assert sorted(clf.classes_.tolist()) == list(range(len(meta["kelas"])))
    if model == "jalur":
        # Keputusan pemilik ADV: Model B di-serve sebagai LR (career-b-v2).
        assert meta["model_version"] == "career-b-v2"
        assert meta["algoritma"].startswith("LogisticRegression")
        assert meta["hiperparameter"]["lr__C"] in (0.1, 1.0, 10.0)
        assert list(clf.named_steps) == ["scale", "lr"]
        assert "career-b-v1" in meta["riwayat_tidak_di_serve"]
    else:
        assert meta["model_version"] == "risk-a-v2"
        assert "risk-a-v1" in meta["riwayat_tidak_di_serve"]
        assert "semester_selesai" in meta["fitur"]
        assert meta["hiperparameter"]["max_depth"] in (3, 4, 5)
        assert clf.get_depth() <= meta["hiperparameter"]["max_depth"]


def test_training_reprodusibel(trained, tmp_path):
    model, out, _, result = trained
    again = train.run(model, None, str(tmp_path), n=400, folds=3)
    assert again["meta"]["artefak_sha256"] == result["meta"]["artefak_sha256"]
    assert again["meta"]["evaluasi"] == result["meta"]["evaluasi"]


def test_laporan_memuat_baseline_confusion_dan_peringatan(trained):
    model, _, report, _ = trained
    text = report.read_text(encoding="utf-8")
    for needle in ("DATA SINTETIS", "Baseline kelas mayoritas", "Baseline aturan", "Logistic Regression",
                   "Confusion matrix", "F1 per kelas", "Decision Tree vs baseline aturan", "LR − aturan"):
        assert needle in text, needle
    # Model final: pohon (risiko) atau koefisien LR (jalur).
    assert ("Struktur pohon" in text) == (model == "risiko")
    assert ("Koefisien LR" in text) == (model == "jalur")
    if model == "risiko":
        assert "55/30/15" in text and "tidak disetel" in text
        assert "fallback" in text and "pesimis" in text
    else:
        assert "Logistic Regression (`career-b-v2`)" in text and "bukan akurasi" in text


def test_aturan_jalur_rumpun_tertinggi_dan_seri():
    base = {f: 0.0 for f in feature_names(SPEC, "jalur")}
    assert career_rule(SPEC, base | {"nilai_rumpun_data_ai": 3.9, "nilai_rumpun_pemrograman": 3.8}) == "data_ai"
    assert career_rule(SPEC, base | {"nilai_rumpun_uiux": 3.0, "nilai_rumpun_sistem_informasi": 3.0}) == "sistem_informasi"


@pytest.mark.parametrize("feats,expected", [
    ({"ipk_kumulatif": 3.4, "rasio_sks_lulus_target": 1.0, "n_mk_wajib_tertunda": 0, "n_mk_diulang": 0, "tren_ip": 0.0}, "rendah"),
    ({"ipk_kumulatif": 2.49, "rasio_sks_lulus_target": 1.0, "n_mk_wajib_tertunda": 0, "n_mk_diulang": 0, "tren_ip": 0.0}, "tinggi"),
    ({"ipk_kumulatif": 2.50, "rasio_sks_lulus_target": 1.0, "n_mk_wajib_tertunda": 0, "n_mk_diulang": 0, "tren_ip": 0.0}, "sedang"),
    ({"ipk_kumulatif": 3.4, "rasio_sks_lulus_target": 0.74, "n_mk_wajib_tertunda": 0, "n_mk_diulang": 0, "tren_ip": 0.0}, "tinggi"),
    ({"ipk_kumulatif": 3.4, "rasio_sks_lulus_target": 1.0, "n_mk_wajib_tertunda": 4, "n_mk_diulang": 0, "tren_ip": 0.0}, "tinggi"),
    ({"ipk_kumulatif": 3.4, "rasio_sks_lulus_target": 1.0, "n_mk_wajib_tertunda": 3, "n_mk_diulang": 2, "tren_ip": 0.0}, "sedang"),
    ({"ipk_kumulatif": 3.4, "rasio_sks_lulus_target": 1.0, "n_mk_wajib_tertunda": 0, "n_mk_diulang": 1, "tren_ip": -0.16}, "sedang"),
    ({"ipk_kumulatif": 3.0, "rasio_sks_lulus_target": 0.75, "n_mk_wajib_tertunda": 0, "n_mk_diulang": 1, "tren_ip": -0.15}, "rendah"),
])
def test_aturan_risiko_nilai_batas(feats, expected):
    assert risk_rule(feats) == expected
