"""Endpoint ai-service (T5): /health, /predict/jalur (LR + faktor), /predict/risiko (pohon + jalur keputusan)."""

import json
import shutil
from pathlib import Path

import numpy as np
import pytest
from fastapi.testclient import TestClient

from app.main import app
from app.serving import MODELS_DIR, ArtifactError, load_model
from app.spec import feature_names, load_spec, model_hash

SPEC = load_spec()
FIXTURE = json.loads((Path(__file__).parent / "fixtures" / "feature_parity.json").read_text(encoding="utf-8"))
JALUR = next(s for s in FIXTURE["mahasiswa"] if s["id"] == "ulang_dan_portofolio")["expected"]["jalur"]
RISIKO = next(s for s in FIXTURE["mahasiswa"] if s["id"] == "ulang_dan_portofolio")["expected"]["risiko"]


@pytest.fixture(scope="module")
def client():
    with TestClient(app) as c:  # lifespan: model dimuat sekali
        yield c


def test_health_melaporkan_kedua_model(client):
    body = client.get("/health").json()
    assert body["status"] == "ok"
    assert body["models"]["jalur"]["model_version"] == "career-b-v2"
    assert body["models"]["jalur"]["algoritma"].startswith("LogisticRegression")
    assert body["models"]["risiko"]["model_version"] == "risk-a-v2"
    for m in ("jalur", "risiko"):
        assert body["models"][m]["spec_sha256"] == model_hash(SPEC, m)


def test_predict_jalur_probabilitas_dan_faktor(client):
    r = client.post("/predict/jalur", json={"spec_sha256": model_hash(SPEC, "jalur"), "fitur": JALUR})
    assert r.status_code == 200
    b = r.json()
    assert b["model_version"] == "career-b-v2"
    assert list(b["probabilitas"]) == [k["kode"] for k in SPEC["models"]["jalur"]["kelas"]]
    assert sum(b["probabilitas"].values()) == pytest.approx(1.0, abs=1e-3)
    assert b["kelas"] == max(b["probabilitas"], key=b["probabilitas"].get)
    assert len(b["faktor"]) == 3
    assert [f["kontribusi"] for f in b["faktor"]] == sorted((f["kontribusi"] for f in b["faktor"]), reverse=True)
    for f in b["faktor"]:
        assert f["nilai"] == JALUR[f["fitur"]] and f["label"]
    k2 = b["jalur_kedua"]
    assert k2["kelas"] != b["kelas"]
    assert k2["selisih_probabilitas"] == pytest.approx(b["probabilitas"][b["kelas"]] - b["probabilitas"][k2["kelas"]], abs=2e-4)
    assert len(k2["faktor_pembeda"]) == 3


def test_kontribusi_sama_dengan_hitungan_manual(client):
    m = load_model("jalur")
    names = feature_names(SPEC, "jalur")
    x = np.array([[JALUR[k] for k in names]])
    scaler, lr = m.estimator.named_steps["scale"], m.estimator.named_steps["lr"]
    z = (x[0] - scaler.mean_) / scaler.scale_
    b = client.post("/predict/jalur", json={"spec_sha256": model_hash(SPEC, "jalur"), "fitur": JALUR}).json()
    c = [k["kode"] for k in SPEC["models"]["jalur"]["kelas"]].index(b["kelas"])
    manual = lr.coef_[c] * z
    for f in b["faktor"]:
        assert f["kontribusi"] == pytest.approx(manual[names.index(f["fitur"])], abs=1e-4)
    assert b["faktor"][0]["fitur"] == names[int(np.argmax(manual))]


def test_predict_risiko_batch_dan_jalur_keputusan(client):
    items = [{"id": "a", "fitur": RISIKO}, {"id": "b", "fitur": RISIKO | {"ip_rata_3_terakhir": 1.2, "ipk_kumulatif": 1.9}}]
    r = client.post("/predict/risiko", json={"spec_sha256": model_hash(SPEC, "risiko"), "items": items})
    assert r.status_code == 200
    b = r.json()
    assert b["model_version"] == "risk-a-v2"
    assert [h["id"] for h in b["hasil"]] == ["a", "b"]
    m = load_model("risiko")
    names = feature_names(SPEC, "risiko")
    for item, h in zip(items, b["hasil"]):
        assert sum(h["probabilitas"].values()) == pytest.approx(1.0, abs=1e-3)
        assert 1 <= len(h["jalur_keputusan"]) <= m.estimator.get_depth()
        for step in h["jalur_keputusan"]:
            # Setiap langkah konsisten dengan nilai fitur dan ambang.
            assert (step["nilai"] <= step["ambang"] + 1e-4) == (step["arah"] == "<=")
            assert step["nilai"] == item["fitur"][step["fitur"]]
        expected = m.estimator.predict(np.array([[item["fitur"][k] for k in names]]))[0]
        assert h["tingkat"] == ["rendah", "sedang", "tinggi"][expected]


@pytest.mark.parametrize("n,status", [(0, 422), (1, 200), (500, 200), (501, 422)])
def test_ukuran_batch_risiko(client, n, status):
    items = [{"id": str(i), "fitur": RISIKO} for i in range(n)]
    assert client.post("/predict/risiko", json={"spec_sha256": model_hash(SPEC, "risiko"), "items": items}).status_code == status


def test_spec_hash_berbeda_ditolak(client):
    assert client.post("/predict/jalur", json={"spec_sha256": "x" * 64, "fitur": JALUR}).status_code == 409
    assert client.post("/predict/jalur", json={"spec_sha256": model_hash(SPEC, "risiko"), "fitur": JALUR}).status_code == 409
    assert client.post("/predict/risiko", json={"spec_sha256": "x", "items": [{"id": "a", "fitur": RISIKO}]}).status_code == 409


@pytest.mark.parametrize("fitur", [
    {k: v for k, v in JALUR.items() if k != "ipk_kumulatif"},     # kurang fitur
    JALUR | {"fitur_lain": 1.0},                                    # fitur tambahan
    JALUR | {"ipk_kumulatif": 4.5},                                 # di luar rentang
    JALUR | {"ipk_kumulatif": "3.2"},                               # bukan angka
    JALUR | {"skm_total": True},                                    # boolean
])
def test_fitur_tidak_valid_ditolak(client, fitur):
    assert client.post("/predict/jalur", json={"spec_sha256": model_hash(SPEC, "jalur"), "fitur": fitur}).status_code == 422


def test_gagal_start_bila_artefak_atau_spec_tidak_cocok(tmp_path):
    for name in ("career-b-v2.joblib", "career-b-v2.meta.json"):
        shutil.copy(MODELS_DIR / name, tmp_path / name)
    load_model("jalur", models_dir=tmp_path)  # salinan utuh: lolos

    (tmp_path / "career-b-v2.joblib").write_bytes((tmp_path / "career-b-v2.joblib").read_bytes() + b"x")
    with pytest.raises(ArtifactError, match="sha256"):
        load_model("jalur", models_dir=tmp_path)

    shutil.copy(MODELS_DIR / "career-b-v2.joblib", tmp_path / "career-b-v2.joblib")
    meta = json.loads((tmp_path / "career-b-v2.meta.json").read_text(encoding="utf-8"))
    (tmp_path / "career-b-v2.meta.json").write_text(json.dumps(meta | {"spec_sha256": "0" * 64}), encoding="utf-8")
    with pytest.raises(ArtifactError, match="spec lain"):
        load_model("jalur", models_dir=tmp_path)

    with pytest.raises(ArtifactError, match="tidak ditemukan"):
        load_model("jalur", version="career-b-v9", models_dir=tmp_path)


def test_model_v1_pohon_tidak_di_serve():
    assert load_model("jalur").version == "career-b-v2"
    assert (MODELS_DIR / "career-b-v1.joblib").exists()  # disimpan sebagai riwayat


# ---------- penjaga di luar distribusi (rentang data latih p1-p99 di meta) ----------

def _safe_vector(model: str) -> dict:
    """Titik tengah rentang p1-p99 data latih untuk setiap fitur: pasti tanpa peringatan."""
    r = load_model(model).train_ranges
    return {k: (v["p1"] + v["p99"]) / 2 for k, v in r.items()}


def test_meta_menyimpan_rentang_latih_untuk_semua_fitur():
    for model in ("jalur", "risiko"):
        m = load_model(model)
        assert list(m.train_ranges) == feature_names(SPEC, model)
        assert all(v["p1"] <= v["p99"] for v in m.train_ranges.values())


def test_peringatan_jalur_kosong_bila_aman_dan_terisi_bila_di_luar_rentang(client):
    safe = _safe_vector("jalur")
    r = client.post("/predict/jalur", json={"spec_sha256": model_hash(SPEC, "jalur"), "fitur": safe})
    assert r.status_code == 200 and r.json()["peringatan"] == []

    p99 = load_model("jalur").train_ranges["n_sertifikat_uiux"]["p99"]
    out = safe | {"n_sertifikat_uiux": p99 + 2}
    w = client.post("/predict/jalur", json={"spec_sha256": model_hash(SPEC, "jalur"), "fitur": out}).json()["peringatan"]
    assert [x["fitur"] for x in w] == ["n_sertifikat_uiux"]
    assert w[0]["arah"] == "di atas" and w[0]["nilai"] == p99 + 2 and w[0]["p99"] == p99 and w[0]["label"]


def test_peringatan_risiko_per_item(client):
    safe = _safe_vector("risiko")
    p1 = load_model("risiko").train_ranges["ipk_kumulatif"]["p1"]
    items = [{"id": "aman", "fitur": safe}, {"id": "rendah", "fitur": safe | {"ipk_kumulatif": max(0.0, p1 - 0.3)}}]
    hasil = client.post("/predict/risiko", json={"spec_sha256": model_hash(SPEC, "risiko"), "items": items}).json()["hasil"]
    assert hasil[0]["peringatan"] == []
    assert [x["fitur"] for x in hasil[1]["peringatan"]] == ["ipk_kumulatif"]
    assert hasil[1]["peringatan"][0]["arah"] == "di bawah"
