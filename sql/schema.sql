-- =============================================================
-- ScoutFit — esquema de base de datos (MySQL 8 / MariaDB 10.5+)
--
-- Multi-cuenta: cada club cliente es una "cuenta" y TODOS sus datos
-- (equipos, jugadores, valoraciones) llevan su id_cuenta.
-- Así la misma instalación sirve para:
--   * Suscripción online (SaaS): muchas cuentas en un servidor.
--   * Licencia instalada en el club: una sola cuenta.
--
-- Uso:  mysql -u root -p < sql/schema.sql
-- Después crea la primera cuenta con:  php scripts/crear_cuenta.php
-- =============================================================

CREATE DATABASE IF NOT EXISTS scouting_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE scouting_db;
SET NAMES utf8mb4;

-- Clubes clientes
CREATE TABLE IF NOT EXISTS cuentas (
    id_cuenta   INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(120) NOT NULL,
    plan        ENUM('prueba', 'suscripcion', 'licencia') NOT NULL DEFAULT 'prueba',
    activa      TINYINT(1) NOT NULL DEFAULT 1,
    -- Suscripción: hasta cuándo está pagada. Licencia: fin del mantenimiento.
    pagado_hasta DATE NULL,
    creada_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Usuarios: cada uno pertenece a UNA cuenta
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario  INT AUTO_INCREMENT PRIMARY KEY,
    id_cuenta   INT NOT NULL,
    email       VARCHAR(190) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    rol         ENUM('admin', 'ojeador') NOT NULL DEFAULT 'ojeador',
    intentos_fallidos INT NOT NULL DEFAULT 0,
    bloqueado_hasta   DATETIME NULL,
    creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_cuenta FOREIGN KEY (id_cuenta)
        REFERENCES cuentas (id_cuenta) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Equipos (el propio club del cliente y los que sigue)
CREATE TABLE IF NOT EXISTS equipos (
    id_equipo     INT AUTO_INCREMENT PRIMARY KEY,
    id_cuenta     INT NOT NULL,
    nombre        VARCHAR(120) NOT NULL,
    ciudad        VARCHAR(120) NOT NULL DEFAULT '',
    division      VARCHAR(40)  NOT NULL DEFAULT 'Primera RFEF',
    presupuesto   DECIMAL(14,2) NOT NULL DEFAULT 0,
    estilo_juego  VARCHAR(30)  NOT NULL DEFAULT 'posesion',
    objetivo      VARCHAR(30)  NOT NULL DEFAULT 'media tabla',
    politica_edad VARCHAR(20)  NOT NULL DEFAULT 'mixta',
    caracter      VARCHAR(20)  NOT NULL DEFAULT 'equilibrado',
    valores       VARCHAR(255) NOT NULL DEFAULT '',
    posicion_buscada VARCHAR(30) NOT NULL DEFAULT 'cualquiera',
    INDEX idx_equipos_cuenta (id_cuenta, nombre),
    CONSTRAINT fk_equipos_cuenta FOREIGN KEY (id_cuenta)
        REFERENCES cuentas (id_cuenta) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Jugadores (con la valoración cualitativa que pone el club)
CREATE TABLE IF NOT EXISTS jugadores (
    id_jugador    INT AUTO_INCREMENT PRIMARY KEY,
    id_cuenta     INT NOT NULL,
    id_equipo     INT NULL,
    nombre        VARCHAR(120) NOT NULL,
    fecha_nac     DATE NOT NULL,
    nacionalidad  VARCHAR(80)  NOT NULL DEFAULT '',
    posicion      VARCHAR(30)  NOT NULL,
    rol           VARCHAR(60)  NULL,
    posiciones_sec VARCHAR(255) NULL,
    pie_bueno     VARCHAR(10)  NOT NULL DEFAULT 'derecho',
    altura        SMALLINT     NOT NULL DEFAULT 180,
    valor_mercado DECIMAL(14,2) NOT NULL DEFAULT 0,
    salario       DECIMAL(14,2) NOT NULL DEFAULT 0,
    fin_contrato  DATE NULL,
    estilo        VARCHAR(30)  NOT NULL DEFAULT 'posesion',
    liderazgo     TINYINT NOT NULL DEFAULT 5,
    disciplina    TINYINT NOT NULL DEFAULT 5,
    compromiso    TINYINT NOT NULL DEFAULT 5,
    INDEX idx_jugadores_cuenta (id_cuenta, nombre),
    INDEX idx_jugadores_equipo (id_equipo),
    CONSTRAINT fk_jugadores_cuenta FOREIGN KEY (id_cuenta)
        REFERENCES cuentas (id_cuenta) ON DELETE CASCADE,
    CONSTRAINT fk_jugadores_equipo FOREIGN KEY (id_equipo)
        REFERENCES equipos (id_equipo) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Trayectoria por temporadas (pertenece a la cuenta a través del jugador)
CREATE TABLE IF NOT EXISTS stats_jugador (
    id_stat     INT AUTO_INCREMENT PRIMARY KEY,
    id_jugador  INT NOT NULL,
    temporada   VARCHAR(9)   NOT NULL,
    club        VARCHAR(120) NOT NULL DEFAULT '',
    partidos    SMALLINT NOT NULL DEFAULT 0,
    goles       SMALLINT NOT NULL DEFAULT 0,
    asistencias SMALLINT NOT NULL DEFAULT 0,
    nota_media  DECIMAL(4,2) NULL,
    CONSTRAINT fk_stats_jugador FOREIGN KEY (id_jugador)
        REFERENCES jugadores (id_jugador) ON DELETE CASCADE
) ENGINE=InnoDB;
