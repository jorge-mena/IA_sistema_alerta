-- =====================================================
-- Migración 003 - Módulo de Prototipos
-- Sistema PagAlumnosP
-- Tablas: materias, docente_grupo_materia, calificaciones,
--         asistencias, seguimientos
-- =====================================================

USE `pag_alumnos`;

-- =====================================================
-- Tabla: materias (catálogo)
-- =====================================================
CREATE TABLE IF NOT EXISTS `materias` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(150) NOT NULL,
    `clave` VARCHAR(20) NOT NULL UNIQUE,
    `creditos` INT DEFAULT 5,
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: docente_grupo_materia (asignación)
-- =====================================================
CREATE TABLE IF NOT EXISTS `docente_grupo_materia` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `docente_id` INT NOT NULL,
    `grupo_id` INT NOT NULL,
    `materia_id` INT NOT NULL,
    `periodo` VARCHAR(20) DEFAULT '2026-1',
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`docente_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`grupo_id`) REFERENCES `grupos`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`materia_id`) REFERENCES `materias`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_dgm` (`docente_id`, `grupo_id`, `materia_id`, `periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: calificaciones
-- =====================================================
CREATE TABLE IF NOT EXISTS `calificaciones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `alumno_id` INT NOT NULL,
    `materia_id` INT NOT NULL,
    `parcial` INT NOT NULL DEFAULT 1,
    `calificacion` DECIMAL(5,2) DEFAULT NULL,
    `periodo` VARCHAR(20) DEFAULT '2026-1',
    `registrado_por` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`alumno_id`) REFERENCES `alumnos`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`materia_id`) REFERENCES `materias`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`registrado_por`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `uq_cal` (`alumno_id`, `materia_id`, `parcial`, `periodo`),
    INDEX `idx_cal_alumno` (`alumno_id`),
    INDEX `idx_cal_materia` (`materia_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: asistencias
-- =====================================================
CREATE TABLE IF NOT EXISTS `asistencias` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `alumno_id` INT NOT NULL,
    `materia_id` INT NOT NULL,
    `fecha` DATE NOT NULL,
    `estado` ENUM('presente','ausente','justificado') NOT NULL DEFAULT 'presente',
    `registrado_por` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`alumno_id`) REFERENCES `alumnos`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`materia_id`) REFERENCES `materias`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`registrado_por`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `uq_asist` (`alumno_id`, `materia_id`, `fecha`),
    INDEX `idx_asist_alumno` (`alumno_id`),
    INDEX `idx_asist_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: seguimientos (acciones de seguimiento)
-- =====================================================
CREATE TABLE IF NOT EXISTS `seguimientos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `alumno_id` INT NOT NULL,
    `tipo` ENUM('observacion','entrevista','canalizacion','llamada_tutor','compromiso','otro') NOT NULL DEFAULT 'observacion',
    `descripcion` TEXT NOT NULL,
    `resultado` TEXT DEFAULT NULL,
    `fecha_accion` DATE NOT NULL,
    `registrado_por` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`alumno_id`) REFERENCES `alumnos`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`registrado_por`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
    INDEX `idx_seg_alumno` (`alumno_id`),
    INDEX `idx_seg_tipo` (`tipo`),
    INDEX `idx_seg_fecha` (`fecha_accion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Datos iniciales: Materias
-- =====================================================
INSERT INTO `materias` (`nombre`, `clave`) VALUES
('Matemáticas I', 'MAT1'),
('Matemáticas II', 'MAT2'),
('Programación I', 'PRG1'),
('Programación II', 'PRG2'),
('Física I', 'FIS1'),
('Química', 'QUI1'),
('Fundamentos de Investigación', 'FDI1'),
('Taller de Ética', 'TDE1'),
('Cálculo Diferencial', 'CAD1'),
('Álgebra Lineal', 'ALL1');

-- =====================================================
-- Asignación docente → grupo → materia
-- (docente@sistema.com = id 3)
-- =====================================================
INSERT INTO `docente_grupo_materia` (`docente_id`, `grupo_id`, `materia_id`, `periodo`) VALUES
(3, 1, 1, '2026-1'),  -- Docente → ISC 1A Mat → Matemáticas I
(3, 1, 3, '2026-1'),  -- Docente → ISC 1A Mat → Programación I
(3, 2, 1, '2026-1'),  -- Docente → ISC 1B Vesp → Matemáticas I
(3, 1, 5, '2026-1');  -- Docente → ISC 1A Mat → Física I

-- =====================================================
-- Datos demo: Alumnos de prueba
-- =====================================================
INSERT INTO `alumnos` (`matricula`, `nombre`, `apellido_paterno`, `apellido_materno`, `email`, `telefono`, `carrera_id`, `grupo_id`, `semestre`, `estado`, `fecha_ingreso`) VALUES
('ISC20260001', 'Ana', 'García', 'López', 'ana.garcia@alumno.edu', '6141234567', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260002', 'Roberto', 'Martínez', 'Sánchez', 'roberto.mtz@alumno.edu', '6141234568', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260003', 'Lucía', 'Hernández', 'Díaz', 'lucia.hdz@alumno.edu', '6141234569', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260004', 'Carlos', 'Rodríguez', 'Flores', 'carlos.rdz@alumno.edu', '6141234570', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260005', 'María', 'López', 'Torres', 'maria.lpt@alumno.edu', '6141234571', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260006', 'Javier', 'Sánchez', 'Ruiz', 'javier.sr@alumno.edu', '6141234572', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260007', 'Sofía', 'Ramírez', 'Castro', 'sofia.rc@alumno.edu', '6141234573', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260008', 'Diego', 'Torres', 'Mendoza', 'diego.tm@alumno.edu', '6141234574', 1, 1, 1, 'activo', '2026-01-15'),
('ISC20260009', 'Valentina', 'Díaz', 'Ortega', 'valentina.do@alumno.edu', '6141234575', 1, 2, 1, 'activo', '2026-01-15'),
('ISC20260010', 'Andrés', 'Flores', 'Vega', 'andres.fv@alumno.edu', '6141234576', 1, 2, 1, 'activo', '2026-01-15');

-- =====================================================
-- Calificaciones demo (parciales 1 y 2)
-- Alumno 1: Ana - Excelente (riesgo bajo)
-- Alumno 2: Roberto - Regular (riesgo medio)
-- Alumno 3: Lucía - Bajo rendimiento (riesgo alto)
-- Alumno 4: Carlos - Muy bajo (riesgo crítico)
-- Alumno 5: María - Excelente
-- Alumno 6: Javier - Regular
-- Alumno 7: Sofía - Bajo rendimiento
-- Alumno 8: Diego - Crítico
-- =====================================================

-- Matemáticas I (materia_id=1)
INSERT INTO `calificaciones` (`alumno_id`, `materia_id`, `parcial`, `calificacion`, `periodo`, `registrado_por`) VALUES
-- Parcial 1
(1, 1, 1, 95.00, '2026-1', 3), -- Ana: excelente
(2, 1, 1, 72.00, '2026-1', 3), -- Roberto: regular
(3, 1, 1, 58.00, '2026-1', 3), -- Lucía: bajo
(4, 1, 1, 42.00, '2026-1', 3), -- Carlos: crítico
(5, 1, 1, 88.00, '2026-1', 3), -- María: bien
(6, 1, 1, 75.00, '2026-1', 3), -- Javier: regular
(7, 1, 1, 62.00, '2026-1', 3), -- Sofía: bajo
(8, 1, 1, 35.00, '2026-1', 3), -- Diego: crítico
-- Parcial 2
(1, 1, 2, 92.00, '2026-1', 3),
(2, 1, 2, 68.00, '2026-1', 3),
(3, 1, 2, 55.00, '2026-1', 3),
(4, 1, 2, 38.00, '2026-1', 3),
(5, 1, 2, 90.00, '2026-1', 3),
(6, 1, 2, 70.00, '2026-1', 3),
(7, 1, 2, 60.00, '2026-1', 3),
(8, 1, 2, 30.00, '2026-1', 3);

-- Programación I (materia_id=3)
INSERT INTO `calificaciones` (`alumno_id`, `materia_id`, `parcial`, `calificacion`, `periodo`, `registrado_por`) VALUES
(1, 3, 1, 98.00, '2026-1', 3),
(2, 3, 1, 78.00, '2026-1', 3),
(3, 3, 1, 65.00, '2026-1', 3),
(4, 3, 1, 50.00, '2026-1', 3),
(5, 3, 1, 85.00, '2026-1', 3),
(6, 3, 1, 72.00, '2026-1', 3),
(7, 3, 1, 55.00, '2026-1', 3),
(8, 3, 1, 40.00, '2026-1', 3),
(1, 3, 2, 96.00, '2026-1', 3),
(2, 3, 2, 74.00, '2026-1', 3),
(3, 3, 2, 60.00, '2026-1', 3),
(4, 3, 2, 45.00, '2026-1', 3),
(5, 3, 2, 82.00, '2026-1', 3),
(6, 3, 2, 68.00, '2026-1', 3),
(7, 3, 2, 58.00, '2026-1', 3),
(8, 3, 2, 38.00, '2026-1', 3);

-- =====================================================
-- Asistencias demo (últimas 2 semanas de junio 2026)
-- =====================================================
INSERT INTO `asistencias` (`alumno_id`, `materia_id`, `fecha`, `estado`, `registrado_por`) VALUES
-- Ana (excelente asistencia)
(1, 1, '2026-06-09', 'presente', 3), (1, 1, '2026-06-10', 'presente', 3),
(1, 1, '2026-06-11', 'presente', 3), (1, 1, '2026-06-12', 'presente', 3),
(1, 1, '2026-06-13', 'presente', 3), (1, 1, '2026-06-16', 'presente', 3),
(1, 1, '2026-06-17', 'presente', 3), (1, 1, '2026-06-18', 'presente', 3),
(1, 1, '2026-06-19', 'presente', 3), (1, 1, '2026-06-20', 'presente', 3),
-- Roberto (asistencia regular)
(2, 1, '2026-06-09', 'presente', 3), (2, 1, '2026-06-10', 'presente', 3),
(2, 1, '2026-06-11', 'ausente', 3),  (2, 1, '2026-06-12', 'presente', 3),
(2, 1, '2026-06-13', 'presente', 3), (2, 1, '2026-06-16', 'presente', 3),
(2, 1, '2026-06-17', 'ausente', 3),  (2, 1, '2026-06-18', 'presente', 3),
(2, 1, '2026-06-19', 'presente', 3), (2, 1, '2026-06-20', 'justificado', 3),
-- Lucía (asistencia baja)
(3, 1, '2026-06-09', 'presente', 3), (3, 1, '2026-06-10', 'ausente', 3),
(3, 1, '2026-06-11', 'ausente', 3),  (3, 1, '2026-06-12', 'presente', 3),
(3, 1, '2026-06-13', 'ausente', 3),  (3, 1, '2026-06-16', 'presente', 3),
(3, 1, '2026-06-17', 'ausente', 3),  (3, 1, '2026-06-18', 'presente', 3),
(3, 1, '2026-06-19', 'ausente', 3),  (3, 1, '2026-06-20', 'presente', 3),
-- Carlos (asistencia muy baja)
(4, 1, '2026-06-09', 'ausente', 3),  (4, 1, '2026-06-10', 'ausente', 3),
(4, 1, '2026-06-11', 'presente', 3), (4, 1, '2026-06-12', 'ausente', 3),
(4, 1, '2026-06-13', 'ausente', 3),  (4, 1, '2026-06-16', 'ausente', 3),
(4, 1, '2026-06-17', 'presente', 3), (4, 1, '2026-06-18', 'ausente', 3),
(4, 1, '2026-06-19', 'ausente', 3),  (4, 1, '2026-06-20', 'ausente', 3),
-- María (excelente)
(5, 1, '2026-06-09', 'presente', 3), (5, 1, '2026-06-10', 'presente', 3),
(5, 1, '2026-06-11', 'presente', 3), (5, 1, '2026-06-12', 'presente', 3),
(5, 1, '2026-06-13', 'justificado', 3), (5, 1, '2026-06-16', 'presente', 3),
(5, 1, '2026-06-17', 'presente', 3), (5, 1, '2026-06-18', 'presente', 3),
(5, 1, '2026-06-19', 'presente', 3), (5, 1, '2026-06-20', 'presente', 3),
-- Javier (regular)
(6, 1, '2026-06-09', 'presente', 3), (6, 1, '2026-06-10', 'presente', 3),
(6, 1, '2026-06-11', 'presente', 3), (6, 1, '2026-06-12', 'ausente', 3),
(6, 1, '2026-06-13', 'presente', 3), (6, 1, '2026-06-16', 'ausente', 3),
(6, 1, '2026-06-17', 'presente', 3), (6, 1, '2026-06-18', 'presente', 3),
(6, 1, '2026-06-19', 'presente', 3), (6, 1, '2026-06-20', 'presente', 3),
-- Sofía (baja)
(7, 1, '2026-06-09', 'presente', 3), (7, 1, '2026-06-10', 'ausente', 3),
(7, 1, '2026-06-11', 'presente', 3), (7, 1, '2026-06-12', 'ausente', 3),
(7, 1, '2026-06-13', 'ausente', 3),  (7, 1, '2026-06-16', 'presente', 3),
(7, 1, '2026-06-17', 'ausente', 3),  (7, 1, '2026-06-18', 'presente', 3),
(7, 1, '2026-06-19', 'ausente', 3),  (7, 1, '2026-06-20', 'presente', 3),
-- Diego (muy baja)
(8, 1, '2026-06-09', 'ausente', 3),  (8, 1, '2026-06-10', 'ausente', 3),
(8, 1, '2026-06-11', 'ausente', 3),  (8, 1, '2026-06-12', 'presente', 3),
(8, 1, '2026-06-13', 'ausente', 3),  (8, 1, '2026-06-16', 'ausente', 3),
(8, 1, '2026-06-17', 'ausente', 3),  (8, 1, '2026-06-18', 'presente', 3),
(8, 1, '2026-06-19', 'ausente', 3),  (8, 1, '2026-06-20', 'ausente', 3);

-- =====================================================
-- Seguimientos demo
-- =====================================================
INSERT INTO `seguimientos` (`alumno_id`, `tipo`, `descripcion`, `resultado`, `fecha_accion`, `registrado_por`) VALUES
(3, 'observacion', 'La alumna presenta ausencias frecuentes y bajo rendimiento en Matemáticas I. Se observa desinterés durante las clases.', 'Pendiente de entrevista con tutor.', '2026-06-15', 2),
(4, 'entrevista', 'Se entrevistó al alumno Carlos Rodríguez. Indica problemas económicos y laborales que afectan su asistencia. Trabaja turno vespertino.', 'Se le recomendó acudir a servicios estudiantiles para beca. Se agendó seguimiento.', '2026-06-16', 2),
(4, 'canalizacion', 'Se canalizó al alumno a Servicios Estudiantiles para solicitud de beca alimenticia y de transporte.', NULL, '2026-06-17', 2),
(7, 'llamada_tutor', 'Se contactó al padre de familia. Se informó sobre el bajo rendimiento y las inasistencias de la alumna.', 'El padre indicó que desconocía la situación. Se comprometió a hablar con la alumna.', '2026-06-18', 2),
(8, 'entrevista', 'Diego Torres no se presentó a la entrevista programada. Se ha intentado contactar sin éxito.', 'Sin contacto. Escalado a coordinación.', '2026-06-19', 2),
(8, 'observacion', 'El alumno tiene el mayor índice de inasistencias del grupo. Riesgo crítico de baja.', 'Se requiere intervención inmediata de coordinación académica.', '2026-06-20', 2);

-- =====================================================
-- Permisos adicionales para módulos nuevos
-- =====================================================
INSERT IGNORE INTO `permisos` (`nombre`, `descripcion`, `modulo`) VALUES
('expedientes.ver', 'Ver expedientes y niveles de riesgo', 'Expedientes'),
('expedientes.seguimiento', 'Registrar acciones de seguimiento', 'Expedientes'),
('captura.ver', 'Ver interfaz de captura', 'Captura'),
('captura.calificaciones', 'Capturar calificaciones', 'Captura'),
('captura.asistencias', 'Capturar asistencias', 'Captura');

-- Asignar nuevos permisos al Administrador (todos)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `nombre` IN (
    'expedientes.ver', 'expedientes.seguimiento',
    'captura.ver', 'captura.calificaciones', 'captura.asistencias'
);

-- Coordinador: expedientes completos + ver captura
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `nombre` IN (
    'expedientes.ver', 'expedientes.seguimiento', 'captura.ver'
);

-- Docente: captura completa + ver expedientes
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `nombre` IN (
    'expedientes.ver', 'captura.ver', 'captura.calificaciones', 'captura.asistencias'
);
