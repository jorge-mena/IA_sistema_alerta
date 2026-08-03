<?php
/**
 * Configuración global del sistema PagAlumnosP
 * Sistema de Retención de Alumnos - Prototipos
 */

// Zona horaria
date_default_timezone_set('America/Mexico_City');

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'pag_alumnos');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración del sistema
define('SITE_NAME', 'PagAlumnosP');
define('SITE_DESCRIPTION', 'Sistema de Retención de Alumnos - Prototipos');
define('BASE_URL', '/PagAlumnosP');

// Configuración de sesión
define('SESSION_LIFETIME', 3600); // 1 hora

// Configuración JWT
define('JWT_SECRET', 'PagAlumnos_S3cr3t_K3y_2026_!@#$%^&*');
define('JWT_EXPIRATION', 3600); // 1 hora
define('JWT_COOKIE_NAME', 'pag_auth_token');

// Configuración de intentos fallidos
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900);

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Genera un campo hidden con el token CSRF
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}

/**
 * Valida el token CSRF
 */
function validate_csrf(string $token): bool {
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Escapa texto para HTML
 */
function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirige a una URL
 */
function redirect(string $path): void {
    header('Location: ' . BASE_URL . $path);
    exit;
}

/**
 * Establece un mensaje flash en sesión
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Obtiene y elimina el mensaje flash
 */
function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
