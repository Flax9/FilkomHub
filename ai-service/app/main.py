"""Layanan AI modul Advisor (FastAPI).

    uvicorn app.main:app --host 0.0.0.0 --port 8000

Endpoint (terpisah per model; kedua model dimuat SEKALI saat start):
- GET  /health           versi dan spec_sha256 kedua model
- POST /predict/jalur    satu mahasiswa -> jalur karier, probabilitas 5 jalur, faktor (LR)
- POST /predict/risiko   1-500 mahasiswa (fitur + konteks) -> tingkat risiko, probabilitas, jalur
                         keputusan (pohon), penyesuaian aturan konsistensi label (DEF-ADV-012)

Permintaan wajib menyertakan spec_sha256 model; bila berbeda, 409 (Laravel memakai fallback).
Port tidak dibuka ke host (docker-compose: expose saja); hanya container app yang memanggil.
"""

from __future__ import annotations

from contextlib import asynccontextmanager

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field, StrictFloat, StrictInt

from .serving import LoadedModel, load_model, predict_career, predict_risk
from .spec import load_spec

Number = StrictInt | StrictFloat
MODELS: dict[str, LoadedModel] = {}


@asynccontextmanager
async def lifespan(_: FastAPI):
    MODELS.clear()
    for model in ("jalur", "risiko"):
        MODELS[model] = load_model(model)  # gagal start bila artefak/spec tidak cocok
    yield


app = FastAPI(title="FilkomHub Advisor AI", version="1", lifespan=lifespan)


class CareerRequest(BaseModel):
    spec_sha256: str
    fitur: dict[str, Number]


class RiskContext(BaseModel):
    """Konteks aturan konsistensi label (BUKAN fitur model; dihitung extractor Laravel)."""
    semester_berjalan: StrictInt = Field(ge=1, le=30)
    sks_lulus: StrictInt = Field(ge=0, le=300)
    sks_berjalan: StrictInt = Field(ge=0, le=60)


class RiskItem(BaseModel):
    id: str = Field(min_length=1, max_length=64)
    fitur: dict[str, Number]
    konteks: RiskContext


class RiskRequest(BaseModel):
    spec_sha256: str
    items: list[RiskItem] = Field(min_length=1, max_length=500)


def _check(model: str, spec_sha256: str) -> LoadedModel:
    m = MODELS[model]
    if spec_sha256 != m.spec_sha256:
        raise HTTPException(409, f"spec_sha256 tidak cocok untuk model {model}: layanan memakai {m.spec_sha256}.")
    return m


@app.get("/health")
def health() -> dict:
    return {
        "status": "ok",
        "spec_version": load_spec()["spec_version"],
        "models": {k: {"model_version": m.version, "algoritma": m.meta["algoritma"], "spec_sha256": m.spec_sha256}
                   for k, m in MODELS.items()},
    }


@app.post("/predict/jalur")
def predict_jalur(req: CareerRequest) -> dict:
    m = _check("jalur", req.spec_sha256)
    try:
        return predict_career(m, req.fitur)
    except ValueError as e:
        raise HTTPException(422, str(e)) from e


@app.post("/predict/risiko")
def predict_risiko(req: RiskRequest) -> dict:
    m = _check("risiko", req.spec_sha256)
    try:
        return predict_risk(m, [(it.id, it.fitur, it.konteks.model_dump()) for it in req.items])
    except ValueError as e:
        raise HTTPException(422, str(e)) from e
