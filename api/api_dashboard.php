<?php
/**
 * API Dashboard - PagAlumnosP
 * Datos completos para el dashboard de indicadores
 */
require_once __DIR__ . '/../classes/Auth.php';

header('Content-Type: application/json');

if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$db = Database::getInstance();

try {
    $periodo = $_GET['periodo'] ?? '2026-1';
    $grupoId = $_GET['grupo_id'] ?? '';

    $grupoFilter = '';
    $grupoFilterCal = '';
    $grupoFilterAsist = '';
    $params = [];

    if ($grupoId) {
        $grupoFilter = ' AND a.grupo_id = ?';
        $grupoFilterCal = ' AND cal_a.grupo_id = ?';
        $grupoFilterAsist = ' AND asist_a.grupo_id = ?';
    }

    // ── 1. Total de estudiantes registrados ──
    $sqlTotal = "SELECT COUNT(*) as total FROM alumnos a WHERE a.estado = 'activo'" . $grupoFilter;
    $paramsTotal = $grupoId ? [(int)$grupoId] : [];
    $totalEstudiantes = $db->fetchOne($sqlTotal, $paramsTotal)['total'] ?? 0;

    // ── 2. Estudiantes por nivel de riesgo ──
    $sqlAlumnos = "
        SELECT a.id,
            COALESCE(cal.promedio, NULL) as promedio,
            COALESCE(asist.porcentaje, NULL) as asistencia
        FROM alumnos a
        LEFT JOIN (
            SELECT alumno_id, ROUND(AVG(calificacion), 2) as promedio
            FROM calificaciones WHERE periodo = ?
            GROUP BY alumno_id
        ) cal ON a.id = cal.alumno_id
        LEFT JOIN (
            SELECT alumno_id,
                ROUND(SUM(CASE WHEN estado IN ('presente','justificado') THEN 1 ELSE 0 END)/COUNT(*)*100) as porcentaje
            FROM asistencias GROUP BY alumno_id
        ) asist ON a.id = asist.alumno_id
        WHERE a.estado = 'activo'" . $grupoFilter;
    
    $paramsAlumnos = [$periodo];
    if ($grupoId) $paramsAlumnos[] = (int)$grupoId;

    $alumnos = $db->fetchAll($sqlAlumnos, $paramsAlumnos);

    $riesgoCounts = ['critico' => 0, 'alto' => 0, 'medio' => 0, 'bajo' => 0, 'sin_datos' => 0];
    foreach ($alumnos as $a) {
        $p = $a['promedio'];
        $as = $a['asistencia'];
        if ($p === null && $as === null) { $riesgoCounts['sin_datos']++; }
        elseif (($p !== null && $p < 60) || ($as !== null && $as < 60)) { $riesgoCounts['critico']++; }
        elseif (($p !== null && $p < 70) || ($as !== null && $as < 75)) { $riesgoCounts['alto']++; }
        elseif (($p !== null && $p < 85) || ($as !== null && $as < 90)) { $riesgoCounts['medio']++; }
        else { $riesgoCounts['bajo']++; }
    }

    // ── 3. Porcentaje de asistencia promedio ──
    $sqlAsist = "
        SELECT ROUND(AVG(
            CASE WHEN asist.estado IN ('presente','justificado') THEN 100 ELSE 0 END
        ), 1) as promedio_asistencia
        FROM asistencias asist
        JOIN alumnos asist_a ON asist.alumno_id = asist_a.id
        WHERE asist_a.estado = 'activo'" . $grupoFilterAsist;
    
    $paramsAsist = $grupoId ? [(int)$grupoId] : [];
    $promedioAsistencia = $db->fetchOne($sqlAsist, $paramsAsist)['promedio_asistencia'] ?? 0;

    // ── 4. Materias con mayor reprobación ──
    $sqlReprobacion = "
        SELECT m.nombre as materia, m.clave,
            COUNT(DISTINCT c.alumno_id) as total_alumnos,
            ROUND(AVG(c.calificacion), 2) as promedio,
            SUM(CASE WHEN c.calificacion < 70 THEN 1 ELSE 0 END) as reprobados,
            ROUND(SUM(CASE WHEN c.calificacion < 70 THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) as pct_reprobacion
        FROM materias m
        JOIN calificaciones c ON m.id = c.materia_id
        JOIN alumnos cal_a ON c.alumno_id = cal_a.id
        WHERE c.periodo = ? AND cal_a.estado = 'activo'" . $grupoFilterCal . "
        GROUP BY m.id, m.nombre, m.clave
        ORDER BY pct_reprobacion DESC
        LIMIT 5";
    
    $paramsReprob = [$periodo];
    if ($grupoId) $paramsReprob[] = (int)$grupoId;
    $materiasReprobacion = $db->fetchAll($sqlReprobacion, $paramsReprob);

    // ── 5. Evolución de rendimiento por parciales ──
    $sqlEvolucion = "
        SELECT c.parcial,
            ROUND(AVG(c.calificacion), 2) as promedio_general,
            COUNT(DISTINCT c.alumno_id) as total_alumnos,
            SUM(CASE WHEN c.calificacion >= 70 THEN 1 ELSE 0 END) as aprobados,
            SUM(CASE WHEN c.calificacion < 70 THEN 1 ELSE 0 END) as reprobados
        FROM calificaciones c
        JOIN alumnos cal_a ON c.alumno_id = cal_a.id
        WHERE c.periodo = ? AND cal_a.estado = 'activo'" . $grupoFilterCal . "
        GROUP BY c.parcial
        ORDER BY c.parcial";
    
    $paramsEvol = [$periodo];
    if ($grupoId) $paramsEvol[] = (int)$grupoId;
    $evolucionRendimiento = $db->fetchAll($sqlEvolucion, $paramsEvol);

    // ── 6. Catálogos para filtros ──
    $grupos = $db->fetchAll("
        SELECT g.id, g.nombre, g.semestre, g.turno, c.clave as carrera_clave
        FROM grupos g JOIN carreras c ON g.carrera_id = c.id
        WHERE g.activo = 1
        ORDER BY c.clave, g.semestre, g.nombre
    ");

    $periodos = $db->fetchAll("
        SELECT DISTINCT periodo FROM calificaciones ORDER BY periodo DESC
    ");

    // ── 7. Alertas pendientes ──
    $sqlAlertas = "SELECT COUNT(*) as total FROM alertas WHERE estado = 'pendiente'";
    $alertasPendientes = $db->fetchOne($sqlAlertas)['total'] ?? 0;

    // ── 8. Total docentes activos ──
    $totalDocentes = $db->fetchOne("
        SELECT COUNT(*) as total FROM usuarios u 
        JOIN roles r ON u.rol_id = r.id 
        WHERE r.nombre = 'Docente' AND u.activo = 1
    ")['total'] ?? 0;

    echo json_encode([
        'success' => true,
        'data' => [
            'total_estudiantes' => (int)$totalEstudiantes,
            'total_docentes' => (int)$totalDocentes,
            'alertas_pendientes' => (int)$alertasPendientes,
            'promedio_asistencia' => (float)$promedioAsistencia,
            'riesgo' => $riesgoCounts,
            'materias_reprobacion' => $materiasReprobacion,
            'evolucion_rendimiento' => $evolucionRendimiento,
        ],
        'filtros' => [
            'grupos' => $grupos,
            'periodos' => array_column($periodos, 'periodo'),
            'periodo_actual' => $periodo,
            'grupo_actual' => $grupoId
        ]
    ]);

} catch (Exception $e) {
    error_log("API Dashboard Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}
