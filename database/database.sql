-- =====================================================
-- Sistema PagAlumnos - Base de Datos
-- Sistema de Retención de Alumnos
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "-06:00";

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS `pag_alumnos` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pag_alumnos`;

-- =====================================================
-- Tabla: roles
-- =====================================================
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(50) NOT NULL UNIQUE,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: permisos
-- =====================================================
CREATE TABLE IF NOT EXISTS `permisos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL UNIQUE,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `modulo` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: rol_permisos (pivote)
-- =====================================================
CREATE TABLE IF NOT EXISTS `rol_permisos` (
    `rol_id` INT NOT NULL,
    `permiso_id` INT NOT NULL,
    PRIMARY KEY (`rol_id`, `permiso_id`),
    FOREIGN KEY (`rol_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`permiso_id`) REFERENCES `permisos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: usuarios
-- =====================================================
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `apellido` VARCHAR(100) NOT NULL,
    `email` VARCHAR(191) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `rol_id` INT NOT NULL,
    `activo` TINYINT(1) DEFAULT 1,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `ultimo_acceso` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`rol_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: sesiones_log
-- =====================================================
CREATE TABLE IF NOT EXISTS `sesiones_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NOT NULL,
    `ip` VARCHAR(45) NOT NULL,
    `user_agent` VARCHAR(500) DEFAULT NULL,
    `fecha_login` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `fecha_logout` TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Datos iniciales: Roles
-- =====================================================
INSERT INTO `roles` (`nombre`, `descripcion`) VALUES
('Administrador', 'Acceso total al sistema, gestión de usuarios y configuración'),
('Coordinador', 'Gestión de alumnos, visualización de reportes y seguimiento'),
('Docente', 'Visualización de información de alumnos asignados');

-- =====================================================
-- Datos iniciales: Permisos
-- =====================================================
INSERT INTO `permisos` (`nombre`, `descripcion`, `modulo`) VALUES
-- Módulo: Usuarios
('usuarios.ver', 'Ver listado de usuarios', 'Usuarios'),
('usuarios.crear', 'Crear nuevos usuarios', 'Usuarios'),
('usuarios.editar', 'Editar usuarios existentes', 'Usuarios'),
('usuarios.eliminar', 'Eliminar o desactivar usuarios', 'Usuarios'),
-- Módulo: Roles
('roles.ver', 'Ver listado de roles', 'Roles'),
('roles.crear', 'Crear nuevos roles', 'Roles'),
('roles.editar', 'Editar roles y permisos', 'Roles'),
('roles.eliminar', 'Eliminar roles', 'Roles'),
-- Módulo: Alumnos
('alumnos.ver', 'Ver listado de alumnos', 'Alumnos'),
('alumnos.crear', 'Registrar nuevos alumnos', 'Alumnos'),
('alumnos.editar', 'Editar información de alumnos', 'Alumnos'),
('alumnos.eliminar', 'Dar de baja alumnos', 'Alumnos'),
-- Módulo: Reportes
('reportes.ver', 'Ver reportes y estadísticas', 'Reportes'),
('reportes.exportar', 'Exportar reportes', 'Reportes'),
-- Módulo: Dashboard
('dashboard.ver', 'Ver dashboard principal', 'Dashboard'),
-- Módulo: Configuración
('configuracion.ver', 'Ver configuración del sistema', 'Configuración'),
('configuracion.editar', 'Editar configuración del sistema', 'Configuración');

-- =====================================================
-- Asignación de permisos a roles
-- =====================================================

-- Administrador: TODOS los permisos
INSERT INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos`;

-- Coordinador: Dashboard, Alumnos, Reportes, ver usuarios
INSERT INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos`
WHERE `nombre` IN (
    'dashboard.ver',
    'alumnos.ver', 'alumnos.crear', 'alumnos.editar',
    'reportes.ver', 'reportes.exportar',
    'usuarios.ver'
);

-- Docente: Dashboard, ver alumnos
INSERT INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos`
WHERE `nombre` IN (
    'dashboard.ver',
    'alumnos.ver'
);

-- =====================================================
-- Usuario administrador por defecto
-- Password: Admin123!
-- Hash generado con password_hash('Admin123!', PASSWORD_BCRYPT)
-- =====================================================
INSERT INTO `usuarios` (`nombre`, `apellido`, `email`, `password_hash`, `rol_id`, `activo`) VALUES
('Admin', 'Sistema', 'admin@sistema.com', '$2y$10$XX.ipqlHfol1galZ3rMFvuw91uN8Brffma7bdPBZceK/YyU4HyZ/a', 1, 1),
('Carlos', 'Martínez', 'coordinador@sistema.com', '$2y$10$XX.ipqlHfol1galZ3rMFvuw91uN8Brffma7bdPBZceK/YyU4HyZ/a', 2, 1),
('María', 'López', 'docente@sistema.com', '$2y$10$XX.ipqlHfol1galZ3rMFvuw91uN8Brffma7bdPBZceK/YyU4HyZ/a', 3, 1);

COMMIT;
