"""Generator data sintetis Model A (risiko studi) dengan kecenderungan risiko laten.

Per mahasiswa:
    risiko laten   r ~ N(0, 1)
    kemampuan      b = b0 - b_r * r + N(0, b_sd^2)
    tren           delta = -d_r * r + N(0, d_sd^2)
    volatilitas    omega = w0 + w_r * max(r, 0)
    IP target j    ip*_j = clip(b + delta * (j - 1) + N(0, omega^2), 0, 4)
    nilai MK       huruf_terdekat(clip(ip*_j + N(0, tau^2), 0, 4)); dipaksa E dengan
                   p_gagal = sigmoid(f0 + f_r * r)

Simulasi maju semester 1..14:
    - batas SKS semester j = batas_sks_per_ip(IP semester j-1) (semester 1: batas_sks_semester_pertama),
      sama dengan StudyPlanValidator. MK yang tidak muat tertunda (kecepatan SKS turun).
    - urutan pengisian: MK bernilai E diulang (peluang p_ulang), MK wajib belum lulus dengan
      semester anjuran <= j, MK D/D+ diperbaiki (peluang p_perbaikan), lalu MK pilihan sampai
      beban_target (mulai semester_pilihan_mulai) selama SKS pilihan lulus < min_sks - SKS wajib.
    - lulus bila SKS lulus >= min_sks dan semua MK wajib lulus.
Label = hasil studi sintetis: lulus <= 9 semester -> rendah; 10..14 -> sedang; tidak lulus
sampai 14 -> tinggi. Noise label eta. Fitur hanya memakai semester < s (titik observasi);
MK semester s menjadi "sedang berjalan" (nilai None). Prasyarat MK tidak disimulasikan.
"""

from __future__ import annotations

from typing import Any

import numpy as np

from .generator_common import flip_label, grade_from_point, load_config, unverified_status
from .spec import catalog, class_codes, credit_limit, round_half_up


def _sigmoid(x: float) -> float:
    return 1.0 / (1.0 + np.exp(-x))


def simulate(spec: dict, cfg: dict, rng: np.random.Generator) -> dict[str, Any]:
    """Satu lintasan studi lengkap (sampai lulus atau semester maksimal)."""
    cat = catalog(spec)
    scale = spec["shared"]["skala_nilai"]
    kur = spec["shared"]["kurikulum"]
    min_sks, max_sem = int(kur["min_sks"]), int(kur["maks_semester"])
    wajib = sorted((c for c, mk in cat.items() if mk["jenis"] == "wajib"), key=lambda c: (cat[c]["semester"], c))
    pilihan = sorted((c for c, mk in cat.items() if mk["jenis"] == "pilihan"), key=lambda c: (cat[c]["semester"], c))
    elective_need = min_sks - sum(int(cat[c]["sks"]) for c in wajib)

    r = float(rng.normal())
    b = cfg["kemampuan"]["b0"] - cfg["kemampuan"]["b_r"] * r + rng.normal(0.0, cfg["kemampuan"]["b_sd"])
    delta = -cfg["tren"]["d_r"] * r + rng.normal(0.0, cfg["tren"]["d_sd"])
    omega = cfg["volatilitas"]["w0"] + cfg["volatilitas"]["w_r"] * max(r, 0.0)
    p_fail = float(_sigmoid(cfg["gagal"]["f0"] + cfg["gagal"]["f_r"] * r))

    attempts: list[list] = []          # [kode, semester, nilai]
    best: dict[str, float] = {}        # kode -> bobot terbaik
    trace: list[dict[str, int]] = []   # beban dan batas per semester (bukti batas SKS dipatuhi)
    prev_ip: float | None = None
    graduated: int | None = None

    def passed(code: str) -> bool:
        return best.get(code, 0.0) > 0.0

    for j in range(1, max_sem + 1):
        limit = credit_limit(spec, prev_ip)
        ip_target = float(np.clip(b + delta * (j - 1) + rng.normal(0.0, omega), 0.0, 4.0))
        plan: list[str] = []
        load = 0

        def take(code: str, cap: int) -> None:
            nonlocal load
            sks = int(cat[code]["sks"])
            if code not in plan and load + sks <= cap:
                plan.append(code)
                load += sks

        for code in [c for c in best if best[c] == 0.0]:
            if rng.random() < cfg["p_ulang"]:
                take(code, limit)
        for code in wajib:
            if not passed(code) and code not in best and cat[code]["semester"] <= j:
                take(code, limit)
        for code in [c for c in best if 0.0 < best[c] < 2.0]:
            if rng.random() < cfg["p_perbaikan"]:
                take(code, limit)
        elective_passed = sum(int(cat[c]["sks"]) for c in pilihan if passed(c))
        if j >= cfg["semester_pilihan_mulai"] and elective_passed < elective_need:
            cap = min(limit, int(cfg["beban_target"]))
            for code in rng.permutation([c for c in pilihan if c not in best and cat[c]["semester"] <= j]):
                take(str(code), cap)

        credits = 0
        weighted = 0.0
        for code in plan:
            g = "E" if rng.random() < p_fail else grade_from_point(spec, ip_target + rng.normal(0.0, cfg["tau"]))
            attempts.append([code, j, g])
            best[code] = max(best.get(code, -1.0), scale[g])
            credits += int(cat[code]["sks"])
            weighted += int(cat[code]["sks"]) * scale[g]
        trace.append({"semester": j, "batas": limit, "beban": load, "ip_semester_sebelumnya": -1 if prev_ip is None else prev_ip})
        if credits:
            prev_ip = round_half_up(weighted / credits, 2)

        total = sum(int(cat[c]["sks"]) for c in best if passed(c))
        if total >= min_sks and all(passed(c) for c in wajib):
            graduated = j
            break

    return {"r": r, "attempts": attempts, "trace": trace, "lulus_semester": graduated}


def outcome_label(cfg: dict, graduated: int | None) -> str:
    if graduated is not None and graduated <= cfg["label"]["rendah_maks"]:
        return "rendah"
    if graduated is not None and graduated <= cfg["label"]["sedang_maks"]:
        return "sedang"
    return "tinggi"


def generate(spec: dict, config: dict | None = None, n: int | None = None, seed: int | None = None) -> list[dict[str, Any]]:
    cfg = config or load_config("a")
    rng = np.random.default_rng(cfg["seed"] if seed is None else seed)
    n = cfg["n"] if n is None else n
    classes = class_codes(spec, "risiko")
    pf = cfg["portofolio"]
    categories = list(pf["peluang_kategori"])
    probs = np.array([pf["peluang_kategori"][k] for k in categories], dtype=float)
    clusters = spec["shared"]["rumpun_kompetensi"]

    students = []
    for i in range(n):
        sim = simulate(spec, cfg, rng)
        latent = outcome_label(cfg, sim["lulus_semester"])
        lo, hi = cfg["observasi"]
        hi = min(hi, sim["lulus_semester"] or spec["shared"]["kurikulum"]["maks_semester"])
        s = int(rng.integers(lo, max(lo, hi) + 1))

        # Fitur hanya dari semester < s; MK semester s sedang berjalan.
        history = [[c, sem, g if sem < s else None] for c, sem, g in sim["attempts"] if sem <= s]

        f = (s - 1) / 8.0
        docs = []
        for _ in range(int(rng.poisson(pf["lambda"] * f * np.exp(-pf["k_r"] * sim["r"])))):
            kategori = categories[int(rng.choice(len(categories), p=probs / probs.sum()))]
            docs.append({
                "kategori": kategori,
                "rumpun": clusters[int(rng.integers(len(clusters)))] if kategori == "sertifikat" else None,
                "tingkat": "lokal" if kategori == "prestasi" else None,
                "poin_skm": int(pf["poin_skm"][kategori]),
                "status": unverified_status(rng, pf["peluang_belum_terverifikasi"]),
            })

        label = flip_label(rng, classes.index(latent), len(classes), cfg["eta"])
        students.append({
            "id": f"A{i:05d}",
            "current_semester": s,
            "history": history,
            "portfolio": docs,
            "label": classes[label],
            "label_laten": latent,
            # Data simulasi lengkap (bukan fitur): untuk tes dan statistik generator.
            "_sim": {"r": sim["r"], "lulus_semester": sim["lulus_semester"], "trace": sim["trace"], "attempts": sim["attempts"]},
        })

    return students
