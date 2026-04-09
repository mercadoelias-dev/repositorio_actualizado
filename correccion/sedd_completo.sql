-- ============================================
-- BASE DE DATOS COMPLETA: SEDD
-- Sistema de Corrección de Notas
-- ============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- ELIMINAR TABLAS EXISTENTES
-- --------------------------------------------------------

DROP TABLE IF EXISTS `notificaciones`;
DROP TABLE IF EXISTS `auditoria_logs`;
DROP TABLE IF EXISTS `evidencias`;
DROP TABLE IF EXISTS `solicitudes`;
DROP TABLE IF EXISTS `terceros`;
DROP TABLE IF EXISTS `estudiantes`;
DROP TABLE IF EXISTS `asignaturas`;
DROP TABLE IF EXISTS `carreras`;
DROP TABLE IF EXISTS `profesores`;

-- --------------------------------------------------------
-- TABLA: carreras
-- --------------------------------------------------------

CREATE TABLE `carreras` (
  `carrera_id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  PRIMARY KEY (`carrera_id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `carreras` (`nombre`, `codigo`) VALUES
('Ingeniería de Sistemas', 'INGSIST'),
('Ingeniería Industrial', 'INGIND'),
('Ingeniería Civil', 'INGCIV'),
('Ingeniería Electrónica', 'INGELEC'),
('Ingeniería Mecánica', 'INGMEC');

-- --------------------------------------------------------
-- TABLA: asignaturas
-- --------------------------------------------------------

CREATE TABLE `asignaturas` (
  `asignatura_id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(250) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `carrera_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`asignatura_id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `carrera_id` (`carrera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `asignaturas` (`nombre`, `codigo`, `carrera_id`) VALUES
('Matemáticas I', 'MAT101', 1),
('Física I', 'FIS101', 1),
('Química General', 'QUI101', 1),
('Programación I', 'PRG101', 1),
('Cálculo Diferencial', 'MAT201', 1),
('Álgebra Lineal', 'MAT202', 1),
('Base de Datos', 'PRG201', 1),
('Estructuras de Datos', 'PRG202', 1),
('Inglés I', 'ING101', NULL),
('Estadística', 'EST101', NULL);

-- --------------------------------------------------------
-- TABLA: profesores
-- --------------------------------------------------------

CREATE TABLE `profesores` (
  `profesor_id` int(11) NOT NULL AUTO_INCREMENT,
  `primer_nombre` varchar(100) NOT NULL,
  `segundo_nombre` varchar(100) DEFAULT NULL,
  `primer_apellido` varchar(100) NOT NULL,
  `segundo_apellido` varchar(100) DEFAULT NULL,
  `email` varchar(200) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('ADMINISTRADOR','SOLICITANTE') NOT NULL DEFAULT 'SOLICITANTE',
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`profesor_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_profesores_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contraseñas: admin123 y profesor123
INSERT INTO `profesores` (`primer_nombre`, `segundo_nombre`, `primer_apellido`, `segundo_apellido`, `email`, `password_hash`, `rol`) VALUES
('Admin', NULL, 'Sistema', NULL, 'admin@uni.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMINISTRADOR'),
('Juan', 'Carlos', 'Pérez', 'García', 'juan.perez@uni.edu', '$2y$10$vI8aWBnW3fID.ZQ4/zo1G.q1lRps.9cGLcZEiGDMVr5yAE1fJWQjy', 'SOLICITANTE'),
('María', 'Elena', 'López', 'Martínez', 'maria.lopez@uni.edu', '$2y$10$vI8aWBnW3fID.ZQ4/zo1G.q1lRps.9cGLcZEiGDMVr5yAE1fJWQjy', 'SOLICITANTE');

-- --------------------------------------------------------
-- TABLA: estudiantes
-- --------------------------------------------------------

CREATE TABLE `estudiantes` (
  `estudiante_id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `primer_nombre` varchar(100) NOT NULL,
  `segundo_nombre` varchar(100) DEFAULT NULL,
  `primer_apellido` varchar(100) NOT NULL,
  `segundo_apellido` varchar(100) DEFAULT NULL,
  `documento_identidad` varchar(50) DEFAULT NULL,
  `semestre` varchar(20) DEFAULT NULL,
  `carrera_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`estudiante_id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `carrera_id` (`carrera_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estudiantes` (`codigo`, `primer_nombre`, `segundo_nombre`, `primer_apellido`, `segundo_apellido`, `carrera_id`) VALUES
('2021001', 'María', 'José', 'García', 'López', 1),
('2021002', 'Carlos', 'Andrés', 'Rodríguez', 'Pérez', 2),
('2021003', 'Ana', 'María', 'Martínez', 'Silva', 3),
('2021004', 'Luis', 'Fernando', 'Hernández', 'Torres', 1),
('2021005', 'Laura', 'Sofía', 'Gómez', 'Ruiz', 4),
('2021006', 'Pedro', 'Antonio', 'Sánchez', 'Díaz', 5),
('2021007', 'Sofía', 'Isabel', 'López', 'Castro', 1),
('2021008', 'Diego', 'Alejandro', 'Ramírez', 'Ortiz', 2),
('2021009', 'Valentina', 'Andrea', 'Cruz', 'Moreno', 3),
('2021010', 'Andrés', 'Felipe', 'Flores', 'Vargas', 1);

-- --------------------------------------------------------
-- TABLA: terceros
-- --------------------------------------------------------

CREATE TABLE `terceros` (
  `tercero_id` int(11) NOT NULL AUTO_INCREMENT,
  `primer_nombre` varchar(100) NOT NULL,
  `segundo_nombre` varchar(100) DEFAULT NULL,
  `primer_apellido` varchar(100) NOT NULL,
  `segundo_apellido` varchar(100) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `documento_identidad` varchar(50) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `profesor_id` int(11) DEFAULT NULL,
  `estudiante_id` int(11) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`tercero_id`),
  KEY `idx_terceros_email` (`email`),
  KEY `profesor_id` (`profesor_id`),
  KEY `estudiante_id` (`estudiante_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `terceros` (`primer_nombre`, `segundo_nombre`, `primer_apellido`, `segundo_apellido`, `email`, `telefono`, `documento_identidad`, `descripcion`, `estudiante_id`) VALUES
('Roberto', 'José', 'García', 'Mendoza', 'roberto.garcia@email.com', '3001234567', '12345678', 'Padre de familia', 1),
('Carmen', 'Lucía', 'López', 'Ramírez', 'carmen.lopez@email.com', '3009876543', '87654321', 'Madre de familia', 1),
('Jorge', 'Luis', 'Rodríguez', 'Santos', 'jorge.rodriguez@email.com', '3112345678', '11223344', 'Acudiente', 2),
('Patricia', 'Elena', 'Silva', 'Torres', 'patricia.silva@email.com', '3209876543', '44332211', 'Tutora legal', 3);

-- --------------------------------------------------------
-- TABLA: solicitudes
-- --------------------------------------------------------

CREATE TABLE `solicitudes` (
  `solicitud_id` int(11) NOT NULL AUTO_INCREMENT,
  `profesor_solicitante_id` int(11) DEFAULT NULL,
  `tercero_solicitante_id` int(11) DEFAULT NULL,
  -- Datos del estudiante (snapshot al momento de la solicitud)
  `estudiante_id` int(11) NOT NULL,
  `estudiante_documento` varchar(50) DEFAULT NULL,
  `estudiante_semestre` varchar(20) DEFAULT NULL,
  -- Datos académicos
  `asignatura_id` int(11) NOT NULL,
  `periodo_academico` varchar(20) NOT NULL,
  -- Corte académico
  `tipo_solicitud` enum('CORRECCION','REPORTE','VALIDACION','SUFICIENCIA','HABILITACION','SUPLETORIOS') NOT NULL DEFAULT 'CORRECCION',
  `corte` enum('PRIMERO','SEGUNDO','TERCERO') NOT NULL,
  `motivo` text DEFAULT NULL,
  -- Corrección de nota (formativa, aplicativa, cognitiva)
  `nota_inicial_formativa` decimal(3,2) DEFAULT NULL,
  `nota_inicial_aplicativa` decimal(3,2) DEFAULT NULL,
  `nota_inicial_cognitiva` decimal(3,2) DEFAULT NULL,
  `nota_inicial_letras` varchar(100) DEFAULT NULL,
  `nota_corregida_formativa` decimal(3,2) DEFAULT NULL,
  `nota_corregida_aplicativa` decimal(3,2) DEFAULT NULL,
  `nota_corregida_cognitiva` decimal(3,2) DEFAULT NULL,
  `nota_corregida_letras` varchar(100) DEFAULT NULL,
  -- Campos legacy (compatibilidad)
  `nota_actual` decimal(3,2) DEFAULT NULL,
  `nota_propuesta` decimal(3,2) DEFAULT NULL,
  `justificacion_solicitante` text DEFAULT NULL,
  -- Estado y revisión
  `estado` enum('PENDIENTE','APROBADA','RECHAZADA') NOT NULL DEFAULT 'PENDIENTE',
  `profesor_revisor_id` int(11) DEFAULT NULL,
  `justificacion_administrador` text DEFAULT NULL,
  `fecha_envio` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_decision` datetime DEFAULT NULL,
  PRIMARY KEY (`solicitud_id`),
  KEY `idx_solicitudes_estado` (`estado`),
  KEY `idx_solicitudes_prof_solicitante` (`profesor_solicitante_id`),
  KEY `idx_solicitudes_tercero_solicitante` (`tercero_solicitante_id`),
  KEY `profesor_revisor_id` (`profesor_revisor_id`),
  KEY `estudiante_id` (`estudiante_id`),
  KEY `asignatura_id` (`asignatura_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- TABLA: evidencias
-- --------------------------------------------------------

CREATE TABLE `evidencias` (
  `evidencia_id` int(11) NOT NULL AUTO_INCREMENT,
  `solicitud_id` int(11) NOT NULL,
  `filename_original` varchar(255) NOT NULL,
  `filename_stored` varchar(255) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `tamano_bytes` bigint(20) DEFAULT NULL,
  `fecha_subida` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`evidencia_id`),
  KEY `solicitud_id` (`solicitud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- TABLA: auditoria_logs
-- --------------------------------------------------------

CREATE TABLE `auditoria_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `accion` varchar(100) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `solicitud_id` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- TABLA: notificaciones
-- --------------------------------------------------------

CREATE TABLE `notificaciones` (
  `notificacion_id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id`      int(11) NOT NULL,
  `mensaje`         varchar(255) NOT NULL,
  `url`             varchar(255) DEFAULT NULL,
  `leida`           tinyint(1) NOT NULL DEFAULT 0,
  `fecha`           datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notificacion_id`),
  KEY `idx_notif_usuario` (`usuario_id`),
  KEY `idx_notif_leida`   (`leida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- FOREIGN KEYS
-- --------------------------------------------------------

ALTER TABLE `asignaturas`
  ADD CONSTRAINT `asignaturas_ibfk_1` FOREIGN KEY (`carrera_id`) REFERENCES `carreras` (`carrera_id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `estudiantes`
  ADD CONSTRAINT `estudiantes_ibfk_1` FOREIGN KEY (`carrera_id`) REFERENCES `carreras` (`carrera_id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `auditoria_logs`
  ADD CONSTRAINT `auditoria_logs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `profesores` (`profesor_id`) ON DELETE SET NULL;

ALTER TABLE `evidencias`
  ADD CONSTRAINT `evidencias_ibfk_1` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`solicitud_id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `solicitudes`
  ADD CONSTRAINT `solicitudes_ibfk_1` FOREIGN KEY (`profesor_solicitante_id`) REFERENCES `profesores` (`profesor_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `solicitudes_ibfk_2` FOREIGN KEY (`tercero_solicitante_id`) REFERENCES `terceros` (`tercero_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `solicitudes_ibfk_3` FOREIGN KEY (`profesor_revisor_id`) REFERENCES `profesores` (`profesor_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `solicitudes_ibfk_4` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`estudiante_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `solicitudes_ibfk_5` FOREIGN KEY (`asignatura_id`) REFERENCES `asignaturas` (`asignatura_id`) ON UPDATE CASCADE;

ALTER TABLE `terceros`
  ADD CONSTRAINT `terceros_ibfk_1` FOREIGN KEY (`profesor_id`) REFERENCES `profesores` (`profesor_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `terceros_ibfk_2` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`estudiante_id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notif_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `profesores` (`profesor_id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ============================================
-- CREDENCIALES DE ACCESO
-- ============================================
-- Administrador: admin@uni.edu / admin123
-- Profesor 1: juan.perez@uni.edu / profesor123
-- Profesor 2: maria.lopez@uni.edu / profesor123
-- ============================================

--User: admin@litoral.edu.co
--password: Eliasandres3!

