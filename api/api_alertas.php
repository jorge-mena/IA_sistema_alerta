<?php
/**
 * API de Alertas - PagAlumnosP
 * Generación automática, gestión y consulta de alertas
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
        case 'PUT':
            handlePut($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    error_log("API Alertas Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGet(Database $db): void {
    Auth::requirePermission('alertas.ver');

    $action = $_GET['action'] ?? 'listar';

    switch ($action) {
        case 'listar':
            listarAlertas($db);
            break;
        case 'count_pendientes':
            countPendientes($db);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}

function listarAlertas(Database $db): void {
    $estado = $_GET['estado'] ?? '';
    $nivel = $_GET['nivel'] ?? '';
    $userId = $_SESSION['user_id'];
    $isAdmin = $_SESSION['user_rol_nombre'] === 'Administrador';
    $isCoord = $_SESSION['user_rol_nombre'] === 'Coordinador';

    $sql = "
        SELECT al.*, 
            CONCAT(a.nombre, ' ', a.apellido_paterno, ' ', COALESCE(a.apellido_materno, '')) as alumno_nombre,
            a.matricula as alumno_matricula,
            c.clave as carrera_clave, g.nombre as grupo_nombre, a.semestre,
            CONCAT(t.nombre, ' ', t.apellido) as tutor_nombre,
            CONCAT(u.nombre, ' ', u.apellido) as atendida_por_nombre
        FROM alertas al
        JOIN alumnos a ON al.alumno_id = a.id
        JOIN carreras c ON a.carrera_id = c.id
        JOIN grupos g ON a.grupo_id = g.id
        LEFT JOIN usuarios t ON al.tutor_id = t.id
        LEFT JOIN usuarios u ON al.atendida_por = u.id
        WHERE 1=1
    ";

    $params = [];

    // Docentes solo ven alertas de sus tutorados
    if (!$isAdmin && !$isCoord) {
        $sql .= " AND al.tutor_id = ?";
        $params[] = $userId;
    }

    if ($estado) {
        $sql .= " AND al.estado = ?";
        $params[] = $estado;
    }

    if ($nivel) {
        $sql .= " AND al.nivel_riesgo = ?";
        $params[] = $nivel;
    }

    $sql .= " ORDER BY FIELD(al.estado, 'pendiente', 'en_seguimiento', 'atendida', 'cerrada'), al.created_at DESC";

    $alertas = $db->fetchAll($sql, $params);

    echo json_encode(['success' => true, 'data' => $alertas]);
}

function countPendientes(Database $db): void {
    $userId = $_SESSION['user_id'];
    $isAdmin = $_SESSION['user_rol_nombre'] === 'Administrador';
    $isCoord = $_SESSION['user_rol_nombre'] === 'Coordinador';

    $sql = "SELECT COUNT(*) as total FROM alertas WHERE estado IN ('pendiente', 'en_seguimiento')";
    $params = [];

    if (!$isAdmin && !$isCoord) {
        $sql .= " AND tutor_id = ?";
        $params[] = $userId;
    }

    $result = $db->fetchOne($sql, $params);
    echo json_encode(['success' => true, 'count' => (int)($result['total'] ?? 0)]);
}

function handlePost(Database $db): void {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }

    $action = $input['action'] ?? '';

    if ($action === 'generar') {
        Auth::requirePermission('alertas.generar');
        generarAlertas($db);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}

function generarAlertas(Database $db): void {
    // Obtener todos los alumnos activos con sus indicadores
    $alumnos = $db->fetchAll("
        SELECT 
            a.id, a.tutor_id,
            COALESCE(cal.promedio, NULL) as promedio,
            COALESCE(asist.porcentaje, NULL) as asistencia
        FROM alumnos a
        LEFT JOIN (
            SELECT alumno_id, ROUND(AVG(calificacion), 2) as promedio
            FROM calificaciones WHERE periodo = '2026-1'
            GROUP BY alumno_id
        ) cal ON a.id = cal.alumno_id
        LEFT JOIN (
            SELECT alumno_id,
                ROUND(SUM(CASE WHEN estado IN ('presente','justificado') THEN 1 ELSE 0 END) / COUNT(*) * 100) as porcentaje
            FROM asistencias GROUP BY alumno_id
        ) asist ON a.id = asist.alumno_id
        WHERE a.estado = 'activo'
    ");

    $nuevas = 0;

    foreach ($alumnos as $alumno) {
        $promedio = $alumno['promedio'];
        $asistencia = $alumno['asistencia'];

        // Calcular nivel de riesgo
        if ($promedio === null && $asistencia === null) continue;

        $nivel = null;
        $motivos = [];

        if (($promedio !== null && $promedio < 60) || ($asistencia !== null && $asistencia < 60)) {
            $nivel = 'critico';
        } elseif (($promedio !== null && $promedio < 70) || ($asistencia !== null && $asistencia < 75)) {
            $nivel = 'alto';
        } elseif (($promedio !== null && $promedio < 85) || ($asistencia !== null && $asistencia < 90)) {
            $nivel = 'medio';
        }

        // Solo generar alertas para medio, alto y crítico
        if (!$nivel) continue;

        // Construir motivo detallado
        if ($promedio !== null) {
            if ($promedio < 60) $motivos[] = "Promedio crítico: {$promedio}";
            elseif ($promedio < 70) $motivos[] = "Promedio bajo: {$promedio}";
            elseif ($promedio < 85) $motivos[] = "Promedio regular: {$promedio}";
        }
        if ($asistencia !== null) {
            if ($asistencia < 60) $motivos[] = "Asistencia crítica: {$asistencia}%";
            elseif ($asistencia < 75) $motivos[] = "Asistencia baja: {$asistencia}%";
            elseif ($asistencia < 90) $motivos[] = "Asistencia regular: {$asistencia}%";
        }

        $motivo = implode('. ', $motivos);

        // Verificar que no exista alerta activa (pendiente o en_seguimiento) para este alumno
        $existing = $db->fetchOne(
            "SELECT id FROM alertas WHERE alumno_id = ? AND estado IN ('pendiente', 'en_seguimiento')",
            [$alumno['id']]
        );

        if ($existing) continue;

        // Crear alerta nueva
        $db->insert('alertas', [
            'alumno_id' => $alumno['id'],
            'nivel_riesgo' => $nivel,
            'motivo' => $motivo,
            'estado' => 'pendiente',
            'tutor_id' => $alumno['tutor_id']
        ]);

        $nuevas++;
    }

    echo json_encode([
        'success' => true,
        'message' => $nuevas > 0
            ? "Se generaron {$nuevas} alerta(s) nueva(s)"
            : "No se generaron alertas nuevas. Todos los alumnos en riesgo ya tienen alertas activas.",
        'nuevas' => $nuevas
    ]);
}

function handlePut(Database $db): void {
    Auth::requirePermission('alertas.gestionar');

    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }

    $id = (int)($input['id'] ?? 0);
    $estado = trim($input['estado'] ?? '');
    $notas = trim($input['notas_cierre'] ?? '');

    if (!$id || !$estado) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID y estado son requeridos']);
        return;
    }

    $validStates = ['pendiente', 'en_seguimiento', 'atendida', 'cerrada'];
    if (!in_array($estado, $validStates)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Estado inválido']);
        return;
    }

    $updateData = [
        'estado' => $estado,
        'atendida_por' => $_SESSION['user_id']
    ];

    if ($notas) {
        $updateData['notas_cierre'] = $notas;
    }

    if (in_array($estado, ['atendida', 'cerrada'])) {
        $updateData['fecha_cierre'] = date('Y-m-d H:i:s');
    }

    $db->update('alertas', $updateData, 'id = ?', [$id]);

    $labels = ['pendiente' => 'Pendiente', 'en_seguimiento' => 'En seguimiento', 'atendida' => 'Atendida', 'cerrada' => 'Cerrada'];
    echo json_encode(['success' => true, 'message' => "Estado cambiado a: {$labels[$estado]}"]);
}
