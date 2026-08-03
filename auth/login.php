<?php
/**
 * POST /auth/login
 * Endpoint de autenticación - Valida credenciales y retorna JWT
 */
require_once __DIR__ . '/../classes/Auth.php';

header('Content-Type: application/json');

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido. Use POST.']);
    exit;
}

// Obtener datos del request
$input = json_decode(file_get_contents('php://input'), true);

// Si no viene JSON, intentar con POST tradicional
if (!$input) {
    $input = $_POST;
}

// Validar CSRF
if (!isset($input['csrf_token']) || !validate_csrf($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token de seguridad inválido']);
    exit;
}

// Validar campos requeridos
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El correo y la contraseña son requeridos']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El formato del correo no es válido']);
    exit;
}

// Intentar login
$auth = new Auth();
$result = $auth->login($email, $password);

if ($result['success']) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => $result['message'],
        'token' => $result['token'],
        'user' => $result['user']
    ]);
} else {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => $result['message']
    ]);
}
