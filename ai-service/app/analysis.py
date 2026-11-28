"""Analisis model yang di-serve: kalibrasi, rentang data latih, uji perilaku, uji kewajaran.

Dipakai train.py (laporan evaluasi) dan tests/ (uji perilaku, penjaga distribusi).
"""

from __future__ import annotations

from typing import Any

import numpy as np

# ---------- kalibrasi ----------

BINS = [0.0, 0.2, 0.4, 0.6, 0.8, 1.0000001]


def calibration(y: np.ndarray, proba: np.ndarray, n_classes: int) -> dict[str, Any]:
    """Brier multikelas (rata-rata sum_c (p_c - y_c)^2), pembanding prior, tabel reliabilitas, ECE."""
    onehot = np.eye(n_classes)[y]
    brier = float(np.mean(np.sum((proba - onehot) ** 2, axis=1)))
    prior = np.bincount(y, minlength=n_classes) / len(y)
    brier_prior = float(np.mean(np.sum((prior - onehot) ** 2, axis=1)))
    conf = proba.max(axis=1)
    correct = proba.argmax(axis=1) == y
    rows, ece = [], 0.0
    for lo, hi in zip(BINS[:-1], BINS[1:]):
        mask = (conf >= lo) & (conf < hi)
        n = int(mask.sum())
        if n:
            mc, acc = float(conf[mask].mean()), float(correct[mask].mean())
            ece += n / len(y) * abs(mc - acc)
            rows.append({"bin": f"{lo:.1f}-{min(hi, 1.0):.1f}", "n": n, "keyakinan": mc, "akurasi": acc})
        else:
            rows.append({"bin": f"{lo:.1f}-{min(hi, 1.0):.1f}", "n": 0, "keyakinan": None, "akurasi": None})
    return {"brier": brier, "brier_prior": brier_prior, "ece": float(ece), "reliabilitas": rows}


# ---------- rentang data latih (penjaga di luar distribusi) ----------

def training_ranges(X: np.ndarray, names: list[str]) -> dict[str, dict[str, float]]:
    p1, p99 = np.percentile(X, 1, axis=0), np.percentile(X, 99, axis=0)
    return {k: {"p1": float(a), "p99": float(b)} for k, a, b in zip(names, p1, p99)}


def out_of_range(values: dict[str, float], ranges: dict[str, dict[str, float]]) -> list[str]:
    return [k for k, v in values.items() if k in ranges and not ranges[k]["p1"] <= v <= ranges[k]["p99"]]


def flagged_share(X: np.ndarray, names: list[str], ranges: dict) -> float:
    """Proporsi baris data latih yang punya >= 1 fitur di luar [p1, p99] (frekuensi peringatan)."""
    lo = np.array([ranges[k]["p1"] for k in names])
    hi = np.array([ranges[k]["p99"] for k in names])
    return float(np.mean(np.any((X < lo) | (X > hi), axis=1)))


# ---------- uji perilaku ----------

def _proba(estimator, X: np.ndarray, n_classes: int) -> np.ndarray:
    p = estimator.predict_proba(X)
    out = np.zeros((X.shape[0], n_classes))
    out[:, estimator.classes_] = p
    return out


def behavior_checks(model: str, estimator, spec: dict, X: np.ndarray, names: list[str], classes: list[str],
                    n: int = 200, seed: int = 20261201, tol: float = 0.0) -> list[dict[str, Any]]:
    """Ceteris paribus: ubah satu fitur, fitur lain tetap; periksa arah probabilitas kelas sasaran.

    jalur : nilai_rumpun_k + 0,5 dan n_sertifikat_k + 1  -> P(jalur dengan rumpun utama k) tidak turun.
    risiko: n_mk_tidak_lulus + 3, ip_rata_3_terakhir - 0,5, rasio_sks_lulus_target - 0,15 -> P(tinggi) tidak turun.
    Pelanggaran = penurunan > tol (pohon: probabilitas per daun, jadi tol kecil dapat dipakai).
    """
    rng = np.random.default_rng(seed)
    base = X[rng.choice(len(X), size=min(n, len(X)), replace=False)]
    ranges = {f["nama"]: (f["min"], f["max"]) for f in spec["models"][model]["fitur"]}
    checks = []
    if model == "jalur":
        main = {k["rumpun_utama"]: classes.index(k["kode"]) for k in spec["models"]["jalur"]["kelas"]}
        for k, c in main.items():
            checks.append((f"nilai_rumpun_{k} + 0,5", f"nilai_rumpun_{k}", +0.5, c))
            checks.append((f"n_sertifikat_{k} + 1", f"n_sertifikat_{k}", +1.0, c))
    else:
        t = classes.index("tinggi")
        checks = [("n_mk_tidak_lulus + 3", "n_mk_tidak_lulus", +3.0, t),
                  ("ip_rata_3_terakhir - 0,5", "ip_rata_3_terakhir", -0.5, t),
                  ("rasio_sks_lulus_target - 0,15", "rasio_sks_lulus_target", -0.15, t)]

    p0 = _proba(estimator, base, len(classes))
    lr = getattr(estimator, "named_steps", {}).get("lr") if hasattr(estimator, "named_steps") else None
    out = []
    for label, feat, delta, target in checks:
        j = names.index(feat)
        coef_note = None
        if lr is not None:
            # LR multinomial: P(sasaran) pasti tidak turun bila koefisien sasaran untuk fitur ini terbesar.
            col = lr.coef_[:, j]
            coef_note = {"koef_sasaran": float(col[target]), "koef_maks": float(col.max()),
                         "kelas_koef_maks": classes[int(col.argmax())], "syarat_terpenuhi": bool(col[target] >= col.max())}
        X1 = base.copy()
        X1[:, j] = np.clip(X1[:, j] + delta, *ranges[feat])
        p1 = _proba(estimator, X1, len(classes))
        drop = p0[:, target] - p1[:, target]
        viol = drop > tol
        worst = int(np.argmax(drop))
        out.append({
            "uji": label, "kelas": classes[target], "n": len(base),
            "pelanggaran": int(viol.sum()), "persen": float(viol.mean() * 100),
            "penurunan_maks": float(max(0.0, drop.max())), "kenaikan_rata": float(np.mean(-drop)),
            "koefisien": coef_note,
            "contoh": None if not viol.any() else {
                "sebelum": float(p0[worst, target]), "sesudah": float(p1[worst, target]),
                "fitur": {k: float(v) for k, v in zip(names, base[worst])},
            },
        })
    return out


# ---------- uji kewajaran (profil buatan) ----------

def build_profile(spec: dict, current: int, base: str, cluster_grades: dict[str, str] | None = None,
                  electives: list[str] | None = None, per_sem: dict[int, int] | None = None,
                  fail: dict[str, str] | None = None, retake: bool = True, portfolio: list[dict] | None = None) -> dict:
    """Bangun mahasiswa mentah dari katalog spec.

    base: nilai bawaan; cluster_grades: nilai per rumpun; electives: urutan rumpun MK pilihan yang
    diutamakan; fail: kode MK -> nilai di pengambilan pertama (mis. "E"); retake: ulang MK gagal di
    semester berikutnya dengan nilai bawaan.
    """
    cat = spec["shared"]["kurikulum"]["mata_kuliah"]
    cluster_grades, fail = cluster_grades or {}, fail or {}
    per_sem = per_sem or {5: 3, 6: 4, 7: 3, 8: 3}
    pref = electives or []
    history, taken, pending = [], set(), []
    for j in range(1, current + 1):
        in_progress = j == current

        def g(code: str, cluster: str) -> str | None:
            return None if in_progress else fail.get(code, cluster_grades.get(cluster, base))

        # MK yang gagal semester lalu diulang semester ini dengan nilai bawaan.
        for code in pending:
            history.append([code, j, None if in_progress else base])
        pending = []
        for mk in cat:
            if mk["jenis"] == "wajib" and mk["semester"] == j:
                grade = g(mk["kode"], mk["rumpun"])
                history.append([mk["kode"], j, grade])
                taken.add(mk["kode"])
                if grade == "E" and retake:
                    pending.append(mk["kode"])
        avail = [mk for mk in cat if mk["jenis"] == "pilihan" and mk["kode"] not in taken and mk["semester"] <= j]
        avail.sort(key=lambda mk: (pref.index(mk["rumpun"]) if mk["rumpun"] in pref else len(pref), mk["semester"], mk["kode"]))
        for mk in avail[: per_sem.get(j, 0)]:
            grade = g(mk["kode"], mk["rumpun"])
            history.append([mk["kode"], j, grade])
            taken.add(mk["kode"])
            if grade == "E" and retake:
                pending.append(mk["kode"])
    return {"current_semester": current, "history": history, "portfolio": portfolio or []}


def doc(kategori: str, rumpun: str | None = None, tingkat: str | None = None, poin: int = 15) -> dict:
    return {"kategori": kategori, "rumpun": rumpun, "tingkat": tingkat, "poin_skm": poin, "status": "Terverifikasi"}


def sanity_profiles(spec: dict) -> dict[str, list[dict]]:
    """Profil buatan dengan harapan jelas. 'harapan' = himpunan kelas yang dianggap wajar."""
    wajib_awal = [mk["kode"] for mk in spec["shared"]["kurikulum"]["mata_kuliah"] if mk["jenis"] == "wajib" and mk["semester"] <= 4]
    return {
        "jalur": [
            {"id": "jaringan_kuat", "deskripsi": "Smt 7; rumpun jaringan A, lainnya B; MK pilihan jaringan; 3 sertifikat jaringan",
             "harapan": ["jaringan_keamanan"],
             "mahasiswa": build_profile(spec, 7, "B", {"jaringan_keamanan": "A"}, ["jaringan_keamanan"],
                                        portfolio=[doc("sertifikat", "jaringan_keamanan")] * 3)},
            {"id": "uiux_kuat", "deskripsi": "Smt 7; rumpun UI/UX A, lainnya B; MK pilihan UI/UX; 2 sertifikat UI/UX; prestasi nasional",
             "harapan": ["uiux"],
             "mahasiswa": build_profile(spec, 7, "B", {"uiux": "A"}, ["uiux"],
                                        portfolio=[doc("sertifikat", "uiux")] * 2 + [doc("prestasi", "uiux", "nasional", 20)])},
            {"id": "si_kuat", "deskripsi": "Smt 6; rumpun SI A, lainnya B; MK pilihan SI; 1 sertifikat SI",
             "harapan": ["sistem_informasi"],
             "mahasiswa": build_profile(spec, 6, "B", {"sistem_informasi": "A"}, ["sistem_informasi"],
                                        portfolio=[doc("sertifikat", "sistem_informasi")])},
            {"id": "pemrograman_kuat", "deskripsi": "Smt 6; rumpun pemrograman A, lainnya B+; MK pilihan pemrograman; 2 sertifikat pemrograman",
             "harapan": ["software_engineering"],
             "mahasiswa": build_profile(spec, 6, "B+", {"pemrograman": "A"}, ["pemrograman"],
                                        portfolio=[doc("sertifikat", "pemrograman")] * 2)},
        ],
        "risiko": [
            {"id": "ipk_tinggi_smt4", "deskripsi": "Smt 4 berjalan; semua MK A/B+, tanpa MK gagal",
             "harapan": ["rendah"],
             "mahasiswa": build_profile(spec, 4, "A", {"umum": "B+"})},
            {"id": "lancar_smt8", "deskripsi": "Smt 8 berjalan; semua MK B, MK pilihan sesuai paket, tanpa MK gagal",
             "harapan": ["rendah"],
             "mahasiswa": build_profile(spec, 8, "B", portfolio=[doc("organisasi", poin=10)] * 4)},
            {"id": "smt11_banyak_gagal", "deskripsi": "Smt 11 berjalan; nilai bawaan C, 8 MK wajib awal E (diulang dengan C), sedikit MK pilihan",
             "harapan": ["tinggi"],
             "mahasiswa": build_profile(spec, 11, "C", fail={c: "E" for c in wajib_awal[:8]},
                                        per_sem={5: 1, 6: 1, 7: 1, 8: 1, 9: 1, 10: 1})},
            {"id": "smt10_tertinggal", "deskripsi": "Smt 10 berjalan; nilai bawaan C+, 4 MK wajib E tidak diulang, MK pilihan minim",
             "harapan": ["sedang", "tinggi"],
             "mahasiswa": build_profile(spec, 10, "C+", fail={c: "E" for c in wajib_awal[:4]}, retake=False,
                                        per_sem={5: 2, 6: 2, 7: 2, 8: 2, 9: 2})},
        ],
    }
