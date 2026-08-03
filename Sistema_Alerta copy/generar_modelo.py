"""Genera el modelo SAT desde la carpeta PagAlumnos.

Reutiliza la implementación original ubicada en el directorio hermano
Sistema_Alerta para evitar duplicar lógica.
"""

from __future__ import annotations

import importlib.util
import shutil
import sys
from pathlib import Path

SOURCE_FILE = Path(__file__).resolve().parents[2] / "Sistema_Alerta" / "generar_modelo.py"
SOURCE_MODEL_PATH = Path(__file__).resolve().parents[2] / "Sistema_Alerta" / "modelo_sat_rf.pkl"
LOCAL_MODEL_PATH = Path(__file__).resolve().parent / "modelo_sat_rf.pkl"
_SPEC = importlib.util.spec_from_file_location("sat_generar_modelo_external", SOURCE_FILE)
if _SPEC is None or _SPEC.loader is None:
    raise ImportError(f"No se pudo cargar el generador SAT desde {SOURCE_FILE}")
_MODULE = importlib.util.module_from_spec(_SPEC)
sys.modules[_SPEC.name] = _MODULE
_SPEC.loader.exec_module(_MODULE)

main = getattr(_MODULE, "main")


def generar_modelo_local() -> None:
    """Ejecuta el generador original y copia el .pkl a la carpeta embebida."""

    main()
    if SOURCE_MODEL_PATH.exists():
        shutil.copy2(SOURCE_MODEL_PATH, LOCAL_MODEL_PATH)


if __name__ == "__main__":
    generar_modelo_local()
