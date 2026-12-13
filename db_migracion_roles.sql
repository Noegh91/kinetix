-- Ejecutar una sola vez en la base activa, después de respaldarla.
ALTER TABLE usuarios
    MODIFY COLUMN nombre VARCHAR(120) NOT NULL,
    MODIFY COLUMN correo VARCHAR(190) NOT NULL,
    ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER rol;

ALTER TABLE planes
    MODIFY COLUMN nombre VARCHAR(100) NOT NULL,
    MODIFY COLUMN duracion_dias INT UNSIGNED NOT NULL;

ALTER TABLE socios
    MODIFY COLUMN plan_id INT UNSIGNED DEFAULT NULL,
    ADD COLUMN fecha_nacimiento DATE DEFAULT NULL AFTER correo,
    MODIFY COLUMN fecha_vencimiento DATE DEFAULT NULL,
    MODIFY COLUMN estado ENUM('activo', 'vencido', 'inactivo') NOT NULL DEFAULT 'vencido';

ALTER TABLE pagos
    ADD COLUMN nueva_fecha_vencimiento DATE DEFAULT NULL AFTER fecha_pago;
