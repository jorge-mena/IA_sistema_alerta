"""Pipeline de entrenamiento y exportación para el SAT institucional.

Este módulo implementa un flujo reproducible para:
- leer y limpiar datos de entrenamiento desde Excel,
- construir un pipeline de preprocesamiento + RandomForestClassifier,
- evaluar el modelo con métricas orientadas a la clase "Alto",
- exportar el pipeline entrenado como un archivo .pkl,
- cargar el modelo y explicar una predicción individual.
"""

from __future__ import annotations

import argparse
import json
import tempfile
import unicodedata
from pathlib import Path
from typing import Any, Mapping

import joblib
import numpy as np
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import RandomForestClassifier
from sklearn.impute import SimpleImputer
from sklearn.metrics import classification_report, f1_score, recall_score
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler

ID_COLUMN = "matricula"
TARGET_COLUMN = "nivel_riesgo_historico"
EXCEL_TARGET_COLUMN = "riesgo_historico"

EXCEL_COLUMNS = [
    ID_COLUMN,
    "asistencia_pct",
    "promedio_actual",
    "reprobadas_acum",
    "reportes_totales",
    "carga_horaria",
    "nivel_estres",
    "problemas_transporte",
]

EXCEL_INPUT_COLUMNS = EXCEL_COLUMNS[1:]

NUMERIC_FEATURES = [
    "porcentaje_asistencia_mensual",
    "promedio_calificaciones_actual",
    "materias_reprobadas_acumuladas",
    "cantidad_reportes_docentes",
]

CATEGORICAL_FEATURES = [
    "percepcion_carga_horaria",
    "nivel_estres_reportado",
    "problemas_transporte",
]

TARGET_CLASSES = ["Bajo", "Medio", "Alto"]

MODEL_COLUMNS = [ID_COLUMN] + NUMERIC_FEATURES + CATEGORICAL_FEATURES
REQUIRED_COLUMNS = MODEL_COLUMNS + [TARGET_COLUMN]

EXCEL_TO_MODEL_COLUMNS = {
    ID_COLUMN: ID_COLUMN,
    "asistencia_pct": "porcentaje_asistencia_mensual",
    "promedio_actual": "promedio_calificaciones_actual",
    "reprobadas_acum": "materias_reprobadas_acumuladas",
    "reportes_totales": "cantidad_reportes_docentes",
    "carga_horaria": "percepcion_carga_horaria",
    "nivel_estres": "nivel_estres_reportado",
    "problemas_transporte": "problemas_transporte",
    EXCEL_TARGET_COLUMN: TARGET_COLUMN,
}

DEFAULT_COLUMN_ALIASES = {
    "matricula": ID_COLUMN,
    "id": ID_COLUMN,
    "asistencia_pct": "porcentaje_asistencia_mensual",
    "asistencia": "porcentaje_asistencia_mensual",
    "asistencia_%": "porcentaje_asistencia_mensual",
    "asistencia_mensual": "porcentaje_asistencia_mensual",
    "porcentaje_asistencia": "porcentaje_asistencia_mensual",
    "promedio_actual": "promedio_calificaciones_actual",
    "promedio": "promedio_calificaciones_actual",
    "promedio_general": "promedio_calificaciones_actual",
    "promedio_calificaciones": "promedio_calificaciones_actual",
    "reprobadas_acum": "materias_reprobadas_acumuladas",
    "materias_reprobadas": "materias_reprobadas_acumuladas",
    "reprobadas_acumuladas": "materias_reprobadas_acumuladas",
    "reportes_totales": "cantidad_reportes_docentes",
    "reportes_docentes": "cantidad_reportes_docentes",
    "cantidad_reportes": "cantidad_reportes_docentes",
    "carga_horaria": "percepcion_carga_horaria",
    "nivel_estres": "nivel_estres_reportado",
    "estres": "nivel_estres_reportado",
    "transporte": "problemas_transporte",
    "problemas_transporte": "problemas_transporte",
    "riesgo_historico": TARGET_COLUMN,
    "nivel_riesgo": TARGET_COLUMN,
}

CANONICAL_CATEGORY_MAP = {
    "percepcion_carga_horaria": {
        "manejable": "Manejable",
        "pesada": "Pesada",
        "excesiva": "Excesiva",
    },
    "nivel_estres_reportado": {
        "bajo": "Bajo",
        "controlable": "Controlable",
        "afecta desempeno": "Afecta desempeño",
        "afecta desempeño": "Afecta desempeño",
        "severo": "Severo",
    },
    "problemas_transporte": {
        "frecuente": "Frecuente",
        "ocasional": "Ocasional",
        "nunca": "Nunca",
    },
    TARGET_COLUMN: {
        "bajo": "Bajo",
        "medio": "Medio",
        "alto": "Alto",
    },
}

EXCEL_CATEGORICAL_COLUMNS = ["carga_horaria", "nivel_estres", "problemas_transporte"]

TEMPORAL_CATEGORY_VALUE = "No_Reportado"


def normalizar_clave(valor: Any) -> str:
    """Normaliza texto para hacer coincidir alias y categorías."""

    texto = "" if pd.isna(valor) else str(valor)
    texto = " ".join(texto.strip().split())
    texto = unicodedata.normalize("NFKD", texto)
    texto = "".join(caracter for caracter in texto if not unicodedata.combining(caracter))
    return texto.lower()


def limpiar_texto(valor: Any) -> Any:
    """Convierte celdas vacías en NaN y recorta espacios sobrantes."""

    if pd.isna(valor):
        return np.nan
    texto = str(valor).strip()
    if not texto:
        return np.nan
    return " ".join(texto.split())


def mapear_columna_original(nombre_columna: str, mapeo_columnas: Mapping[str, str] | None) -> str:
    """Resuelve un nombre de columna de origen hacia el esquema canónico."""

    alias_lookup = {normalizar_clave(alias): destino for alias, destino in DEFAULT_COLUMN_ALIASES.items()}
    if mapeo_columnas:
        alias_lookup.update({normalizar_clave(alias): destino for alias, destino in mapeo_columnas.items()})

    clave = normalizar_clave(nombre_columna)
    return alias_lookup.get(clave, nombre_columna.strip())


def normalizar_categoria(valor: Any, columna: str) -> Any:
    """Limpia y canoniza valores categóricos conocidos."""

    if pd.isna(valor):
        return np.nan

    texto = " ".join(str(valor).strip().split())
    mapa = CANONICAL_CATEGORY_MAP.get(columna, {})
    return mapa.get(normalizar_clave(texto), texto)


def preparar_excel_bruto(
    df: pd.DataFrame,
    mapeo_columnas: Mapping[str, str] | None = None,
) -> pd.DataFrame:
    """Valida el esquema de Excel y estandariza los nombres de columnas."""

    datos = df.copy()
    datos.columns = [str(columna).strip() for columna in datos.columns]
    datos = datos.dropna(how="all")
    datos = datos.replace(r"^\s*$", np.nan, regex=True)

    alias_lookup = {normalizar_clave(alias): destino for alias, destino in DEFAULT_COLUMN_ALIASES.items()}
    alias_lookup.update({normalizar_clave(alias): destino for alias, destino in EXCEL_TO_MODEL_COLUMNS.items()})
    if mapeo_columnas:
        alias_lookup.update({normalizar_clave(alias): destino for alias, destino in mapeo_columnas.items()})

    columnas_mapeadas = {}
    for columna in datos.columns:
        columnas_mapeadas[columna] = alias_lookup.get(normalizar_clave(columna), columna)

    datos = datos.rename(columns=columnas_mapeadas)

    columnas_requeridas = [ID_COLUMN] + NUMERIC_FEATURES + CATEGORICAL_FEATURES
    faltantes = [col for col in columnas_requeridas if col not in datos.columns]
    if faltantes:
        raise ValueError("Faltan columnas obligatorias en el Excel: " + ", ".join(faltantes))

    if TARGET_COLUMN not in datos.columns and EXCEL_TARGET_COLUMN in datos.columns:
        datos = datos.rename(columns={EXCEL_TARGET_COLUMN: TARGET_COLUMN})

    return datos


def limpiar_dataframe_entrenamiento(
    df: pd.DataFrame,
    mapeo_columnas: Mapping[str, str] | None = None,
) -> pd.DataFrame:
    """Limpia y estandariza el DataFrame de entrenamiento o inferencia."""

    datos = preparar_excel_bruto(df, mapeo_columnas=mapeo_columnas)

    for columna in NUMERIC_FEATURES:
        datos[columna] = pd.to_numeric(datos[columna], errors="coerce")

    for columna in CATEGORICAL_FEATURES:
        datos[columna] = datos[columna].map(
            lambda valor, col=columna: TEMPORAL_CATEGORY_VALUE if pd.isna(valor) else normalizar_categoria(valor, col)
        )

    if TARGET_COLUMN in datos.columns:
        datos[TARGET_COLUMN] = datos[TARGET_COLUMN].map(lambda valor: normalizar_categoria(valor, TARGET_COLUMN))

    if ID_COLUMN not in datos.columns:
        raise ValueError(f"Falta la columna obligatoria {ID_COLUMN}.")

    columnas_salida = [ID_COLUMN] + NUMERIC_FEATURES + CATEGORICAL_FEATURES
    if TARGET_COLUMN in datos.columns:
        columnas_salida.append(TARGET_COLUMN)

    return datos[columnas_salida].reset_index(drop=True)


def leer_excel_sat(
    ruta_excel: str | Path,
    mapeo_columnas: Mapping[str, str] | None = None,
    requiere_target: bool = False,
) -> pd.DataFrame:
    """Lee un archivo .xlsx del SAT y devuelve un DataFrame limpio y estandarizado."""

    ruta = Path(ruta_excel)
    if not ruta.exists():
        raise FileNotFoundError(f"No se encontró el archivo Excel: {ruta}")

    try:
        df = pd.read_excel(ruta, engine="openpyxl", dtype=object)
    except ImportError as exc:
        raise ImportError(
            "Falta la dependencia 'openpyxl', necesaria para leer archivos .xlsx."
        ) from exc

    datos = limpiar_dataframe_entrenamiento(df, mapeo_columnas=mapeo_columnas)
    if requiere_target and TARGET_COLUMN not in datos.columns:
        raise ValueError(
            f"El archivo Excel debe incluir la columna de target '{EXCEL_TARGET_COLUMN}' o '{TARGET_COLUMN}'."
        )
    return datos


def leer_excel_entrenamiento(
    ruta_excel: str | Path,
    mapeo_columnas: Mapping[str, str] | None = None,
) -> pd.DataFrame:
    """Compatibilidad hacia atrás para el flujo de entrenamiento."""

    return leer_excel_sat(ruta_excel, mapeo_columnas=mapeo_columnas, requiere_target=True)


def crear_one_hot_encoder() -> OneHotEncoder:
    """Crea un OneHotEncoder compatible con distintas versiones de scikit-learn."""

    try:
        return OneHotEncoder(handle_unknown="ignore", sparse_output=False)
    except TypeError:
        return OneHotEncoder(handle_unknown="ignore", sparse=False)


def construir_preprocesador() -> ColumnTransformer:
    """Construye el ColumnTransformer para variables numéricas y categóricas."""

    pipeline_numerico = Pipeline(
        steps=[
            ("imputador", SimpleImputer(strategy="median")),
            ("escalador", StandardScaler()),
        ]
    )

    pipeline_categorico = Pipeline(
        steps=[
            ("imputador", SimpleImputer(strategy="most_frequent")),
            ("codificador", crear_one_hot_encoder()),
        ]
    )

    return ColumnTransformer(
        transformers=[
            ("numericas", pipeline_numerico, NUMERIC_FEATURES),
            ("categoricas", pipeline_categorico, CATEGORICAL_FEATURES),
        ],
        remainder="drop",
        verbose_feature_names_out=True,
    )


def construir_pipeline(random_state: int = 42) -> Pipeline:
    """Crea el pipeline completo de preprocesamiento + Random Forest."""

    preprocesador = construir_preprocesador()
    clasificador = RandomForestClassifier(
        n_estimators=300,
        random_state=random_state,
        class_weight="balanced",
        n_jobs=-1,
    )

    return Pipeline(
        steps=[
            ("preprocesamiento", preprocesador),
            ("modelo", clasificador),
        ]
    )


def puede_estratificar(y: pd.Series) -> bool:
    """Determina si el split estratificado es seguro para el tamaño actual."""

    conteos = y.value_counts(dropna=False)
    return len(conteos) > 1 and conteos.min() >= 2


def obtener_nombres_transformados(preprocesador: ColumnTransformer) -> list[str]:
    """Obtiene los nombres de features transformadas para trazabilidad."""

    try:
        nombres = preprocesador.get_feature_names_out()
        return [str(nombre) for nombre in nombres]
    except AttributeError:
        nombres = list(NUMERIC_FEATURES)
        codificador = preprocesador.named_transformers_["categoricas"].named_steps["codificador"]
        nombres.extend(codificador.get_feature_names_out(CATEGORICAL_FEATURES))
        return [str(nombre) for nombre in nombres]


def base_feature_from_transformed_name(nombre: str) -> tuple[str, str]:
    """Convierte un nombre transformado en la variable base y su etiqueta."""

    nombre_limpio = nombre.split("__", 1)[-1]
    for columna in CATEGORICAL_FEATURES:
        prefijo = f"{columna}_"
        if nombre_limpio.startswith(prefijo):
            categoria = nombre_limpio[len(prefijo) :]
            return columna, f"{columna}={categoria}"
    return nombre_limpio, nombre_limpio


def _parsear_indice_matricula(valor: Any) -> Any:
    """Normaliza la matrícula sin perder identificadores alfanuméricos."""

    if pd.isna(valor):
        return np.nan
    texto = str(valor).strip()
    if not texto:
        return np.nan
    if texto.isdigit():
        try:
            return int(texto)
        except ValueError:
            return texto
    return texto


def imprimir_importancias(modelo: Pipeline) -> None:
    """Imprime la importancia global de variables para transparencia RNF-12."""

    preprocesador = modelo.named_steps["preprocesamiento"]
    clasificador = modelo.named_steps["modelo"]
    nombres = obtener_nombres_transformados(preprocesador)
    importancias = clasificador.feature_importances_

    pares_ordenados = sorted(zip(nombres, importancias), key=lambda elemento: elemento[1], reverse=True)
    print("\n=== Importancia de variables transformadas ===")
    for nombre, importancia in pares_ordenados:
        print(f"{nombre}: {importancia:.6f}")

    agregadas: dict[str, float] = {}
    for nombre, importancia in pares_ordenados:
        variable_base, _ = base_feature_from_transformed_name(nombre)
        agregadas[variable_base] = agregadas.get(variable_base, 0.0) + float(importancia)

    print("\n=== Importancia agregada por variable original ===")
    for variable, importancia in sorted(agregadas.items(), key=lambda elemento: elemento[1], reverse=True):
        print(f"{variable}: {importancia:.6f}")


def entrenar_y_evaluar(
    df: pd.DataFrame,
    random_state: int = 42,
    test_size: float = 0.2,
) -> tuple[Pipeline, dict[str, Any]]:
    """Entrena el pipeline, evalúa el rendimiento y retorna métricas."""

    datos = limpiar_dataframe_entrenamiento(df)
    datos = datos.dropna(subset=[TARGET_COLUMN]).reset_index(drop=True)

    if datos.empty:
        raise ValueError("El conjunto de datos limpio no contiene filas válidas para entrenamiento.")

    X = datos[NUMERIC_FEATURES + CATEGORICAL_FEATURES]
    y = datos[TARGET_COLUMN]

    estrategia_estratificacion = y if puede_estratificar(y) else None
    X_entrenamiento, X_prueba, y_entrenamiento, y_prueba = train_test_split(
        X,
        y,
        test_size=test_size,
        random_state=random_state,
        stratify=estrategia_estratificacion,
    )

    modelo = construir_pipeline(random_state=random_state)
    modelo.fit(X_entrenamiento, y_entrenamiento)

    predicciones = modelo.predict(X_prueba)
    reporte = classification_report(
        y_prueba,
        predicciones,
        labels=TARGET_CLASSES,
        target_names=TARGET_CLASSES,
        zero_division=0,
    )
    print("\n=== classification_report ===")
    print(reporte)

    reporte_dict = classification_report(
        y_prueba,
        predicciones,
        labels=TARGET_CLASSES,
        target_names=TARGET_CLASSES,
        zero_division=0,
        output_dict=True,
    )

    f1_alto = float(reporte_dict.get("Alto", {}).get("f1-score", 0.0))
    recall_alto = float(reporte_dict.get("Alto", {}).get("recall", 0.0))

    print(f"F1-score clase Alto: {f1_alto:.4f}")
    print(f"Recall clase Alto: {recall_alto:.4f}")

    if f1_alto < 0.70:
        print(
            "Advertencia: el F1-score para la clase 'Alto' está por debajo del criterio mínimo de 0.70."
        )

    imprimir_importancias(modelo)

    metricas = {
        "classification_report": reporte_dict,
        "f1_alto": f1_alto,
        "recall_alto": recall_alto,
        "n_entrenamiento": int(len(X_entrenamiento)),
        "n_prueba": int(len(X_prueba)),
    }
    return modelo, metricas


def exportar_modelo(modelo: Pipeline, ruta_salida: str | Path = "modelo_sat_rf.pkl") -> Path:
    """Guarda el pipeline entrenado en disco usando joblib."""

    ruta = Path(ruta_salida)
    joblib.dump(modelo, ruta)
    print(f"\nModelo exportado correctamente en: {ruta.resolve()}")
    return ruta


def cargar_modelo(ruta_modelo: str | Path = "modelo_sat_rf.pkl") -> Pipeline:
    """Carga un pipeline entrenado desde disco."""

    ruta = Path(ruta_modelo)
    if not ruta.exists():
        raise FileNotFoundError(f"No se encontró el archivo del modelo: {ruta}")
    return joblib.load(ruta)


def preparar_input_inferencia(datos_alumno: Mapping[str, Any] | pd.DataFrame) -> pd.DataFrame:
    """Convierte una entrada JSON o DataFrame en el formato esperado por el modelo."""

    if isinstance(datos_alumno, pd.DataFrame):
        df = datos_alumno.copy()
    else:
        df = pd.DataFrame([dict(datos_alumno)])

    if TARGET_COLUMN in df.columns:
        df = df.drop(columns=[TARGET_COLUMN])
    if EXCEL_TARGET_COLUMN in df.columns:
        df = df.drop(columns=[EXCEL_TARGET_COLUMN])

    if ID_COLUMN not in df.columns:
        df[ID_COLUMN] = np.nan

    df = preparar_excel_bruto(df)

    for columna in NUMERIC_FEATURES:
        df[columna] = pd.to_numeric(df[columna], errors="coerce")

    for columna in CATEGORICAL_FEATURES:
        df[columna] = df[columna].map(
            lambda valor, col=columna: TEMPORAL_CATEGORY_VALUE if pd.isna(valor) else normalizar_categoria(valor, col)
        )

    return df[[ID_COLUMN] + NUMERIC_FEATURES + CATEGORICAL_FEATURES]


def explicar_prediccion_individual(
    modelo: Pipeline,
    datos_alumno: Mapping[str, Any] | pd.DataFrame,
) -> dict[str, Any]:
    """Predice el nivel de riesgo y devuelve los 3 factores más influyentes."""

    entrada = preparar_input_inferencia(datos_alumno)
    preprocesador = modelo.named_steps["preprocesamiento"]
    clasificador = modelo.named_steps["modelo"]

    matriz_entrada = entrada[NUMERIC_FEATURES + CATEGORICAL_FEATURES]
    prediccion = clasificador.predict(preprocesador.transform(matriz_entrada))[0]
    probabilidades = clasificador.predict_proba(preprocesador.transform(matriz_entrada))[0]
    probas_dict = {
        clase: float(probabilidad)
        for clase, probabilidad in zip(clasificador.classes_, probabilidades)
    }

    fila_transformada = preprocesador.transform(matriz_entrada)
    if hasattr(fila_transformada, "toarray"):
        fila_transformada = fila_transformada.toarray()
    fila_transformada = np.asarray(fila_transformada)[0]

    nombres_transformados = obtener_nombres_transformados(preprocesador)
    importancias = clasificador.feature_importances_

    contribuciones: dict[str, list[dict[str, Any]]] = {}
    for nombre, valor_transformado, importancia in zip(
        nombres_transformados,
        fila_transformada,
        importancias,
    ):
        variable_base, etiqueta = base_feature_from_transformed_name(nombre)
        peso = float(abs(valor_transformado) * importancia)
        contribuciones.setdefault(variable_base, []).append(
            {
                "etiqueta": etiqueta,
                "valor_transformado": float(valor_transformado),
                "importancia": float(importancia),
                "peso_estimado": peso,
            }
        )

    resumen = []
    for variable_base, items in contribuciones.items():
        item_principal = max(items, key=lambda elemento: elemento["peso_estimado"])
        resumen.append(
            {
                "variable": variable_base,
                "factor": item_principal["etiqueta"],
                "peso_estimado": item_principal["peso_estimado"],
            }
        )

    resumen = sorted(resumen, key=lambda elemento: elemento["peso_estimado"], reverse=True)[:3]

    if len(entrada) > 0:
        fila_original = entrada.iloc[0].to_dict()
    else:
        fila_original = {}

    factores_detallados = []
    for elemento in resumen:
        variable = elemento["variable"]
        factores_detallados.append(
            {
                "variable": variable,
                "factor": elemento["factor"],
                "valor_observado": fila_original.get(variable),
                "peso_estimado": round(float(elemento["peso_estimado"]), 6),
            }
        )

    return {
        "nivel_riesgo": prediccion,
        "probabilidades": probas_dict,
        "factores_principales": factores_detallados,
    }


def entrenar_desde_excel(
    ruta_excel: str | Path,
    ruta_salida_modelo: str | Path = "modelo_sat_rf.pkl",
    mapeo_columnas: Mapping[str, str] | None = None,
) -> tuple[Pipeline, dict[str, Any], Path]:
    """Atajo para leer, entrenar, evaluar y exportar el pipeline."""

    df = leer_excel_sat(ruta_excel, mapeo_columnas=mapeo_columnas, requiere_target=True)
    modelo, metricas = entrenar_y_evaluar(df)
    ruta_modelo = exportar_modelo(modelo, ruta_salida_modelo)
    return modelo, metricas, ruta_modelo


def extraer_factores_fila(modelo: Pipeline, fila: pd.DataFrame) -> list[dict[str, Any]]:
    """Extrae los 3 factores más influyentes para una fila ya preparada."""

    preprocesador = modelo.named_steps["preprocesamiento"]
    clasificador = modelo.named_steps["modelo"]

    matriz_fila = preprocesador.transform(fila[NUMERIC_FEATURES + CATEGORICAL_FEATURES])
    if hasattr(matriz_fila, "toarray"):
        matriz_fila = matriz_fila.toarray()
    matriz_fila = np.asarray(matriz_fila)[0]

    nombres_transformados = obtener_nombres_transformados(preprocesador)
    contribuciones = []
    for nombre, valor_transformado, importancia in zip(
        nombres_transformados,
        matriz_fila,
        clasificador.feature_importances_,
    ):
        variable_base, etiqueta = base_feature_from_transformed_name(nombre)
        contribuciones.append(
            {
                "variable": variable_base,
                "factor": etiqueta,
                "peso_estimado": float(abs(valor_transformado) * importancia),
            }
        )

    resumen = {}
    for contribucion in contribuciones:
        actual = resumen.get(contribucion["variable"])
        if actual is None or contribucion["peso_estimado"] > actual["peso_estimado"]:
            resumen[contribucion["variable"]] = contribucion

    return sorted(resumen.values(), key=lambda elemento: elemento["peso_estimado"], reverse=True)[:3]


def predecir_lote_excel(
    ruta_excel_entrada: str | Path,
    ruta_modelo_pkl: str | Path,
) -> pd.DataFrame:
    """Predice riesgo y factores clave para un Excel de alumnos sin target."""

    modelo = cargar_modelo(ruta_modelo_pkl)
    ruta = Path(ruta_excel_entrada)
    if not ruta.exists():
        raise FileNotFoundError(f"No se encontró el archivo Excel: {ruta}")

    try:
        datos_originales = pd.read_excel(ruta, engine="openpyxl", dtype=object)
    except ImportError as exc:
        raise ImportError(
            "Falta la dependencia 'openpyxl', necesaria para leer archivos .xlsx."
        ) from exc

    datos_originales.columns = [str(columna).strip() for columna in datos_originales.columns]
    datos_originales = datos_originales.dropna(how="all").reset_index(drop=True)

    datos = leer_excel_sat(ruta, requiere_target=False)

    if len(datos_originales) != len(datos):
        datos_originales = datos_originales.iloc[: len(datos)].reset_index(drop=True)

    columna_original = datos_originales.copy()
    if ID_COLUMN not in columna_original.columns:
        columna_original[ID_COLUMN] = datos[ID_COLUMN].values

    entrada = datos[[ID_COLUMN] + NUMERIC_FEATURES + CATEGORICAL_FEATURES].copy()
    predicciones = modelo.predict(entrada[NUMERIC_FEATURES + CATEGORICAL_FEATURES])

    resultados = columna_original.copy()
    resultados["riesgo_predicho"] = predicciones

    factores_1: list[str] = []
    factores_2: list[str] = []
    factores_3: list[str] = []

    for indice in range(len(entrada)):
        fila = entrada.iloc[[indice]]
        factores = extraer_factores_fila(modelo, fila)
        factores_nombres = [elemento["factor"] for elemento in factores]
        while len(factores_nombres) < 3:
            factores_nombres.append("")
        factores_1.append(factores_nombres[0])
        factores_2.append(factores_nombres[1])
        factores_3.append(factores_nombres[2])

    resultados["factor_clave_1"] = factores_1
    resultados["factor_clave_2"] = factores_2
    resultados["factor_clave_3"] = factores_3
    return resultados


def construir_argumentos() -> argparse.Namespace:
    """Define la interfaz de línea de comandos del script."""

    parser = argparse.ArgumentParser(
        description="Entrenamiento del modelo SAT con RandomForestClassifier."
    )
    parser.add_argument(
        "--excel",
        type=str,
        required=True,
        help="Ruta al archivo .xlsx con los datos de entrenamiento.",
    )
    parser.add_argument(
        "--salida-modelo",
        type=str,
        default="modelo_sat_rf.pkl",
        help="Ruta de salida para el archivo del modelo exportado.",
    )
    parser.add_argument(
        "--mapeo-columnas-json",
        type=str,
        default=None,
        help="JSON opcional para sobrescribir alias de columnas.",
    )
    return parser.parse_args()


def main() -> None:
    """Punto de entrada del script de entrenamiento."""

    args = construir_argumentos()
    mapeo_columnas = json.loads(args.mapeo_columnas_json) if args.mapeo_columnas_json else None
    entrenar_desde_excel(args.excel, args.salida_modelo, mapeo_columnas=mapeo_columnas)


if __name__ == "__main__":
    main()