<?php
/**
 * API de Usuarios - PagAlumnos
 * Operaciones CRUD para usuarios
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
        case 'DELETE':
            handleDelete($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    error_log("API Usuarios Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGet(Database $db): void {
    Auth::requirePermission('usuarios.ver');
    
    $id = $_GET['id'] ?? null;
    $search = $_GET['search'] ?? '';
    
    if ($id) {
        $user = $db->fetchOne(
            "SELECT u.id, u.nombre, u.apellido, u.email, u.rol_id, u.activo, u.ultimo_acceso, u.created_at, r.nombre as rol_nombre
             FROM usuarios u
             JOIN roles r ON u.rol_id = r.id
             WHERE u.id = ?",
            [(int)$id]
        );
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
            return;
        }
        
        echo json_encode(['success' => true, 'data' => $user]);
    } else {
        $sql = "SELECT u.id, u.nombre, u.apellido, u.email, u.rol_id, u.activo, u.ultimo_acceso, u.created_at, r.nombre as rol_nombre
                FROM usuarios u
                JOIN roles r ON u.rol_id = r.id";
        $params = [];
        
        if ($search) {
            $sql .= " WHERE u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?";
            $searchTerm = "%{$search}%";
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }
        
        $sql .= " ORDER BY u.created_at DESC";
        
        $users = $db->fetchAll($sql, $params);
        $roles = $db->fetchAll("SELECT id, nombre FROM roles ORDER BY nombre");
        
        echo json_encode(['success' => true, 'data' => $users, 'roles' => $roles]);
    }
}

function handlePost(Database $db): void {
    Auth::requirePermission('usuarios.crear');
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }
    
    $nombre = trim($input['nombre'] ?? '');
    $apellido = trim($input['apellido'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $rolId = (int)($input['rol_id'] ?? 0);
    
    // Validations
    $errors = [];
    if (empty($nombre)) $errors[] = 'El nombre es requerido';
    if (empty($apellido)) $errors[] = 'El apellido es requerido';
    if (empty($email)) $errors[] = 'El email es requerido';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'El email no es válido';
    if (empty($password)) $errors[] = 'La contraseña es requerida';
    if (strlen($password) < 6) $errors[] = 'La contraseña debe tener al menos 6 caracteres';
    if (!$rolId) $errors[] = 'El rol es requerido';
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => implode('. ', $errors)]);
        return;
    }
    
    // Check unique email
    $exists = $db->fetchOne("SELECT id FROM usuarios WHERE email = ?", [$email]);
    if ($exists) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ya existe un usuario con ese correo electrónico']);
        return;
    }
    
    // Check role exists
    $role = $db->fetchOne("SELECT id FROM roles WHERE id = ?", [$rolId]);
    if (!$role) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'El rol seleccionado no existe']);
        return;
    }
    
    $userId = $db->insert('usuarios', [
        'nombre' => $nombre,
        'apellido' => $apellido,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_BCRYPT),
        'rol_id' => $rolId,
        'activo' => 1
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Usuario creado exitosamente', 'id' => $userId]);
}

function handlePut(Database $db): void {
    Auth::requirePermission('usuarios.editar');
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
        return;
    }
    
    $id = (int)($input['id'] ?? 0);
    $nombre = trim($input['nombre'] ?? '');
    $apellido = trim($input['apellido'] ?? '');
    $email = trim($input['email'] ?? '');
    $rolId = (int)($input['rol_id'] ?? 0);
    $activo = isset($input['activo']) ? (int)$input['activo'] : null;
    $password = $input['password'] ?? '';
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    // Toggle active status only
    if ($activo !== null && empty($nombre)) {
        $db->update('usuarios', ['activo' => $activo], 'id = ?', [$id]);
        $statusText = $activo ? 'activado' : 'desactivado';
        echo json_encode(['success' => true, 'message' => "Usuario {$statusText} exitosamente"]);
        return;
    }
    
    // Full update validations
    $errors = [];
    if (empty($nombre)) $errors[] = 'El nombre es requerido';
    if (empty($apellido)) $errors[] = 'El apellido es requerido';
    if (empty($email)) $errors[] = 'El email es requerido';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'El email no es válido';
    if (!$rolId) $errors[] = 'El rol es requerido';
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => implode('. ', $errors)]);
        return;
    }
    
    // Check unique email (excluding current)
    $exists = $db->fetchOne("SELECT id FROM usuarios WHERE email = ? AND id != ?", [$email, $id]);
    if ($exists) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ya existe otro usuario con ese correo electrónico']);
        return;
    }
    
    $data = [
        'nombre' => $nombre,
        'apellido' => $apellido,
        'email' => $email,
        'rol_id' => $rolId
    ];
    
    // Update password only if provided
    if (!empty($password)) {
        if (strlen($password) < 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
            return;
        }
        $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
    }
    
    $db->update('usuarios', $data, 'id = ?', [$id]);
    
    echo json_encode(['success' => true, 'message' => 'Usuario actualizado exitosamente']);
}

function handleDelete(Database $db): void {
    Auth::requirePermission('usuarios.eliminar');
    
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
    
    // Prevent self-deletion
    if ($id === (int)$_SESSION['user_id']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No puedes eliminar tu propia cuenta']);
        return;
    }
    
    $db->delete('sesiones_log', 'usuario_id = ?', [$id]);
    $db->delete('usuarios', 'id = ?', [$id]);
    
    echo json_encode(['success' => true, 'message' => 'Usuario eliminado exitosamente']);
}
