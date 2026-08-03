<?php
/**
 * API de Reportes - PagAlumnosP
 * Generación de reportes con filtros y exportación CSV/PDF
 */
require_once __DIR__ . '/../classes/Auth.php';

if (!Auth::isLoggedIn()) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

Auth::requirePermission('reportes.ver');

$db = Database::getInstance();
$tipo = $_GET['tipo'] ?? '';
$formato = $_GET['formato'] ?? 'json';

try {
    $data = [];
    $titulo = '';
    $columnas = [];

    switch ($tipo) {
        case 'riesgo':
            $result = getReporteRiesgo($db);
            $data = $result['data'];
            $titulo = 'Reporte de Estudiantes en Riesgo';
            $columnas = ['Matrícula', 'Alumno', 'Carrera', 'Semestre', 'Grupo', 'Promedio', 'Asistencia %', 'Nivel de Riesgo'];
            break;

        case 'alertas':
            $result = getReporteAlertas($db);
            $data = $result['data'];
            $titulo = 'Reporte de Alertas';
            $columnas = ['Alumno', 'Matrícula', 'Nivel', 'Motivo', 'Estado', 'Tutor', 'Fecha'];
            break;

        case 'indicadores':
            $result = getReporteIndicadores($db);
            $data = $result['data'];
            $titulo = 'Indicadores Académicos';
            $columnas = ['Materia', 'Alumnos', 'Promedio General', 'Aprobados', 'Reprobados', '% Reprobación'];
            break;

        case 'seguimiento':
            $result = getReporteSeguimiento($db);
            $data = $result['data'];
            $titulo = 'Reporte de Seguimientos';
            $columnas = ['Alumno', 'Matrícula', 'Tipo', 'Descripción', 'Resultado', 'Fecha', 'Registrado por'];
            break;

        default:
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Tipo de reporte no válido. Use: riesgo, alertas, indicadores, seguimiento']);
            exit;
    }

    // Formato de salida
    switch ($formato) {
        case 'csv':
            exportCSV($data, $columnas, $titulo, $tipo);
            break;
        case 'pdf':
            exportPDF($data, $columnas, $titulo, $tipo);
            break;
        default:
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'titulo' => $titulo,
                'columnas' => $columnas,
                'data' => $data,
                'total' => count($data),
                'extras' => $result['extras'] ?? []
            ]);
    }

} catch (Exception $e) {
    error_log("API Reportes Error: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

// ── Reporte: Riesgo ──
function getReporteRiesgo(Database $db): array {
    $carrera = $_GET['carrera_id'] ?? '';
    $nivel = $_GET['nivel'] ?? '';

    $alumnos = $db->fetchAll("
        SELECT a.matricula, CONCAT(a.nombre, ' ', a.apellido_paterno, ' ', COALESCE(a.apellido_materno, '')) as alumno,
            c.clave as carrera, a.semestre, g.nombre as grupo,
            COALESCE(cal.promedio, NULL) as promedio,
            COALESCE(asist.porcentaje, NULL) as asistencia
        FROM alumnos a
        JOIN carreras c ON a.carrera_id = c.id
        JOIN grupos g ON a.grupo_id = g.id
        LEFT JOIN (SELECT alumno_id, ROUND(AVG(calificacion), 2) as promedio FROM calificaciones WHERE periodo = '2026-1' GROUP BY alumno_id) cal ON a.id = cal.alumno_id
        LEFT JOIN (SELECT alumno_id, ROUND(SUM(CASE WHEN estado IN ('presente','justificado') THEN 1 ELSE 0 END)/COUNT(*)*100) as porcentaje FROM asistencias GROUP BY alumno_id) asist ON a.id = asist.alumno_id
        WHERE a.estado = 'activo'" . ($carrera ? " AND a.carrera_id = " . (int)$carrera : "") . "
        ORDER BY a.apellido_paterno
    ");

    // Calcular nivel de riesgo
    foreach ($alumnos as &$a) {
        $p = $a['promedio'];
        $as = $a['asistencia'];
        if ($p === null && $as === null) { $a['nivel'] = 'sin_datos'; }
        elseif (($p !== null && $p < 60) || ($as !== null && $as < 60)) { $a['nivel'] = 'critico'; }
        elseif (($p !== null && $p < 70) || ($as !== null && $as < 75)) { $a['nivel'] = 'alto'; }
        elseif (($p !== null && $p < 85) || ($as !== null && $as < 90)) { $a['nivel'] = 'medio'; }
        else { $a['nivel'] = 'bajo'; }

        $a['promedio'] = $a['promedio'] !== null ? number_format($a['promedio'], 2) : 'N/A';
        $a['asistencia'] = $a['asistencia'] !== null ? $a['asistencia'] . '%' : 'N/A';
    }

    if ($nivel) {
        $alumnos = array_values(array_filter($alumnos, fn($a) => $a['nivel'] === $nivel));
    }

    // Map to row arrays
    $rows = array_map(fn($a) => [
        $a['matricula'], $a['alumno'], $a['carrera'], $a['semestre'] . '°',
        $a['grupo'], $a['promedio'], $a['asistencia'], ucfirst($a['nivel'])
    ], $alumnos);

    return ['data' => $rows];
}

// ── Reporte: Alertas ──
function getReporteAlertas(Database $db): array {
    $estado = $_GET['estado'] ?? '';

    $sql = "
        SELECT CONCAT(a.nombre, ' ', a.apellido_paterno) as alumno, a.matricula,
            al.nivel_riesgo, al.motivo, al.estado,
            COALESCE(CONCAT(t.nombre, ' ', t.apellido), 'Sin tutor') as tutor,
            DATE_FORMAT(al.created_at, '%d/%m/%Y') as fecha
        FROM alertas al
        JOIN alumnos a ON al.alumno_id = a.id
        LEFT JOIN usuarios t ON al.tutor_id = t.id
        WHERE 1=1" . ($estado ? " AND al.estado = '" . addslashes($estado) . "'" : "") . "
        ORDER BY al.created_at DESC
    ";

    $alertas = $db->fetchAll($sql);

    $niveles = ['medio' => 'Medio', 'alto' => 'Alto', 'critico' => 'Crítico'];
    $estados = ['pendiente' => 'Pendiente', 'en_seguimiento' => 'En seguimiento', 'atendida' => 'Atendida', 'cerrada' => 'Cerrada'];

    $rows = array_map(fn($a) => [
        $a['alumno'], $a['matricula'],
        $niveles[$a['nivel_riesgo']] ?? $a['nivel_riesgo'],
        $a['motivo'],
        $estados[$a['estado']] ?? $a['estado'],
        $a['tutor'], $a['fecha']
    ], $alertas);

    return ['data' => $rows];
}

// ── Reporte: Indicadores ──
function getReporteIndicadores(Database $db): array {
    $materias = $db->fetchAll("
        SELECT m.nombre as materia,
            COUNT(DISTINCT c.alumno_id) as total_alumnos,
            ROUND(AVG(c.calificacion), 2) as promedio,
            SUM(CASE WHEN c.calificacion >= 70 THEN 1 ELSE 0 END) as aprobados,
            SUM(CASE WHEN c.calificacion < 70 THEN 1 ELSE 0 END) as reprobados
        FROM materias m
        JOIN calificaciones c ON m.id = c.materia_id
        WHERE c.periodo = '2026-1'
        GROUP BY m.id, m.nombre
        ORDER BY promedio ASC
    ");

    $rows = array_map(fn($m) => [
        $m['materia'], $m['total_alumnos'],
        number_format($m['promedio'], 2),
        $m['aprobados'], $m['reprobados'],
        $m['total_alumnos'] > 0 ? round(($m['reprobados'] / $m['total_alumnos']) * 100, 1) . '%' : '0%'
    ], $materias);

    return ['data' => $rows];
}

// ── Reporte: Seguimiento ──
function getReporteSeguimiento(Database $db): array {
    $alumnoId = $_GET['alumno_id'] ?? '';

    $sql = "
        SELECT CONCAT(a.nombre, ' ', a.apellido_paterno) as alumno, a.matricula,
            s.tipo, s.descripcion, COALESCE(s.resultado, '—') as resultado,
            DATE_FORMAT(s.fecha_accion, '%d/%m/%Y') as fecha,
            CONCAT(u.nombre, ' ', u.apellido) as registrado_por
        FROM seguimientos s
        JOIN alumnos a ON s.alumno_id = a.id
        JOIN usuarios u ON s.registrado_por = u.id
        WHERE 1=1" . ($alumnoId ? " AND s.alumno_id = " . (int)$alumnoId : "") . "
        ORDER BY s.fecha_accion DESC
    ";

    $seguimientos = $db->fetchAll($sql);
    $tipos = ['observacion' => 'Observación', 'entrevista' => 'Entrevista', 'canalizacion' => 'Canalización',
              'llamada_tutor' => 'Llamada tutor', 'compromiso' => 'Compromiso', 'otro' => 'Otro'];

    $rows = array_map(fn($s) => [
        $s['alumno'], $s['matricula'],
        $tipos[$s['tipo']] ?? $s['tipo'],
        $s['descripcion'], $s['resultado'], $s['fecha'], $s['registrado_por']
    ], $seguimientos);

    return ['data' => $rows];
}

// ── Exportar CSV ──
function exportCSV(array $data, array $columnas, string $titulo, string $tipo): void {
    $filename = 'reporte_' . $tipo . '_' . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"{$filename}\"");

    $output = fopen('php://output', 'w');

    // BOM for Excel UTF-8
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // Header row
    fputcsv($output, $columnas);

    // Data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

// ── Exportar PDF (HTML para impresión) ──
function exportPDF(array $data, array $columnas, string $titulo, string $tipo): void {
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($titulo) ?></title>
    <style>
        @media print { body { margin: 0; } .no-print { display: none !important; } }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; padding: 2rem; color: #1a1a2e; font-size: 12px; }
        .header { text-align: center; margin-bottom: 1.5rem; border-bottom: 2px solid #4361ee; padding-bottom: 1rem; }
        .header h1 { font-size: 1.4rem; color: #4361ee; margin-bottom: 0.25rem; }
        .header p { color: #6c757d; font-size: 0.85rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th { background: #4361ee; color: #fff; padding: 0.5rem 0.75rem; text-align: left; font-size: 0.8rem; font-weight: 600; }
        td { padding: 0.4rem 0.75rem; border-bottom: 1px solid #e0e0e0; font-size: 0.8rem; }
        tr:nth-child(even) { background: #f8f9ff; }
        .footer { margin-top: 1.5rem; text-align: center; color: #6c757d; font-size: 0.75rem; border-top: 1px solid #e0e0e0; padding-top: 0.75rem; }
        .actions { text-align: center; margin-bottom: 1rem; }
        .btn-print { background: #4361ee; color: #fff; border: none; padding: 0.6rem 1.5rem; border-radius: 6px; cursor: pointer; font-size: 0.9rem; }
        .btn-print:hover { background: #3a56d4; }
    </style>
</head>
<body>
    <div class="actions no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimir / Guardar como PDF</button>
        <button class="btn-print" onclick="window.close()" style="background:#6c757d;margin-left:0.5rem;">Cerrar</button>
    </div>

    <div class="header">
        <h1><?= htmlspecialchars($titulo) ?></h1>
        <p>PagAlumnosP — Sistema de Retención Estudiantil | Generado: <?= date('d/m/Y H:i') ?></p>
    </div>

    <p style="margin-bottom:0.5rem;font-size:0.85rem;color:#555;">Total de registros: <strong><?= count($data) ?></strong></p>

    <table>
        <thead>
            <tr>
                <?php foreach ($columnas as $col): ?>
                <th><?= htmlspecialchars($col) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
            <tr><td colspan="<?= count($columnas) ?>" style="text-align:center;padding:2rem;color:#999;">Sin datos para mostrar</td></tr>
            <?php else: ?>
            <?php foreach ($data as $row): ?>
            <tr>
                <?php foreach ($row as $cell): ?>
                <td><?= htmlspecialchars($cell ?? '') ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        PagAlumnosP &copy; <?= date('Y') ?> — Reporte generado automáticamente
    </div>
</body>
</html>
<?php
    exit;
}
