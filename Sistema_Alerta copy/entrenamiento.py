"""Carga el módulo de entrenamiento SAT desde la ubicación original del proyecto.

Este archivo permite ejecutar el backend desde PagAlumnos/Sistema_Alerta
sin romper la compatibilidad con la implementación existente.
"""

from __future__ import annotations

import importlib.util
import sys
from pathlib import Path

SOURCE_FILE = Path(__file__).resolve().parents[2] / "Sistema_Alerta" / "entrenamiento.py"
_SPEC = importlib.util.spec_from_file_location("sat_entrenamiento_external", SOURCE_FILE)
if _SPEC is None or _SPEC.loader is None:
    raise ImportError(f"No se pudo cargar el módulo SAT desde {SOURCE_FILE}")
_MODULE = importlib.util.module_from_spec(_SPEC)
sys.modules[_SPEC.name] = _MODULE
_SPEC.loader.exec_module(_MODULE)

globals().update({
    name: getattr(_MODULE, name)
    for name in dir(_MODULE)
    if not name.startswith("__")
})
