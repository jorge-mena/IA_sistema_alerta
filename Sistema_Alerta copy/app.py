"""API REST del SAT embebida dentro de PagAlumnos."""

from __future__ import annotations

import sys
import tempfile
from pathlib import Path
from typing import Any

import pandas as pd
import uvicorn
from fastapi import FastAPI, File, HTTPException, UploadFile
from fastapi.encoders import jsonable_encoder
from fastapi.middleware.cors import CORSMiddleware

APP_DIR = Path(__file__).resolve().parent
MODEL_PATH = APP_DIR / "modelo_sat_rf.pkl"
FALLBACK_MODEL_PATH = Path(__file__).resolve().parents[2] / "Sistema_Alerta" / "modelo_sat_rf.pkl"

if str(APP_DIR) not in sys.path:
    sys.path.insert(0, str(APP_DIR))

from entrenamiento import entrenar_desde_excel, predecir_lote_excel

app = FastAPI(
    title="SAT - Backend IA",
    description="API para entrenamiento y predicción de riesgo académico.",
    version="1.0.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origin_regex=r"https?://(localhost|127\.0\.0\.1)(:\d+)?",
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


def _guardar_upload_temporal(archivo: UploadFile) -> Path:
    """Persiste un UploadFile en un archivo temporal .xlsx."""

    if not archivo.filename or not archivo.filename.lower().endswith(".xlsx"):
        raise HTTPException(status_code=400, detail="El archivo debe ser un Excel .xlsx.")

    with tempfile.NamedTemporaryFile(delete=False, suffix=".xlsx") as temporal:
        contenido = archivo.file.read()
        temporal.write(contenido)
        return Path(temporal.name)


def _normalizar_json_dataframe(df: pd.DataFrame) -> list[dict[str, Any]]:
    """Convierte un DataFrame en JSON seguro para respuesta HTTP."""

    limpio = df.copy()
    limpio = limpio.where(pd.notnull(limpio), None)
    return jsonable_encoder(limpio.to_dict(orient="records"))


def _resolver_modelo() -> Path:
    """Retorna el modelo local o, como respaldo, el modelo original."""

    if MODEL_PATH.exists():
        return MODEL_PATH
    if FALLBACK_MODEL_PATH.exists():
        return FALLBACK_MODEL_PATH
    return MODEL_PATH


@app.post("/api/ia/entrenar")
async def entrenar_modelo(file: UploadFile = File(...)) -> dict[str, Any]:
    """Entrena el pipeline SAT desde un Excel con target y sobrescribe el .pkl."""

    ruta_temporal = _guardar_upload_temporal(file)
    try:
        _, metricas, ruta_modelo = entrenar_desde_excel(ruta_temporal, ruta_salida_modelo=MODEL_PATH)
        return {
            "mensaje": "Modelo entrenado y exportado correctamente.",
            "ruta_modelo": str(ruta_modelo),
            "metricas": metricas,
        }
    except Exception as exc:
        raise HTTPException(status_code=400, detail=str(exc)) from exc
    finally:
        if ruta_temporal.exists():
            ruta_temporal.unlink(missing_ok=True)


@app.post("/api/ia/predecir-lote")
async def predecir_lote(file: UploadFile = File(...)) -> dict[str, Any]:
    """Ejecuta inferencia masiva sobre un Excel de alumnos actuales."""

    ruta_temporal = _guardar_upload_temporal(file)
    try:
        resultados = predecir_lote_excel(ruta_temporal, _resolver_modelo())
        return {
            "mensaje": "Predicción masiva ejecutada correctamente.",
            "total_registros": int(len(resultados)),
            "resultados": _normalizar_json_dataframe(resultados),
        }
    except FileNotFoundError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=400, detail=str(exc)) from exc
    finally:
        if ruta_temporal.exists():
            ruta_temporal.unlink(missing_ok=True)


@app.get("/api/ia/salud")
async def salud() -> dict[str, str]:
    """Endpoint simple de health check."""

    modelo_actual = _resolver_modelo()
    return {"status": "ok", "modelo": str(modelo_actual.name)}


@app.get("/")
async def raiz() -> dict[str, str]:
    """Respuesta simple para validar que el servidor está activo desde el navegador."""

    return {
        "message": "SAT IA API activa",
        "docs": "/docs",
        "health": "/api/ia/salud",
        "predict_batch": "/api/ia/predecir-lote",
    }


if __name__ == "__main__":
    uvicorn.run(app, host="0.0.0.0", port=8000, reload=False)
