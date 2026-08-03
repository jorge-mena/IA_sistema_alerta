<?php
/**
 * API de Expedientes - PagAlumnosP
 * Lista alumnos con cálculo dinámico de riesgo
 */
require_once __DIR__ . '/../classes/Auth.php';

header('Content-Type: application/json');

if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$db = Database::getInstance();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        handleGet($db);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    error_log("API Expedientes Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGet(Database $db): void {
    Auth::requirePermission('expedientes.ver');
    
    $carrera = $_GET['carrera_id'] ?? '';
    $grupo = $_GET['grupo_id'] ?? '';
    $riesgo = $_GET['riesgo'] ?? '';
    $limit = $_GET['limit'] ?? '';

    // Obtener alumnos con promedio de calificaciones y porcentaje de asistencia
    $sql = "
        SELECT 
            a.id, a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno,
            a.email, a.semestre, a.estado,
            c.nombre as carrera_nombre, c.clave as carrera_clave,
            g.nombre as grupo_nombre,
            COALESCE(cal.promedio, NULL) as promedio_general,
            COALESCE(asist.porcentaje, NULL) as porcentaje_asistencia,
            COALESCE(asist.total_clases, 0) as total_clases,
            COALESCE(asist.asistencias, 0) as total_asistencias
        FROM alumnos a
        JOIN carreras c ON a.carrera_id = c.id
        JOIN grupos g ON a.grupo_id = g.id
        LEFT JOIN (
            SELECT alumno_id, ROUND(AVG(calificacion), 2) as promedio
            FROM calificaciones
            WHERE periodo = '2026-1'
            GROUP BY alumno_id
        ) cal ON a.id = cal.alumno_id
        LEFT JOIN (
            SELECT alumno_id,
                COUNT(*) as total_clases,
                SUM(CASE WHEN estado IN ('presente','justificado') THEN 1 ELSE 0 END) as asistencias,
                ROUND(SUM(CASE WHEN estado IN ('presente','justificado') THEN 1 ELSE 0 END) / COUNT(*) * 100) as porcentaje
            FROM asistencias
            GROUP BY alumno_id
        ) asist ON a.id = asist.alumno_id
        WHERE a.estado = 'activo'
    ";
    
    $params = [];
    
    if ($carrera) {
        $sql .= " AND a.carrera_id = ?";
        $params[] = (int)$carrera;
    }
    
    if ($grupo) {
        $sql .= " AND a.grupo_id = ?";
        $params[] = (int)$grupo;
    }

    $sql .= " ORDER BY a.apellido_paterno, a.nombre";
    
    if ($limit) {
        $sql .= " LIMIT " . (int)$limit;
    }
    
    $alumnos = $db->fetchAll($sql, $params);
    
    // Calcular nivel de riesgo para cada alumno
    foreach ($alumnos as &$alumno) {
        $promedio = $alumno['promedio_general'];
        $asistencia = $alumno['porcentaje_asistencia'];
        
        // Obtener calificaciones individuales por materia
        $calPorMateria = $db->fetchAll(
            "SELECT m.nombre as materia, ROUND(AVG(c.calificacion), 2) as promedio
             FROM calificaciones c
             JOIN materias m ON c.materia_id = m.id
             WHERE c.alumno_id = ? AND c.periodo = '2026-1'
             GROUP BY c.materia_id",
            [$alumno['id']]
        );
        $alumno['calificaciones_materia'] = $calPorMateria;
        
        // Determinar nivel de riesgo
        if ($promedio === null && $asistencia === null) {
            $alumno['nivel_riesgo'] = 'sin_datos';
        } elseif (($promedio !== null && $promedio < 60) || ($asistencia !== null && $asistencia < 60)) {
            $alumno['nivel_riesgo'] = 'critico';
        } elseif (($promedio !== null && $promedio < 70) || ($asistencia !== null && $asistencia < 75)) {
            $alumno['nivel_riesgo'] = 'alto';
        } elseif (($promedio !== null && $promedio < 85) || ($asistencia !== null && $asistencia < 90)) {
            $alumno['nivel_riesgo'] = 'medio';
        } else {
            $alumno['nivel_riesgo'] = 'bajo';
        }
    }
    
    // Filtrar por riesgo si se especificó
    if ($riesgo && $riesgo !== 'todos') {
        $alumnos = array_values(array_filter($alumnos, fn($a) => $a['nivel_riesgo'] === $riesgo));
    }
    
    // Obtener carreras y grupos para filtros
    $carreras = $db->fetchAll("SELECT id, nombre, clave FROM carreras WHERE activo = 1 ORDER BY nombre");
    $grupos = $db->fetchAll("SELECT g.id, g.nombre, g.semestre, g.turno, g.carrera_id, c.clave as carrera_clave FROM grupos g JOIN carreras c ON g.carrera_id = c.id WHERE g.activo = 1 ORDER BY c.clave, g.semestre, g.nombre");
    
    echo json_encode([
        'success' => true,
        'data' => $alumnos,
        'carreras' => $carreras,
        'grupos' => $grupos
    ]);
}
