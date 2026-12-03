-- =============================================================
-- Migración: base de datos ANTIGUA (sin cuentas) -> multi-cuenta.
-- Ejecutar UNA sola vez sobre una copia de seguridad hecha antes.
-- Todos los datos existentes pasan a la cuenta 1.
--
--   mysqldump -u root -p scouting_db > copia_antes_de_migrar.sql
--   mysql -u root -p scouting_db < sql/migracion_multicuenta.sql
-- =============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cuentas (
    id_cuenta   INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(120) NOT NULL,
    plan        ENUM('prueba', 'suscripcion', 'licencia') NOT NULL DEFAULT 'prueba',
    activa      TINYINT(1) NOT NULL DEFAULT 1,
    pagado_hasta DATE NULL,
    creada_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO cuentas (id_cuenta, nombre, plan) VALUES (1, 'Cuenta principal', 'licencia');

-- Usuarios
ALTER TABLE usuarios
    ADD COLUMN id_cuenta INT NOT NULL DEFAULT 1 AFTER id_usuario,
    ADD COLUMN intentos_fallidos INT NOT NULL DEFAULT 0,
    ADD COLUMN bloqueado_hasta DATETIME NULL;
ALTER TABLE usuarios ALTER COLUMN id_cuenta DROP DEFAULT;
ALTER TABLE usuarios
    ADD CONSTRAINT fk_usuarios_cuenta FOREIGN KEY (id_cuenta) REFERENCES cuentas (id_cuenta) ON DELETE CASCADE;

-- Equipos
ALTER TABLE equipos ADD COLUMN id_cuenta INT NOT NULL DEFAULT 1 AFTER id_equipo;
ALTER TABLE equipos ALTER COLUMN id_cuenta DROP DEFAULT;
ALTER TABLE equipos
    ADD INDEX idx_equipos_cuenta (id_cuenta, nombre),
    ADD CONSTRAINT fk_equipos_cuenta FOREIGN KEY (id_cuenta) REFERENCES cuentas (id_cuenta) ON DELETE CASCADE;

-- Jugadores
ALTER TABLE jugadores ADD COLUMN id_cuenta INT NOT NULL DEFAULT 1 AFTER id_jugador;
ALTER TABLE jugadores ALTER COLUMN id_cuenta DROP DEFAULT;
ALTER TABLE jugadores
    ADD INDEX idx_jugadores_cuenta (id_cuenta, nombre),
    ADD CONSTRAINT fk_jugadores_cuenta FOREIGN KEY (id_cuenta) REFERENCES cuentas (id_cuenta) ON DELETE CASCADE;
