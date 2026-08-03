<?php
/**
 * API de Seguimientos - PagAlumnosP
 * CRUD de acciones de seguimiento por alumno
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
        case 'DELETE':
            handleDelete($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    error_log("API Seguimientos Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGet(Database $db): void {
    $alumnoId = $_GET['alumno_id'] ?? '';
    $limit = $_GET['limit'] ?? '';

    $sql = "SELECT s.*, 
            CONCAT(a.nombre, ' ', a.apellido_paterno) as alumno_nombre,
            CONCAT(u.nombre, ' ', u.apellido) as registrado_por_nombre
            FROM seguimientos s
            JOIN alumnos a ON s.alumno_id = a.id
            JOIN usuarios u ON s.registrado_por = u.id";
    
    $params = [];
    
    if ($alumnoId) {
        $sql .= " WHERE s.alumno_id = ?";
        $params[] = (int)$alumnoId;
    }
    
    $sql .= " ORDER BY s.fecha_accion DESC, s.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . (int)$limit;
    }

    $seguimientos = $db->fetchAll($sql, $params);
    
    echo json_encode(['success' => true, 'data' => $seguimientos]);
}

function handlePost(Database $db): void {
    Auth::requirePermission('expedientes.seguimiento');
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }
    
    $alumnoId = (int)($input['alumno_id'] ?? 0);
    $tipo = trim($input['tipo'] ?? '');
    $descripcion = trim($input['descripcion'] ?? '');
    $resultado = trim($input['resultado'] ?? '');
    $fechaAccion = trim($input['fecha_accion'] ?? date('Y-m-d'));
    
    if (!$alumnoId || empty($tipo) || empty($descripcion)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Alumno, tipo y descripción son requeridos']);
        return;
    }
    
    $validTypes = ['observacion', 'entrevista', 'canalizacion', 'llamada_tutor', 'compromiso', 'otro'];
    if (!in_array($tipo, $validTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tipo de seguimiento inválido']);
        return;
    }
    
    $id = $db->insert('seguimientos', [
        'alumno_id' => $alumnoId,
        'tipo' => $tipo,
        'descripcion' => $descripcion,
        'resultado' => $resultado ?: null,
        'fecha_accion' => $fechaAccion,
        'registrado_por' => $_SESSION['user_id']
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Seguimiento registrado exitosamente', 'id' => $id]);
}

function handleDelete(Database $db): void {
    Auth::requirePermission('expedientes.seguimiento');
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }
    
    $id = (int)($input['id'] ?? 0);
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    $db->delete('seguimientos', 'id = ?', [$id]);
    echo json_encode(['success' => true, 'message' => 'Seguimiento eliminado']);
}
