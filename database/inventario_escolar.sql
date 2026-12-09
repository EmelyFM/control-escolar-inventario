-- ============================================================================
-- MÓDULO: INVENTARIO Y CONTROL DE ACTIVOS ESCOLARES (Exclusivo ADMIN)
-- Base de datos: sistema_esc
-- ============================================================================

USE `sistema_esc`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `inventario_auditoria`;
DROP TABLE IF EXISTS `inventario_bajas`;
DROP TABLE IF EXISTS `inventario_mantenimientos`;
DROP TABLE IF EXISTS `inventario_movimientos`;
DROP TABLE IF EXISTS `inventario_asignaciones`;
DROP TABLE IF EXISTS `inventario_productos`;
DROP TABLE IF EXISTS `inventario_responsables`;
DROP TABLE IF EXISTS `inventario_ubicaciones`;
DROP TABLE IF EXISTS `inventario_categorias`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `inventario_categorias` (
  `id_categoria` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `descripcion` VARCHAR(255) NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uq_inv_categorias_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_ubicaciones` (
  `id_ubicacion` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `edificio` VARCHAR(100) NOT NULL,
  `piso` VARCHAR(60) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `numero_aula` VARCHAR(40) NULL,
  `laboratorio` VARCHAR(100) NULL,
  `oficina` VARCHAR(100) NULL,
  `almacen` VARCHAR(100) NULL,
  `descripcion` VARCHAR(255) NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_ubicacion`),
  KEY `idx_inv_ubicaciones_edificio_area` (`edificio`, `area`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_responsables` (
  `id_responsable` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre_completo` VARCHAR(150) NOT NULL,
  `departamento` VARCHAR(100) NOT NULL,
  `cargo` VARCHAR(100) NOT NULL,
  `correo` VARCHAR(120) NULL,
  `telefono` VARCHAR(30) NULL,
  `estado` ENUM('ACTIVO', 'INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_responsable`),
  UNIQUE KEY `uq_inv_responsables_correo` (`correo`),
  KEY `idx_inv_responsables_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_productos` (
  `id_producto` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(20) NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `id_categoria` INT UNSIGNED NOT NULL,
  `descripcion` TEXT NULL,
  `marca` VARCHAR(100) NULL,
  `modelo` VARCHAR(100) NULL,
  `numero_serie` VARCHAR(120) NULL,
  `fecha_adquisicion` DATE NULL,
  `costo_adquisicion` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado_fisico` ENUM('NUEVO', 'BUENO', 'REGULAR', 'DANADO', 'EN_REPARACION') NOT NULL DEFAULT 'BUENO',
  `estatus_administrativo` ENUM('ACTIVO', 'INACTIVO', 'EN_REPARACION', 'DADO_DE_BAJA', 'EXTRAVIADO') NOT NULL DEFAULT 'ACTIVO',
  `id_ubicacion` INT UNSIGNED NOT NULL,
  `id_responsable` INT UNSIGNED NULL,
  `fotografia` VARCHAR(255) NULL,
  `observaciones` TEXT NULL,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `registrado_por` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `uq_inv_productos_codigo` (`codigo`),
  KEY `idx_inv_productos_estatus` (`estatus_administrativo`),
  KEY `idx_inv_productos_estado_fisico` (`estado_fisico`),
  CONSTRAINT `fk_inv_prod_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `inventario_categorias` (`id_categoria`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_prod_ubicacion` FOREIGN KEY (`id_ubicacion`) REFERENCES `inventario_ubicaciones` (`id_ubicacion`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_prod_responsable` FOREIGN KEY (`id_responsable`) REFERENCES `inventario_responsables` (`id_responsable`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_prod_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_asignaciones` (
  `id_asignacion` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto` INT UNSIGNED NOT NULL,
  `id_responsable` INT UNSIGNED NOT NULL,
  `fecha_asignacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_fin` DATETIME NULL,
  `activa` TINYINT(1) NOT NULL DEFAULT 1,
  `motivo` VARCHAR(255) NULL,
  `observaciones` TEXT NULL,
  `asignado_por` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_asignacion`),
  KEY `idx_inv_asig_producto_activa` (`id_producto`, `activa`),
  CONSTRAINT `fk_inv_asig_producto` FOREIGN KEY (`id_producto`) REFERENCES `inventario_productos` (`id_producto`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_asig_responsable` FOREIGN KEY (`id_responsable`) REFERENCES `inventario_responsables` (`id_responsable`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_asig_usuario` FOREIGN KEY (`asignado_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_movimientos` (
  `id_movimiento` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto` INT UNSIGNED NOT NULL,
  `codigo_producto` VARCHAR(20) NOT NULL,
  `tipo_movimiento` ENUM('ENTRADA', 'SALIDA', 'CAMBIO_UBICACION', 'CAMBIO_RESPONSABLE', 'DEVOLUCION', 'TRANSFERENCIA', 'CAMBIO_ESTATUS') NOT NULL,
  `id_ubicacion_anterior` INT UNSIGNED NULL,
  `ubicacion_anterior_texto` VARCHAR(255) NULL,
  `id_ubicacion_nueva` INT UNSIGNED NULL,
  `ubicacion_nueva_texto` VARCHAR(255) NULL,
  `id_responsable_anterior` INT UNSIGNED NULL,
  `responsable_anterior_texto` VARCHAR(150) NULL,
  `id_responsable_nuevo` INT UNSIGNED NULL,
  `responsable_nuevo_texto` VARCHAR(150) NULL,
  `estatus_anterior` VARCHAR(30) NULL,
  `estatus_nuevo` VARCHAR(30) NULL,
  `fecha_movimiento` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo` VARCHAR(255) NOT NULL,
  `observaciones` TEXT NULL,
  `realizado_por` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_movimiento`),
  KEY `idx_inv_mov_producto_fecha` (`id_producto`, `fecha_movimiento`),
  KEY `idx_inv_mov_tipo` (`tipo_movimiento`),
  CONSTRAINT `fk_inv_mov_producto` FOREIGN KEY (`id_producto`) REFERENCES `inventario_productos` (`id_producto`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_mov_ubic_ant` FOREIGN KEY (`id_ubicacion_anterior`) REFERENCES `inventario_ubicaciones` (`id_ubicacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_mov_ubic_nva` FOREIGN KEY (`id_ubicacion_nueva`) REFERENCES `inventario_ubicaciones` (`id_ubicacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_mov_resp_ant` FOREIGN KEY (`id_responsable_anterior`) REFERENCES `inventario_responsables` (`id_responsable`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_mov_resp_nvo` FOREIGN KEY (`id_responsable_nuevo`) REFERENCES `inventario_responsables` (`id_responsable`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_mov_usuario` FOREIGN KEY (`realizado_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_mantenimientos` (
  `id_mantenimiento` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto` INT UNSIGNED NOT NULL,
  `codigo_producto` VARCHAR(20) NOT NULL,
  `descripcion_dano` TEXT NOT NULL,
  `fecha_reporte` DATE NOT NULL,
  `id_responsable` INT UNSIGNED NULL,
  `tipo_mantenimiento` ENUM('PREVENTIVO', 'CORRECTIVO') NOT NULL,
  `costo` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado_mantenimiento` ENUM('PENDIENTE', 'EN_PROCESO', 'FINALIZADO', 'CANCELADO') NOT NULL DEFAULT 'PENDIENTE',
  `fecha_finalizacion` DATE NULL,
  `observaciones` TEXT NULL,
  `registrado_por` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mantenimiento`),
  KEY `idx_inv_mant_producto_estado` (`id_producto`, `estado_mantenimiento`),
  CONSTRAINT `fk_inv_mant_producto` FOREIGN KEY (`id_producto`) REFERENCES `inventario_productos` (`id_producto`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_mant_responsable` FOREIGN KEY (`id_responsable`) REFERENCES `inventario_responsables` (`id_responsable`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_mant_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_bajas` (
  `id_baja` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_producto` INT UNSIGNED NOT NULL,
  `codigo_producto` VARCHAR(20) NOT NULL,
  `motivo_baja` TEXT NOT NULL,
  `fecha_baja` DATE NOT NULL,
  `estado_fisico` ENUM('NUEVO', 'BUENO', 'REGULAR', 'DANADO', 'EN_REPARACION') NOT NULL,
  `observaciones` TEXT NULL,
  `autorizado_por` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_baja`),
  UNIQUE KEY `uq_inv_bajas_producto` (`id_producto`),
  KEY `idx_inv_bajas_fecha` (`fecha_baja`),
  CONSTRAINT `fk_inv_baja_producto` FOREIGN KEY (`id_producto`) REFERENCES `inventario_productos` (`id_producto`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_baja_usuario` FOREIGN KEY (`autorizado_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_auditoria` (
  `id_auditoria` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tabla_afectada` VARCHAR(60) NOT NULL,
  `id_registro` INT UNSIGNED NULL,
  `accion` VARCHAR(40) NOT NULL,
  `descripcion` VARCHAR(255) NOT NULL,
  `datos_anteriores` LONGTEXT NULL,
  `datos_nuevos` LONGTEXT NULL,
  `id_usuario` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_auditoria`),
  KEY `idx_inv_auditoria_tabla_accion` (`tabla_afectada`, `accion`),
  KEY `idx_inv_auditoria_fecha` (`created_at`),
  CONSTRAINT `fk_inv_aud_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventario_categorias` (`nombre`, `descripcion`, `activo`) VALUES
('Mobiliario', 'Mesas, sillas, escritorios, archiveros y estantes', 1),
('Equipo de cómputo', 'Laptops, computadoras de escritorio, monitores e impresoras', 1),
('Equipo electrónico', 'Proyectores, pantallas, equipo de audio y video', 1),
('Material didáctico', 'Material de apoyo pedagógico y enseñanza', 1),
('Material institucional', 'Lonas, banderas, escudos y señalética escolar', 1),
('Equipo de laboratorio', 'Microscopios, cristalería e instrumentos de ciencias', 1),
('Herramientas', 'Herramientas manuales, eléctricas y de mantenimiento', 1),
('Equipo deportivo', 'Balones, redes, colchonetas y material de educación física', 1),
('Otros', 'Otros bienes y activos escolares', 1);
