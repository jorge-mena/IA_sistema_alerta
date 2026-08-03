-- =====================================================
-- Migración 002 - Módulo de Alumnos
-- Sistema PagAlumnos
-- Tablas: carreras, grupos, alumnos
-- =====================================================

USE `pag_alumnos`;

-- =====================================================
-- Tabla: carreras (catálogo)
-- =====================================================
CREATE TABLE IF NOT EXISTS `carreras` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(150) NOT NULL,
    `clave` VARCHAR(20) NOT NULL UNIQUE,
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: grupos (catálogo)
-- =====================================================
CREATE TABLE IF NOT EXISTS `grupos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(20) NOT NULL,
    `carrera_id` INT NOT NULL,
    `semestre` INT NOT NULL,
    `turno` ENUM('matutino','vespertino','mixto') DEFAULT 'matutino',
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`carrera_id`) REFERENCES `carreras`(`id`) ON DELETE RESTRICT,
    UNIQUE KEY `uq_grupo_carrera_semestre` (`nombre`, `carrera_id`, `semestre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: alumnos
-- =====================================================
CREATE TABLE IF NOT EXISTS `alumnos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `matricula` VARCHAR(20) NOT NULL UNIQUE,
    `nombre` VARCHAR(100) NOT NULL,
    `apellido_paterno` VARCHAR(100) NOT NULL,
    `apellido_materno` VARCHAR(100) DEFAULT NULL,
    `email` VARCHAR(191) DEFAULT NULL UNIQUE,
    `telefono` VARCHAR(20) DEFAULT NULL,
    `carrera_id` INT NOT NULL,
    `grupo_id` INT NOT NULL,
    `semestre` INT NOT NULL DEFAULT 1,
    `tutor_id` INT DEFAULT NULL,
    `estado` ENUM('activo','baja_temporal','baja_definitiva','egresado') DEFAULT 'activo',
    `fecha_ingreso` DATE DEFAULT NULL,
    `observaciones` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`carrera_id`) REFERENCES `carreras`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`grupo_id`) REFERENCES `grupos`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`tutor_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
    INDEX `idx_alumno_estado` (`estado`),
    INDEX `idx_alumno_carrera` (`carrera_id`),
    INDEX `idx_alumno_tutor` (`tutor_id`),
    INDEX `idx_alumno_matricula` (`matricula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Datos iniciales: Carreras
-- =====================================================
INSERT INTO `carreras` (`nombre`, `clave`) VALUES
('Ingeniería en Sistemas Computacionales', 'ISC'),
('Ingeniería Industrial', 'II'),
('Ingeniería en Gestión Empresarial', 'IGE'),
('Licenciatura en Administración', 'LA'),
('Ingeniería Civil', 'IC'),
('Ingeniería Electromecánica', 'IEM');

-- =====================================================
-- Datos iniciales: Grupos
-- =====================================================
INSERT INTO `grupos` (`nombre`, `carrera_id`, `semestre`, `turno`) VALUES
-- ISC
('A', 1, 1, 'matutino'),
('B', 1, 1, 'vespertino'),
('A', 1, 2, 'matutino'),
('A', 1, 3, 'matutino'),
('A', 1, 4, 'matutino'),
('A', 1, 5, 'matutino'),
('A', 1, 6, 'matutino'),
('A', 1, 7, 'matutino'),
('A', 1, 8, 'matutino'),
('A', 1, 9, 'matutino'),
-- II
('A', 2, 1, 'matutino'),
('B', 2, 1, 'vespertino'),
('A', 2, 2, 'matutino'),
('A', 2, 3, 'matutino'),
-- IGE
('A', 3, 1, 'matutino'),
('A', 3, 2, 'matutino'),
-- LA
('A', 4, 1, 'matutino'),
('A', 4, 2, 'matutino');
