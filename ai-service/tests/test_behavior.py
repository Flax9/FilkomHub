"""Uji perilaku (monotonik, ceteris paribus) untuk model yang DI-SERVE.

200 profil dasar diambil acak dari data sintetis; satu fitur diubah, fitur lain tetap.
- Model B (LR career-b-v2): nilai_rumpun_k + 0,5 dan n_sertifikat_k + 1 tidak boleh menurunkan
  P(jalur rumpun k) secara berarti (> 0,01).
- Model A (pohon risk-a-v2): n_mk_tidak_lulus + 3, ip_rata_3_terakhir - 0,5,
  rasio_sks_lulus_target - 0,15 tidak boleh menurunkan P(Tinggi) secara berarti (> 0,05) pada
  lebih dari 5 % profil. Pohon memberi probabilitas per daun, jadi penurunan kecil dapat terjadi.
Semua pelanggaran (termasuk yang kecil) dilaporkan di docs/evaluasi-model-{a,b}.md.
"""

import pytest

import train
from app.analysis import behavior_checks
from app.serving import load_model

TOL = {"jalur": 0.01, "risiko": 0.05}
MAX_SHARE = {"jalur": 0.0, "risiko": 0.05}


@pytest.fixture(scope="module", params=["jalur", "risiko"])
def checks(request):
    model = request.param
    spec, cfg, names, classes, X, y, _ = train.build_data(model, 600, None)
    m = load_model(model)
    return model, behavior_checks(model, m.estimator, spec, X, names, classes, n=200, tol=TOL[model]), \
        behavior_checks(model, m.estimator, spec, X, names, classes, n=200, tol=0.0)


def test_tidak_ada_pelanggaran_berarti(checks):
    model, meaningful, _ = checks
    for c in meaningful:
        assert c["pelanggaran"] / c["n"] <= MAX_SHARE[model], c


def test_arah_rata_rata_sesuai_harapan(checks):
    """Secara rata-rata probabilitas kelas sasaran naik (atau tetap) untuk setiap perubahan."""
    _, _, strict = checks
    for c in strict:
        assert c["kenaikan_rata"] >= -1e-9, c


def test_pelanggaran_lr_hanya_bila_syarat_koefisien_tidak_terpenuhi(checks):
    model, _, strict = checks
    if model != "jalur":
        pytest.skip("hanya LR")
    for c in strict:
        if c["koefisien"]["syarat_terpenuhi"]:
            assert c["pelanggaran"] == 0, c


def test_monotonik_lengkap_pada_nilai_rumpun_lr(checks):
    """Nilai rumpun adalah sinyal utama Model B: tidak boleh ada pelanggaran sekecil apa pun."""
    model, _, strict = checks
    if model != "jalur":
        pytest.skip("hanya LR")
    assert all(c["pelanggaran"] == 0 for c in strict if c["uji"].startswith("nilai_rumpun_"))
