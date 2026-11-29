"""Spesifikasi fitur dan paritas dengan Laravel (sisi Python)."""

import json
import math
from pathlib import Path

import pytest

from app.features import career_features, extract, gpa, risk_features, semester_gpa
from app.fixture_tool import build
from app.spec import MODELS, credit_limit, feature_names, load_spec, model_hash, round_half_up

FIXTURE = json.loads((Path(__file__).parent / "fixtures" / "feature_parity.json").read_text(encoding="utf-8"))
SPEC = load_spec()


def by_id(sid: str) -> dict:
    return next(s for s in FIXTURE["mahasiswa"] if s["id"] == sid)


def test_spec_struktur_dan_jumlah_fitur():
    assert len(feature_names(SPEC, "jalur")) == 14
    assert len(feature_names(SPEC, "risiko")) == 12
    assert [k["kode"] for k in SPEC["models"]["jalur"]["kelas"]] == [
        "software_engineering", "data_ai", "jaringan_keamanan", "sistem_informasi", "uiux"]
    assert [k["kode"] for k in SPEC["models"]["risiko"]["kelas"]] == ["rendah", "sedang", "tinggi"]
    for m in MODELS:
        names = feature_names(SPEC, m)
        assert len(names) == len(set(names))
        assert all(f["min"] < f["max"] for f in SPEC["models"][m]["fitur"])


def test_fitur_risiko_tidak_menyalin_pemicu_early_warning():
    # Pemicu early warning: IP semester terakhir, defisit SKS absolut, sisa masa studi.
    # semester_selesai (DEF-ADV-012) diizinkan: konteks waktu yang dibutuhkan definisi label
    # (hasil studi dalam semester absolut), bukan ambang sisa masa studi.
    names = set(feature_names(SPEC, "risiko"))
    assert not names & {"ip_semester_terakhir", "sks_tertinggal", "sisa_semester", "semester_berjalan"}
    assert "semester_selesai" in names


def test_perubahan_spec_risiko_tidak_mengubah_hash_jalur():
    meta = json.loads((Path(__file__).parent.parent / "models" / "career-b-v2.meta.json").read_text(encoding="utf-8"))
    assert model_hash(SPEC, "jalur") == meta["spec_sha256"]


def test_hash_spec_per_model_sama_dengan_fixture():
    assert {m: model_hash(SPEC, m) for m in MODELS} == FIXTURE["spec_sha256"]
    assert model_hash(SPEC, "jalur") != model_hash(SPEC, "risiko")


def test_fixture_sesuai_implementasi_saat_ini():
    # Bila gagal: definisi fitur berubah. Regenerasi fixture dengan sengaja (app.fixture_tool)
    # dan pastikan FeatureParityTest (Laravel) ikut diperbarui.
    assert build()["mahasiswa"] == FIXTURE["mahasiswa"]


@pytest.mark.parametrize("model", MODELS)
@pytest.mark.parametrize("sid", [s["id"] for s in FIXTURE["mahasiswa"]])
def test_paritas_fixture(model, sid):
    st = by_id(sid)
    got = extract(SPEC, model, st)
    assert list(got) == feature_names(SPEC, model)
    for k, v in st["expected"][model].items():
        assert math.isclose(got[k], v, rel_tol=0, abs_tol=1e-9), k


def test_pembulatan_half_up_seperti_php():
    # IP semester 1 = (4x3 + 2x4 + 2x2,5) / 8 = 3,125 -> PHP round() = 3,13; round() Python = 3,12.
    st = by_id("pembulatan_tengah")
    assert semester_gpa(SPEC, st["history"]) == {1: 3.13}
    assert gpa(SPEC, st["history"]) == 3.13
    assert round_half_up(2.675, 2) == 2.68 and round(2.675, 2) == 2.67


def test_nilai_terbaik_pengulangan_dan_hanya_dokumen_terverifikasi():
    st = by_id("ulang_dan_portofolio")
    b, a = career_features(SPEC, st), risk_features(SPEC, st)
    assert b["nilai_rumpun_data_ai"] == 4.0
    assert b["n_sertifikat_data_ai"] == 1        # yang Menunggu tidak dihitung
    assert b["skor_prestasi"] == 2               # nasional; internasional Ditolak tidak dihitung
    assert b["skm_total"] == 110
    assert a["n_mk_diulang"] == 2                # Kalkulus (E -> C+) dan Jaringan (D+ -> B)
    assert a["n_mk_tidak_lulus"] == 2
    assert a["n_mk_wajib_tertunda"] == 1         # Metodologi Penelitian belum diambil
    assert a["rasio_skm"] == pytest.approx(1.1)


def test_semester_pertama_tanpa_nilai():
    a = risk_features(SPEC, by_id("semester_pertama"))
    assert a["rasio_sks_lulus_target"] == 1.0
    assert all(v == 0 for k, v in a.items() if k != "rasio_sks_lulus_target")


def test_batas_sks_sama_dengan_studyplanvalidator():
    assert [credit_limit(SPEC, ip) for ip in (3.5, 3.0, 2.99, 2.5, 2.0, 1.99, 0.0)] == [24, 24, 21, 21, 18, 15, 15]
    assert credit_limit(SPEC, None) == 24
