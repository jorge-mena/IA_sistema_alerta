<?php
/**
 * API de Captura - PagAlumnosP
 * Endpoints para calificaciones y asistencias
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
    switch ($method) {
        case 'GET':
            handleGet($db);
            break;
        case 'POST':
            handlePost($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    error_log("API Captura Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGet(Database $db): void {
    Auth::requirePermission('captura.ver');
    
    $action = $_GET['action'] ?? '';
    $userId = $_SESSION['user_id'];
    $isAdmin = $_SESSION['user_rol_nombre'] === 'Administrador';
    
    switch ($action) {
        case 'mis_asignaciones':
            // Obtener grupos y materias asignadas al docente
            if ($isAdmin) {
                // Admin ve todas
                $asignaciones = $db->fetchAll("
                    SELECT dgm.id, dgm.grupo_id, dgm.materia_id, dgm.periodo,
                        g.nombre as grupo_nombre, g.semestre,
                        c.clave as carrera_clave, c.nombre as carrera_nombre,
                        m.nombre as materia_nombre, m.clave as materia_clave,
                        g.turno,
                        CONCAT(u.nombre, ' ', u.apellido) as docente_nombre
                    FROM docente_grupo_materia dgm
                    JOIN grupos g ON dgm.grupo_id = g.id
                    JOIN carreras c ON g.carrera_id = c.id
                    JOIN materias m ON dgm.materia_id = m.id
                    JOIN usuarios u ON dgm.docente_id = u.id
                    WHERE dgm.activo = 1
                    ORDER BY c.clave, g.semestre, g.nombre, m.nombre
                ");
            } else {
                $asignaciones = $db->fetchAll("
                    SELECT dgm.id, dgm.grupo_id, dgm.materia_id, dgm.periodo,
                        g.nombre as grupo_nombre, g.semestre,
                        c.clave as carrera_clave, c.nombre as carrera_nombre,
                        m.nombre as materia_nombre, m.clave as materia_clave,
                        g.turno
                    FROM docente_grupo_materia dgm
                    JOIN grupos g ON dgm.grupo_id = g.id
                    JOIN carreras c ON g.carrera_id = c.id
                    JOIN materias m ON dgm.materia_id = m.id
                    WHERE dgm.docente_id = ? AND dgm.activo = 1
                    ORDER BY c.clave, g.semestre, g.nombre, m.nombre
                ", [$userId]);
            }
            echo json_encode(['success' => true, 'data' => $asignaciones]);
            break;
            
        case 'alumnos_grupo':
            $grupoId = (int)($_GET['grupo_id'] ?? 0);
            if (!$grupoId) {
                echo json_encode(['success' => false, 'message' => 'grupo_id requerido']);
                return;
            }
            $alumnos = $db->fetchAll(
                "SELECT id, matricula, nombre, apellido_paterno, apellido_materno 
                 FROM alumnos WHERE grupo_id = ? AND estado = 'activo' 
                 ORDER BY apellido_paterno, nombre",
                [$grupoId]
            );
            echo json_encode(['success' => true, 'data' => $alumnos]);
            break;
            
        case 'asistencias':
            $grupoId = (int)($_GET['grupo_id'] ?? 0);
            $materiaId = (int)($_GET['materia_id'] ?? 0);
            $fecha = $_GET['fecha'] ?? date('Y-m-d');
            
            $asistencias = $db->fetchAll(
                "SELECT a.alumno_id, a.estado FROM asistencias a
                 JOIN alumnos al ON a.alumno_id = al.id
                 WHERE al.grupo_id = ? AND a.materia_id = ? AND a.fecha = ?",
                [$grupoId, $materiaId, $fecha]
            );
            echo json_encode(['success' => true, 'data' => $asistencias]);
            break;
            
        case 'calificaciones':
            $grupoId = (int)($_GET['grupo_id'] ?? 0);
            $materiaId = (int)($_GET['materia_id'] ?? 0);
            
            $calificaciones = $db->fetchAll(
                "SELECT c.alumno_id, c.parcial, c.calificacion FROM calificaciones c
                 JOIN alumnos al ON c.alumno_id = al.id
                 WHERE al.grupo_id = ? AND c.materia_id = ? AND c.periodo = '2026-1'",
                [$grupoId, $materiaId]
            );
            echo json_encode(['success' => true, 'data' => $calificaciones]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}

function handlePost(Database $db): void {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }
    
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'guardar_asistencias':
            Auth::requirePermission('captura.asistencias');
            guardarAsistencias($db, $input);
            break;
        case 'guardar_calificaciones':
            Auth::requirePermission('captura.calificaciones');
            guardarCalificaciones($db, $input);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}

function guardarAsistencias(Database $db, array $input): void {
    $materiaId = (int)($input['materia_id'] ?? 0);
    $fecha = $input['fecha'] ?? '';
    $registros = $input['registros'] ?? [];
    
    if (!$materiaId || !$fecha || empty($registros)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }
    
    $saved = 0;
    foreach ($registros as $reg) {
        $alumnoId = (int)($reg['alumno_id'] ?? 0);
        $estado = $reg['estado'] ?? '';
        
        if (!$alumnoId || !in_array($estado, ['presente', 'ausente', 'justificado'])) continue;
        
        // Upsert: try update, then insert
        $existing = $db->fetchOne(
            "SELECT id FROM asistencias WHERE alumno_id = ? AND materia_id = ? AND fecha = ?",
            [$alumnoId, $materiaId, $fecha]
        );
        
        if ($existing) {
            $db->update('asistencias', ['estado' => $estado, 'registrado_por' => $_SESSION['user_id']], 'id = ?', [$existing['id']]);
        } else {
            $db->insert('asistencias', [
                'alumno_id' => $alumnoId,
                'materia_id' => $materiaId,
                'fecha' => $fecha,
                'estado' => $estado,
                'registrado_por' => $_SESSION['user_id']
            ]);
        }
        $saved++;
    }
    
    echo json_encode(['success' => true, 'message' => "Se guardaron {$saved} registros de asistencia"]);
}

function guardarCalificaciones(Database $db, array $input): void {
    $materiaId = (int)($input['materia_id'] ?? 0);
    $parcial = (int)($input['parcial'] ?? 1);
    $registros = $input['registros'] ?? [];
    
    if (!$materiaId || !$parcial || empty($registros)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }
    
    $saved = 0;
    foreach ($registros as $reg) {
        $alumnoId = (int)($reg['alumno_id'] ?? 0);
        $calificacion = $reg['calificacion'];
        
        if (!$alumnoId) continue;
        if ($calificacion === '' || $calificacion === null) continue;
        
        $calificacion = (float)$calificacion;
        if ($calificacion < 0 || $calificacion > 100) continue;
        
        // Upsert
        $existing = $db->fetchOne(
            "SELECT id FROM calificaciones WHERE alumno_id = ? AND materia_id = ? AND parcial = ? AND periodo = '2026-1'",
            [$alumnoId, $materiaId, $parcial]
        );
        
        if ($existing) {
            $db->update('calificaciones', [
                'calificacion' => $calificacion,
                'registrado_por' => $_SESSION['user_id']
            ], 'id = ?', [$existing['id']]);
        } else {
            $db->insert('calificaciones', [
                'alumno_id' => $alumnoId,
                'materia_id' => $materiaId,
                'parcial' => $parcial,
                'calificacion' => $calificacion,
                'periodo' => '2026-1',
                'registrado_por' => $_SESSION['user_id']
            ]);
        }
        $saved++;
    }
    
    echo json_encode(['success' => true, 'message' => "Se guardaron {$saved} calificaciones"]);
}
