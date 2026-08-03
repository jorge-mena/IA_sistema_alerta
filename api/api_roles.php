<?php
/**
 * API de Roles - PagAlumnos
 * Operaciones CRUD para roles y permisos
 */
require_once __DIR__ . '/../classes/Auth.php';

header('Content-Type: application/json');

// Verificar autenticación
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
        case 'DELETE':
            handleDelete($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    error_log("API Roles Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGet(Database $db): void {
    Auth::requirePermission('roles.ver');
    
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // Get single role with permissions
        $role = $db->fetchOne("SELECT * FROM roles WHERE id = ?", [(int)$id]);
        if (!$role) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Rol no encontrado']);
            return;
        }
        
        // Get assigned permissions
        $permisos = $db->fetchAll(
            "SELECT p.id, p.nombre, p.descripcion, p.modulo 
             FROM permisos p 
             JOIN rol_permisos rp ON p.id = rp.permiso_id 
             WHERE rp.rol_id = ?",
            [(int)$id]
        );
        $role['permisos'] = $permisos;
        $role['permiso_ids'] = array_column($permisos, 'id');
        
        echo json_encode(['success' => true, 'data' => $role]);
    } else {
        // Get all roles
        $roles = $db->fetchAll(
            "SELECT r.*, COUNT(u.id) as total_usuarios 
             FROM roles r 
             LEFT JOIN usuarios u ON r.id = u.rol_id 
             GROUP BY r.id 
             ORDER BY r.id"
        );
        
        // Get all permissions grouped by module
        $permisos = $db->fetchAll("SELECT * FROM permisos ORDER BY modulo, nombre");
        $permisosByModule = [];
        foreach ($permisos as $p) {
            $permisosByModule[$p['modulo']][] = $p;
        }
        
        echo json_encode([
            'success' => true, 
            'data' => $roles,
            'permisos' => $permisosByModule
        ]);
    }
}

function handlePost(Database $db): void {
    Auth::requirePermission('roles.crear');
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate CSRF
    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }
    
    $nombre = trim($input['nombre'] ?? '');
    $descripcion = trim($input['descripcion'] ?? '');
    $permisos = $input['permisos'] ?? [];
    
    if (empty($nombre)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'El nombre del rol es requerido']);
        return;
    }
    
    // Check unique name
    $exists = $db->fetchOne("SELECT id FROM roles WHERE nombre = ?", [$nombre]);
    if ($exists) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ya existe un rol con ese nombre']);
        return;
    }
    
    // Insert role
    $roleId = $db->insert('roles', [
        'nombre' => $nombre,
        'descripcion' => $descripcion
    ]);
    
    // Assign permissions
    foreach ($permisos as $permisoId) {
        $db->insert('rol_permisos', [
            'rol_id' => $roleId,
            'permiso_id' => (int)$permisoId
        ]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Rol creado exitosamente', 'id' => $roleId]);
}

function handlePut(Database $db): void {
    Auth::requirePermission('roles.editar');
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }
    
    $id = (int)($input['id'] ?? 0);
    $nombre = trim($input['nombre'] ?? '');
    $descripcion = trim($input['descripcion'] ?? '');
    $permisos = $input['permisos'] ?? [];
    
    if (!$id || empty($nombre)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }
    
    // Check unique name (excluding current)
    $exists = $db->fetchOne("SELECT id FROM roles WHERE nombre = ? AND id != ?", [$nombre, $id]);
    if ($exists) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ya existe otro rol con ese nombre']);
        return;
    }
    
    // Update role
    $db->update('roles', [
        'nombre' => $nombre,
        'descripcion' => $descripcion
    ], 'id = ?', [$id]);
    
    // Update permissions: delete old, insert new
    $db->delete('rol_permisos', 'rol_id = ?', [$id]);
    foreach ($permisos as $permisoId) {
        $db->insert('rol_permisos', [
            'rol_id' => $id,
            'permiso_id' => (int)$permisoId
        ]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Rol actualizado exitosamente']);
}

function handleDelete(Database $db): void {
    Auth::requirePermission('roles.eliminar');
    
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
    
    // Check if role has users
    $usersWithRole = $db->fetchOne("SELECT COUNT(*) as total FROM usuarios WHERE rol_id = ?", [$id]);
    if ($usersWithRole['total'] > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No se puede eliminar un rol que tiene usuarios asignados. Reasigne los usuarios primero.']);
        return;
    }
    
    $db->delete('rol_permisos', 'rol_id = ?', [$id]);
    $db->delete('roles', 'id = ?', [$id]);
    
    echo json_encode(['success' => true, 'message' => 'Rol eliminado exitosamente']);
}
