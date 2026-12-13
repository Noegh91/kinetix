CREATE DATABASE IF NOT EXISTS kinetix
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE kinetix;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gym_id INT UNSIGNED DEFAULT NULL,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'empleado', 'afiliado') NOT NULL DEFAULT 'administrador',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_usuarios_gym_rol (gym_id, rol),
    CONSTRAINT fk_usuarios_gym FOREIGN KEY (gym_id)
        REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gym_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) UNSIGNED NOT NULL,
    duracion_dias INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_planes_gym_nombre (gym_id, nombre),
    KEY idx_planes_gym (gym_id),
    CONSTRAINT fk_planes_gym FOREIGN KEY (gym_id)
        REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS socios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gym_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED DEFAULT NULL,
    plan_id INT UNSIGNED DEFAULT NULL,
    nombre VARCHAR(120) NOT NULL,
    telefono VARCHAR(20) DEFAULT NULL,
    correo VARCHAR(150) DEFAULT NULL,
    fecha_nacimiento DATE DEFAULT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_vencimiento DATE DEFAULT NULL,
    estado ENUM('activo', 'vencido', 'inactivo') NOT NULL DEFAULT 'vencido',
    UNIQUE KEY uq_socios_usuario (usuario_id),
    KEY idx_socios_gym_estado (gym_id, estado),
    KEY idx_socios_gym_vencimiento (gym_id, fecha_vencimiento),
    KEY idx_socios_plan (plan_id),
    CONSTRAINT fk_socios_gym FOREIGN KEY (gym_id)
        REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_socios_plan FOREIGN KEY (plan_id)
        REFERENCES planes(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_socios_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gym_id INT UNSIGNED NOT NULL,
    socio_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    registrado_por INT UNSIGNED NOT NULL,
    monto DECIMAL(10,2) UNSIGNED NOT NULL,
    metodo_pago ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL DEFAULT 'efectivo',
    fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nueva_fecha_vencimiento DATE NOT NULL,
    KEY idx_pagos_gym_fecha (gym_id, fecha_pago),
    KEY idx_pagos_socio (socio_id),
    KEY idx_pagos_plan (plan_id),
    KEY idx_pagos_registrado_por (registrado_por),
    CONSTRAINT fk_pagos_gym FOREIGN KEY (gym_id)
        REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pagos_plan FOREIGN KEY (plan_id)
        REFERENCES planes(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pagos_socio FOREIGN KEY (socio_id)
        REFERENCES socios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pagos_usuario FOREIGN KEY (registrado_por)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asistencias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gym_id INT UNSIGNED NOT NULL,
    socio_id INT UNSIGNED NOT NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_asistencias_gym_fecha (gym_id, fecha_hora),
    KEY idx_asistencias_socio (socio_id),
    CONSTRAINT fk_asistencias_gym FOREIGN KEY (gym_id)
        REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_asistencias_socio FOREIGN KEY (socio_id)
        REFERENCES socios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
