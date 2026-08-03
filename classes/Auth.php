<?php
/**
 * Clase de autenticación y autorización
 * Maneja login, logout, JWT, intentos fallidos, bloqueo y permisos
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/JWT.php';

class Auth {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Intentar iniciar sesión
     * Valida credenciales, gestiona intentos fallidos, genera JWT
     */
    public function login(string $email, string $password): array {
        // Buscar usuario por email
        $user = $this->db->fetchOne(
            "SELECT u.*, r.nombre as rol_nombre 
             FROM usuarios u 
             JOIN roles r ON u.rol_id = r.id 
             WHERE u.email = ? LIMIT 1",
            [$email]
        );

        if (!$user) {
            $this->logAuthEvent(null, $email, 'login_fallido', 'Usuario no encontrado');
            return ['success' => false, 'message' => 'Credenciales incorrectas'];
        }

        // Verificar si la cuenta está bloqueada
        if ($user['bloqueado_hasta'] && strtotime($user['bloqueado_hasta']) > time()) {
            $minutosRestantes = ceil((strtotime($user['bloqueado_hasta']) - time()) / 60);
            $this->logAuthEvent($user['id'], $email, 'login_fallido', "Cuenta bloqueada, faltan {$minutosRestantes} min");
            return [
                'success' => false, 
                'message' => "Tu cuenta está bloqueada temporalmente. Intenta de nuevo en {$minutosRestantes} minuto(s)."
            ];
        }

        if (!$user['activo']) {
            $this->logAuthEvent($user['id'], $email, 'login_fallido', 'Cuenta desactivada');
            return ['success' => false, 'message' => 'Tu cuenta está desactivada. Contacta al administrador.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            // Incrementar intentos fallidos
            $intentos = $user['intentos_fallidos'] + 1;
            $updateData = ['intentos_fallidos' => $intentos];
            
            // Bloquear si alcanza el máximo
            if ($intentos >= MAX_LOGIN_ATTEMPTS) {
                $bloqueadoHasta = date('Y-m-d H:i:s', time() + LOCKOUT_TIME);
                $updateData['bloqueado_hasta'] = $bloqueadoHasta;
                $this->db->update('usuarios', $updateData, 'id = ?', [$user['id']]);
                
                $this->logAuthEvent($user['id'], $email, 'cuenta_bloqueada', 
                    "Bloqueada por {$intentos} intentos fallidos. Desbloqueo: {$bloqueadoHasta}");
                
                return [
                    'success' => false, 
                    'message' => 'Demasiados intentos fallidos. Tu cuenta ha sido bloqueada temporalmente por ' . (LOCKOUT_TIME / 60) . ' minutos.'
                ];
            }
            
            $this->db->update('usuarios', $updateData, 'id = ?', [$user['id']]);
            $restantes = MAX_LOGIN_ATTEMPTS - $intentos;
            
            $this->logAuthEvent($user['id'], $email, 'login_fallido', 
                "Contraseña incorrecta. Intento {$intentos}/" . MAX_LOGIN_ATTEMPTS);
            
            return [
                'success' => false, 
                'message' => "Credenciales incorrectas. Te quedan {$restantes} intento(s) antes del bloqueo."
            ];
        }

        // ── Login exitoso ──
        
        // Resetear intentos fallidos y desbloquear
        $this->db->update('usuarios', [
            'intentos_fallidos' => 0,
            'bloqueado_hasta' => null,
            'ultimo_acceso' => date('Y-m-d H:i:s')
        ], 'id = ?', [$user['id']]);

        // Cargar permisos del usuario
        $permisos = $this->db->fetchAll(
            "SELECT p.nombre FROM permisos p
             JOIN rol_permisos rp ON p.id = rp.permiso_id
             WHERE rp.rol_id = ?",
            [$user['rol_id']]
        );
        $permisosArray = array_column($permisos, 'nombre');

        // Generar JWT con id de usuario y rol
        $jti = bin2hex(random_bytes(16));
        $token = JWT::encode([
            'sub' => $user['id'],
            'email' => $user['email'],
            'nombre' => $user['nombre'] . ' ' . $user['apellido'],
            'rol_id' => $user['rol_id'],
            'rol' => $user['rol_nombre'],
            'permisos' => $permisosArray,
            'jti' => $jti
        ], JWT_SECRET, JWT_EXPIRATION);

        // Guardar JWT en cookie httpOnly
        setcookie(JWT_COOKIE_NAME, $token, [
            'expires' => time() + JWT_EXPIRATION,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        // También guardar en sesión para compatibilidad con páginas renderizadas
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nombre'] . ' ' . $user['apellido'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_rol_id'] = $user['rol_id'];
        $_SESSION['user_rol_nombre'] = $user['rol_nombre'];
        $_SESSION['user_avatar'] = $user['avatar'];
        $_SESSION['user_permisos'] = $permisosArray;
        $_SESSION['jwt_jti'] = $jti;

        // Registrar log de sesión
        $this->db->insert('sesiones_log', [
            'usuario_id' => $user['id'],
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
        $_SESSION['sesion_log_id'] = $this->db->getConnection()->lastInsertId();

        // Log evento exitoso
        $this->logAuthEvent($user['id'], $email, 'login_exitoso', "JWT generado, JTI: {$jti}");

        return [
            'success' => true, 
            'message' => 'Bienvenido, ' . $user['nombre'],
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'nombre' => $user['nombre'] . ' ' . $user['apellido'],
                'email' => $user['email'],
                'rol_id' => $user['rol_id'],
                'rol' => $user['rol_nombre'],
                'permisos' => $permisosArray
            ]
        ];
    }

    /**
     * Cerrar sesión - invalida JWT y destruye sesión
     */
    public function logout(): void {
        // Invalidar JWT actual (agregar a blacklist)
        $token = $_COOKIE[JWT_COOKIE_NAME] ?? null;
        if ($token) {
            $payload = JWT::decode($token, JWT_SECRET);
            if ($payload && isset($payload['jti'])) {
                $this->db->insert('jwt_blacklist', [
                    'token_jti' => $payload['jti'],
                    'usuario_id' => $payload['sub'],
                    'expira_en' => date('Y-m-d H:i:s', $payload['exp'])
                ]);
            }
        }

        // Log evento
        $userId = $_SESSION['user_id'] ?? ($payload['sub'] ?? null);
        $email = $_SESSION['user_email'] ?? ($payload['email'] ?? null);
        if ($userId) {
            $this->logAuthEvent($userId, $email, 'logout', 'Sesión cerrada por el usuario');
        }

        // Registrar logout en sesiones_log
        if (isset($_SESSION['sesion_log_id'])) {
            $this->db->update('sesiones_log',
                ['fecha_logout' => date('Y-m-d H:i:s')],
                'id = ?',
                [$_SESSION['sesion_log_id']]
            );
        }

        // Eliminar cookie JWT
        setcookie(JWT_COOKIE_NAME, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        // Destruir sesión
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Verificar si hay sesión activa (sesión PHP o JWT válido)
     */
    public static function isLoggedIn(): bool {
        if (isset($_SESSION['user_id'])) {
            return true;
        }
        return self::restoreFromJWT();
    }

    /**
     * Intentar restaurar la sesión desde un JWT válido
     */
    private static function restoreFromJWT(): bool {
        $token = $_COOKIE[JWT_COOKIE_NAME] ?? null;
        if (!$token) return false;

        $payload = JWT::decode($token, JWT_SECRET);
        if (!$payload) return false;

        // Verificar que no esté en blacklist
        $db = Database::getInstance();
        $blacklisted = $db->fetchOne(
            "SELECT id FROM jwt_blacklist WHERE token_jti = ?",
            [$payload['jti']]
        );
        if ($blacklisted) return false;

        // Restaurar sesión desde JWT
        $_SESSION['user_id'] = $payload['sub'];
        $_SESSION['user_name'] = $payload['nombre'];
        $_SESSION['user_email'] = $payload['email'];
        $_SESSION['user_rol_id'] = $payload['rol_id'];
        $_SESSION['user_rol_nombre'] = $payload['rol'];
        $_SESSION['user_avatar'] = null;
        $_SESSION['user_permisos'] = $payload['permisos'] ?? [];
        $_SESSION['jwt_jti'] = $payload['jti'];

        return true;
    }

    /**
     * Validar un token JWT (para APIs)
     */
    public static function validateToken(?string $token = null): ?array {
        if (!$token) {
            $token = $_COOKIE[JWT_COOKIE_NAME] ?? null;
        }
        if (!$token) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
                $token = $matches[1];
            }
        }
        if (!$token) return null;

        $payload = JWT::decode($token, JWT_SECRET);
        if (!$payload) return null;

        // Verificar blacklist
        $db = Database::getInstance();
        $blacklisted = $db->fetchOne(
            "SELECT id FROM jwt_blacklist WHERE token_jti = ?",
            [$payload['jti']]
        );
        if ($blacklisted) return null;

        return $payload;
    }

    /**
     * Verificar si el usuario tiene un permiso específico
     */
    public static function hasPermission(string $permiso): bool {
        if (!self::isLoggedIn()) return false;
        if ($_SESSION['user_rol_nombre'] === 'Administrador') return true;
        return in_array($permiso, $_SESSION['user_permisos'] ?? []);
    }

    /**
     * Verificar si el usuario tiene un rol específico
     */
    public static function hasRole(string $rol): bool {
        if (!self::isLoggedIn()) return false;
        return $_SESSION['user_rol_nombre'] === $rol;
    }

    /**
     * Requerir autenticación
     */
    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            set_flash('error', 'Debes iniciar sesión para acceder');
            redirect('/login.php');
        }
    }

    /**
     * Requerir un permiso específico
     */
    public static function requirePermission(string $permiso): void {
        self::requireLogin();
        if (!self::hasPermission($permiso)) {
            set_flash('error', 'No tienes permisos para acceder a esta sección');
            redirect('/index.php');
        }
    }

    /**
     * Requerir token JWT válido (para endpoints API)
     */
    public static function requireToken(): array {
        $payload = self::validateToken();
        if (!$payload) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Token inválido o expirado']);
            exit;
        }
        return $payload;
    }

    /**
     * Obtener datos del usuario actual
     */
    public static function user(): ?array {
        if (!self::isLoggedIn()) return null;
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'rol_id' => $_SESSION['user_rol_id'],
            'rol' => $_SESSION['user_rol_nombre'],
            'avatar' => $_SESSION['user_avatar'],
            'permisos' => $_SESSION['user_permisos'] ?? []
        ];
    }

    /**
     * Obtener las iniciales del usuario para el avatar
     */
    public static function getInitials(): string {
        if (!self::isLoggedIn()) return '??';
        $parts = explode(' ', $_SESSION['user_name']);
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $initials;
    }

    /**
     * Registrar un evento de autenticación en auth_log
     */
    private function logAuthEvent(?int $userId, ?string $email, string $evento, ?string $detalles = null): void {
        try {
            $this->db->insert('auth_log', [
                'usuario_id' => $userId,
                'email' => $email,
                'evento' => $evento,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'detalles' => $detalles
            ]);
        } catch (\Exception $e) {
            error_log("Error al registrar auth_log: " . $e->getMessage());
        }
    }

    /**
     * Limpiar tokens expirados de la blacklist (mantenimiento)
     */
    public function cleanExpiredTokens(): int {
        $stmt = $this->db->query(
            "DELETE FROM jwt_blacklist WHERE expira_en < NOW()"
        );
        return $stmt->rowCount();
    }
}
