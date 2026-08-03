"""Generación del modelo SAT con datos sintéticos.

Este script permite generar el pipeline entrenado del SAT sin depender
de una fuente externa de datos. Produce el archivo modelo_sat_rf.pkl en
la raíz del proyecto Sistema_Alerta.
"""

from __future__ import annotations

from pathlib import Path

import pandas as pd

from entrenamiento import exportar_modelo, entrenar_y_evaluar


PROJECT_DIR = Path(__file__).resolve().parent
MODEL_PATH = PROJECT_DIR / "modelo_sat_rf.pkl"


def construir_datos_sinteticos() -> pd.DataFrame:
    """Crea un conjunto sintético alineado al esquema de diseño del SAT."""

    registros: list[dict[str, object]] = []

    for i in range(40):
        registros.append(
            {
                "matricula": 100000 + i,
                "asistencia_pct": 92 - (i % 6),
                "promedio_actual": 8.7 - (i % 4) * 0.1,
                "reprobadas_acum": i % 2,
                "reportes_totales": 0,
                "carga_horaria": "Manejable",
                "nivel_estres": "Bajo",
                "problemas_transporte": "Nunca",
                "riesgo_historico": "Bajo",
            }
        )

    for i in range(20):
        registros.append(
            {
                "matricula": 200000 + i,
                "asistencia_pct": 80 - (i % 5),
                "promedio_actual": 7.2 - (i % 3) * 0.12,
                "reprobadas_acum": 1 + (i % 2),
                "reportes_totales": 1 + (i % 2),
                "carga_horaria": "Pesada",
                "nivel_estres": "Controlable",
                "problemas_transporte": "Ocasional",
                "riesgo_historico": "Medio",
            }
        )

    for i in range(20):
        registros.append(
            {
                "matricula": 300000 + i,
                "asistencia_pct": 58 - (i % 8),
                "promedio_actual": 5.8 - (i % 4) * 0.12,
                "reprobadas_acum": 3 + (i % 3),
                "reportes_totales": 3 + (i % 3),
                "carga_horaria": "Excesiva",
                "nivel_estres": "Severo",
                "problemas_transporte": "Frecuente",
                "riesgo_historico": "Alto",
            }
        )

    return pd.DataFrame(registros)


def main() -> None:
    """Entrena el modelo y lo guarda en la raíz de Sistema_Alerta."""

    datos = construir_datos_sinteticos()
    modelo, metricas = entrenar_y_evaluar(datos)
    exportar_modelo(modelo, MODEL_PATH)

    print("\nModelo generado correctamente.")
    print(f"Ruta: {MODEL_PATH}")
    print(f"F1 clase Alto: {metricas['f1_alto']:.4f}")
    print(f"Recall clase Alto: {metricas['recall_alto']:.4f}")


if __name__ == "__main__":
    main()