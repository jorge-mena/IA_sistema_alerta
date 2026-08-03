-- =====================================================
-- Migración 004 - Módulo de Alertas + Permisos nuevos
-- Sistema PagAlumnosP
-- Tabla: alertas
-- =====================================================

USE `pag_alumnos`;

-- =====================================================
-- Tabla: alertas
-- =====================================================
CREATE TABLE IF NOT EXISTS `alertas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `alumno_id` INT NOT NULL,
    `nivel_riesgo` ENUM('medio','alto','critico') NOT NULL,
    `motivo` TEXT NOT NULL,
    `estado` ENUM('pendiente','en_seguimiento','atendida','cerrada') NOT NULL DEFAULT 'pendiente',
    `tutor_id` INT DEFAULT NULL,
    `atendida_por` INT DEFAULT NULL,
    `notas_cierre` TEXT DEFAULT NULL,
    `fecha_cierre` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`alumno_id`) REFERENCES `alumnos`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tutor_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`atendida_por`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
    INDEX `idx_alerta_alumno` (`alumno_id`),
    INDEX `idx_alerta_estado` (`estado`),
    INDEX `idx_alerta_tutor` (`tutor_id`),
    INDEX `idx_alerta_nivel` (`nivel_riesgo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Permisos adicionales para nuevos módulos
-- =====================================================
INSERT IGNORE INTO `permisos` (`nombre`, `descripcion`, `modulo`) VALUES
('alertas.ver', 'Ver listado de alertas', 'Alertas'),
('alertas.gestionar', 'Cambiar estado y gestionar alertas', 'Alertas'),
('alertas.generar', 'Ejecutar generación de alertas', 'Alertas'),
('docentes.asignar', 'Asignar materias/grupos a docentes', 'Docentes'),
('docentes.tutores', 'Asignar tutores a alumnos', 'Docentes'),
('reportes.generar', 'Generar y exportar reportes', 'Reportes');

-- Administrador: todos los nuevos permisos
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `nombre` IN (
    'alertas.ver', 'alertas.gestionar', 'alertas.generar',
    'docentes.asignar', 'docentes.tutores',
    'reportes.generar'
);

-- Coordinador: alertas completas + ver reportes + asignar tutores
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `nombre` IN (
    'alertas.ver', 'alertas.gestionar',
    'docentes.tutores',
    'reportes.generar'
);

-- Docente: ver alertas propias
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `nombre` IN (
    'alertas.ver'
);
