-- =====================================================
-- Migración 001 - JWT, Intentos Fallidos y Auth Log
-- Sistema PagAlumnos
-- =====================================================

USE `pag_alumnos`;

-- Agregar columnas de bloqueo por intentos fallidos a usuarios
ALTER TABLE `usuarios`
    ADD COLUMN `intentos_fallidos` INT DEFAULT 0 AFTER `ultimo_acceso`,
    ADD COLUMN `bloqueado_hasta` TIMESTAMP NULL DEFAULT NULL AFTER `intentos_fallidos`;

-- Tabla: tokens JWT invalidados (blacklist)
CREATE TABLE IF NOT EXISTS `jwt_blacklist` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `token_jti` VARCHAR(64) NOT NULL UNIQUE,
    `usuario_id` INT NOT NULL,
    `expira_en` TIMESTAMP NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
    INDEX `idx_token_jti` (`token_jti`),
    INDEX `idx_expira` (`expira_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: log de eventos de autenticación (login, logout, intentos fallidos)
CREATE TABLE IF NOT EXISTS `auth_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT DEFAULT NULL,
    `email` VARCHAR(191) DEFAULT NULL,
    `evento` ENUM('login_exitoso', 'login_fallido', 'logout', 'cuenta_bloqueada', 'cuenta_desbloqueada') NOT NULL,
    `ip` VARCHAR(45) NOT NULL,
    `user_agent` VARCHAR(500) DEFAULT NULL,
    `detalles` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
    INDEX `idx_evento` (`evento`),
    INDEX `idx_usuario` (`usuario_id`),
    INDEX `idx_fecha` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
