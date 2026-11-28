"""Generator data sintetis Model B (jalur karier) dengan model generatif laten.

    jalur laten  t ~ Categorical(pi)
    kemampuan    g ~ N(0, g_sd^2) (kemampuan akademik umum, sama untuk semua rumpun)
                 a_k = mu[t,k] + g + N(0, sigma^2)       (5 rumpun; 'umum' = mu_umum + g + N(0, sigma^2))
    nilai MK     huruf_terdekat(clip(a_k + N(0, tau^2), 0, 4))
    MK pilihan   dipilih softmax(gamma * a_k) dari MK pilihan yang tersedia
    sertifikat_k ~ Poisson(lambda * f * exp(beta * (a_k - 2.5))), f = (s - 1) / 8
    prestasi, workshop, organisasi serupa
    label        t, diganti jalur lain dengan peluang eta

Keluaran = data MENTAH (transkrip + portofolio) dengan format yang sama dengan aplikasi; fitur
dihitung oleh app.features (sama dengan Laravel). Model B tidak mensimulasikan pengulangan MK.
"""

from __future__ import annotations

from typing import Any

import numpy as np

from .generator_common import flip_label, grade_from_point, load_config, unverified_status
from .spec import catalog, class_codes


def generate(spec: dict, config: dict | None = None, n: int | None = None, seed: int | None = None) -> list[dict[str, Any]]:
    cfg = config or load_config("b")
    rng = np.random.default_rng(cfg["seed"] if seed is None else seed)
    n = cfg["n"] if n is None else n

    clusters = spec["shared"]["rumpun_kompetensi"]
    classes = class_codes(spec, "jalur")
    main_cluster = [k["rumpun_utama"] for k in spec["models"]["jalur"]["kelas"]]
    cat = catalog(spec)
    wajib = sorted((c for c, mk in cat.items() if mk["jenis"] == "wajib"), key=lambda c: (cat[c]["semester"], c))
    pilihan = sorted((c for c, mk in cat.items() if mk["jenis"] == "pilihan"), key=lambda c: (cat[c]["semester"], c))
    quota = {int(k): int(v) for k, v in cfg["kuota_pilihan"].items()}
    pf = cfg["portofolio"]
    mu = np.asarray(cfg["mu"], dtype=float)
    s_lo, s_hi = cfg["semester_berjalan"]

    students = []
    for i in range(n):
        t = int(rng.choice(len(classes), p=cfg["pi"]))
        g = rng.normal(0.0, cfg["g_sd"])
        ability = dict(zip(clusters, mu[t] + g + rng.normal(0.0, cfg["sigma"], len(clusters))))
        ability["umum"] = cfg["mu_umum"] + g + rng.normal(0.0, cfg["sigma"])
        s = int(rng.integers(s_lo, s_hi + 1))

        history: list[list] = []
        taken: set[str] = set()

        def grade(code: str) -> str:
            return grade_from_point(spec, ability[cat[code]["rumpun"]] + rng.normal(0.0, cfg["tau"]))

        for j in range(1, s + 1):
            in_progress = j == s
            for code in wajib:
                if cat[code]["semester"] == j:
                    history.append([code, j, None if in_progress else grade(code)])
                    taken.add(code)
            avail = [c for c in pilihan if c not in taken and cat[c]["semester"] <= j]
            k = min(quota.get(j, 0), len(avail))
            if k:
                w = np.exp(cfg["gamma"] * np.array([ability[cat[c]["rumpun"]] for c in avail]))
                for code in rng.choice(avail, size=k, replace=False, p=w / w.sum()):
                    history.append([str(code), j, None if in_progress else grade(str(code))])
                    taken.add(str(code))

        f = (s - 1) / 8.0
        mean_ability = float(np.mean([ability[k] for k in clusters]))
        docs: list[dict] = []

        def add(kategori: str, rumpun: str | None, tingkat: str | None, poin: int) -> None:
            docs.append({"kategori": kategori, "rumpun": rumpun, "tingkat": tingkat, "poin_skm": poin,
                         "status": unverified_status(rng, pf["peluang_belum_terverifikasi"])})

        for k in clusters:
            lam = pf["sertifikat"]["lambda"] * f * np.exp(pf["sertifikat"]["beta"] * (ability[k] - 2.5))
            for _ in range(int(rng.poisson(lam))):
                add("sertifikat", k, None, pf["poin_skm"]["sertifikat"])
        lam = pf["prestasi"]["lambda"] * f * np.exp(pf["prestasi"]["beta"] * (ability[main_cluster[t]] - 2.5))
        for _ in range(int(rng.poisson(lam))):
            level = ["lokal", "nasional", "internasional"][int(rng.choice(3, p=pf["prestasi"]["peluang_tingkat"]))]
            add("prestasi", main_cluster[t], level, pf["poin_skm"]["prestasi"][level])
        lam = pf["workshop_seminar"]["lambda"] * f * np.exp(pf["workshop_seminar"]["beta"] * (mean_ability - 2.5))
        for _ in range(int(rng.poisson(lam))):
            add("workshop_seminar", None, None, pf["poin_skm"]["workshop_seminar"])
        for _ in range(int(rng.poisson(pf["organisasi"]["lambda"] * f))):
            add("organisasi", None, None, pf["poin_skm"]["organisasi"])

        label = flip_label(rng, t, len(classes), cfg["eta"])
        students.append({
            "id": f"B{i:05d}",
            "current_semester": s,
            "history": history,
            "portfolio": docs,
            "label": classes[label],
            "label_laten": classes[t],
        })

    return students
