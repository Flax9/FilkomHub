"""Ekstraksi fitur Model B (jalur) dan Model A (risiko) dari data mentah mahasiswa.

Implementasi ini HARUS identik dengan Laravel:
- App\\Modules\\Advisor\\Services\\Ai\\CareerFeatureExtractor
- App\\Modules\\Advisor\\Services\\Ai\\RiskFeatureExtractor
Kesesuaian diuji dari dua sisi dengan tests/fixtures/feature_parity.json.

Format mahasiswa mentah:
    {
      "current_semester": int,
      "history": [[kode_mk, semester_diambil, nilai_huruf | None], ...],
      "portfolio": [{"kategori", "rumpun", "tingkat", "poin_skm", "status"}, ...]
    }
"""

from __future__ import annotations

from typing import Any

from .spec import catalog, feature_names, round_half_up

Student = dict[str, Any]


# ---------- aturan nilai (sama dengan GradeScale + AcademicCalculator) ----------

def _point(spec: dict, grade: str | None) -> float | None:
    return None if grade is None else spec["shared"]["skala_nilai"].get(grade)


def _known(spec: dict, history: list) -> list[tuple[str, int, str | None, int]]:
    """Pengambilan dengan kode di katalog: (kode, semester, nilai, sks)."""
    cat = catalog(spec)
    return [(c, int(s), g, int(cat[c]["sks"])) for c, s, g in history if c in cat]


def best_attempts(spec: dict, history: list) -> dict[str, tuple[int, str, int]]:
    """Nilai terbaik per MK (bila sama, pengambilan terakhir); tanpa MK berjalan."""
    best: dict[str, tuple[int, str, int]] = {}
    for code, sem, grade, sks in _known(spec, history):
        p = _point(spec, grade)
        if p is None:
            continue
        cur = best.get(code)
        if cur is None or p >= _point(spec, cur[1]):
            best[code] = (sem, grade, sks)
    return best


def _weighted(spec: dict, rows: list[tuple[str, int]], rounded: bool) -> float:
    credits = sum(sks for _, sks in rows)
    if credits == 0:
        return 0.0
    value = sum(sks * _point(spec, g) for g, sks in rows) / credits
    return round_half_up(value, spec["shared"]["pembulatan_ip"]["desimal"]) if rounded else value


def gpa(spec: dict, history: list) -> float:
    return _weighted(spec, [(g, sks) for _, g, sks in best_attempts(spec, history).values()], True)


def credits_passed(spec: dict, history: list) -> int:
    return sum(sks for _, g, sks in best_attempts(spec, history).values() if _point(spec, g) > 0)


def semester_gpa(spec: dict, history: list) -> dict[int, float]:
    by_sem: dict[int, list[tuple[str, int]]] = {}
    for _, sem, grade, sks in _known(spec, history):
        if _point(spec, grade) is not None:
            by_sem.setdefault(sem, []).append((grade, sks))
    return {s: _weighted(spec, by_sem[s], True) for s in sorted(by_sem)}


def _verified(spec: dict, portfolio: list) -> list[dict]:
    return [d for d in portfolio if d.get("status") == spec["shared"]["status_dokumen_dihitung"]]


# ---------- Model B: jalur karier (14 fitur) ----------

def career_features(spec: dict, student: Student) -> dict[str, float]:
    cat = catalog(spec)
    best = best_attempts(spec, student["history"])
    docs = _verified(spec, student.get("portfolio", []))
    levels = spec["shared"]["poin_tingkat_prestasi"]

    out: dict[str, float] = {}
    for k in spec["shared"]["rumpun_kompetensi"]:
        rows = [(g, sks) for code, (_, g, sks) in best.items() if cat[code]["rumpun"] == k]
        out[f"nilai_rumpun_{k}"] = _weighted(spec, rows, False)
    for k in spec["shared"]["rumpun_kompetensi"]:
        out[f"n_sertifikat_{k}"] = sum(1 for d in docs if d["kategori"] == "sertifikat" and d.get("rumpun") == k)
    out["skor_prestasi"] = sum(levels.get(d.get("tingkat") or "", 0) for d in docs if d["kategori"] == "prestasi")
    out["n_workshop_seminar"] = sum(1 for d in docs if d["kategori"] == "workshop_seminar")
    out["skm_total"] = sum(int(d.get("poin_skm") or 0) for d in docs)
    out["ipk_kumulatif"] = gpa(spec, student["history"])

    return {name: out[name] for name in feature_names(spec, "jalur")}


# ---------- Model A: risiko studi (11 fitur) ----------

def _slope(points: list[tuple[int, float]]) -> float:
    if len(points) < 2:
        return 0.0
    xs = [float(x) for x, _ in points]
    ys = [y for _, y in points]
    mx, my = sum(xs) / len(xs), sum(ys) / len(ys)
    den = sum((x - mx) ** 2 for x in xs)
    return 0.0 if den == 0 else sum((x - mx) * (y - my) for x, y in zip(xs, ys)) / den


def _pstdev(values: list[float]) -> float:
    if len(values) < 2:
        return 0.0
    m = sum(values) / len(values)
    return (sum((v - m) ** 2 for v in values) / len(values)) ** 0.5


def risk_features(spec: dict, student: Student) -> dict[str, float]:
    shared = spec["shared"]
    cur = catalog(spec)
    history = student["history"]
    current = int(student["current_semester"])
    known = _known(spec, history)

    sem = semester_gpa(spec, history)
    ips = list(sem.values())
    graded = [g for _, _, g, _ in known if g is not None]
    failed = sum(1 for g in graded if _point(spec, g) == 0)

    attempts: dict[str, int] = {}
    for code, _, _, _ in known:
        attempts[code] = attempts.get(code, 0) + 1

    passed = credits_passed(spec, history)
    target = min(int(shared["kurikulum"]["min_sks"]), int(shared["target_sks_per_semester"]) * max(0, current - 1))

    best = best_attempts(spec, history)
    passed_codes = {c for c, (_, g, _) in best.items() if _point(spec, g) > 0}
    pending = sum(
        1 for code, mk in cur.items()
        if mk["jenis"] == "wajib" and int(mk["semester"]) < current and code not in passed_codes
    )

    skm = sum(int(d.get("poin_skm") or 0) for d in _verified(spec, student.get("portfolio", [])))

    out = {
        "ip_rata_3_terakhir": (sum(ips[-3:]) / len(ips[-3:])) if ips else 0.0,
        "tren_ip": _slope(list(sem.items())[-4:]),
        "variasi_ip": _pstdev(ips),
        "penurunan_ip_terbesar": max([0.0] + [ips[i] - ips[i + 1] for i in range(len(ips) - 1)]),
        "n_mk_tidak_lulus": failed,
        "rasio_mk_tidak_lulus": (failed / len(graded)) if graded else 0.0,
        "n_mk_diulang": sum(1 for n in attempts.values() if n > 1),
        "rasio_sks_lulus_target": (passed / target) if target > 0 else 1.0,
        "n_mk_wajib_tertunda": pending,
        "rasio_skm": skm / int(shared["kurikulum"]["min_skm"]),
        "ipk_kumulatif": gpa(spec, history),
        # Konteks waktu untuk label hasil studi (semester absolut); DEF-ADV-012.
        "semester_selesai": max(0, current - 1),
    }

    return {name: out[name] for name in feature_names(spec, "risiko")}


def risk_context(spec: dict, student: Student) -> dict[str, int]:
    """Konteks aturan konsistensi label Model A (BUKAN fitur model); identik dengan
    RiskFeatureExtractor::context() di Laravel.

    sks_berjalan = SKS MK yang sedang diambil (belum bernilai) dan belum pernah lulus; MK yang
    diulang untuk memperbaiki nilai lulus tidak dihitung agar SKS tidak ganda.
    """
    best = best_attempts(spec, student["history"])
    passed = {c for c, (_, g, _) in best.items() if _point(spec, g) > 0}
    running: dict[str, int] = {}
    for code, _, grade, sks in _known(spec, student["history"]):
        if grade is None and code not in passed:
            running[code] = sks
    return {
        "semester_berjalan": int(student["current_semester"]),
        "sks_lulus": credits_passed(spec, student["history"]),
        "sks_berjalan": sum(running.values()),
    }


def extract(spec: dict, model: str, student: Student) -> dict[str, float]:
    if model == "jalur":
        return career_features(spec, student)
    if model == "risiko":
        return risk_features(spec, student)
    raise KeyError(f"Model tidak dikenal: {model}")
