-- ============================================================
--  nutrisys_db.sql  — Script de creación de base de datos
--  NutriSys UNVES
--  Ejecutar en phpMyAdmin o MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS nutrisys_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE nutrisys_db;

-- ── Catálogos ────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS rol (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO rol (nombre) VALUES ('nutricionista'), ('paciente');

CREATE TABLE IF NOT EXISTS especialidad (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO especialidad (nombre) VALUES
    ('Nutrición Clínica'),
    ('Nutrición Deportiva'),
    ('Nutrición Pediátrica'),
    ('Nutrición Oncológica'),
    ('Dietética y Alimentación'),
    ('Nutrición Comunitaria');

CREATE TABLE IF NOT EXISTS sexo (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO sexo (descripcion) VALUES
    ('Masculino'),
    ('Femenino'),
    ('No binario'),
    ('Prefiero no decir');

CREATE TABLE IF NOT EXISTS cita_estado (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO cita_estado (nombre) VALUES
    ('Pendiente'), ('Confirmada'), ('Cancelada'), ('Completada');

CREATE TABLE IF NOT EXISTS tipo_comida (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO tipo_comida (nombre) VALUES
    ('Desayuno'), ('Almuerzo'), ('Merienda'), ('Cena'), ('Colación');

CREATE TABLE IF NOT EXISTS objetivo_plan (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO objetivo_plan (nombre) VALUES
    ('Pérdida de peso'),
    ('Ganancia muscular'),
    ('Mantenimiento'),
    ('Mejora rendimiento deportivo'),
    ('Control de patología');

-- ── Usuarios y roles ─────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS usuario (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(60)  NOT NULL UNIQUE,
    nombre        VARCHAR(120) NOT NULL,
    email         VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuario_rol (
    usuario_id INT UNSIGNED NOT NULL,
    rol_id     INT UNSIGNED NOT NULL,
    PRIMARY KEY (usuario_id, rol_id),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id)     ON DELETE CASCADE,
    FOREIGN KEY (rol_id)     REFERENCES rol(id)         ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Perfiles ─────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS nutricionista (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT UNSIGNED NOT NULL UNIQUE,
    especialidad_id INT UNSIGNED,
    matricula       VARCHAR(40)  NOT NULL,
    FOREIGN KEY (usuario_id)      REFERENCES usuario(id)      ON DELETE CASCADE,
    FOREIGN KEY (especialidad_id) REFERENCES especialidad(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS paciente (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL UNIQUE,
    edad       TINYINT UNSIGNED,
    sexo_id    INT UNSIGNED,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    FOREIGN KEY (sexo_id)    REFERENCES sexo(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Consultas y citas ────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS consulta (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    paciente_id      INT UNSIGNED NOT NULL,
    nutricionista_id INT UNSIGNED NOT NULL,
    fecha            DATE NOT NULL,
    observaciones    TEXT,
    estado_id        INT UNSIGNED,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id)      REFERENCES paciente(id)      ON DELETE CASCADE,
    FOREIGN KEY (nutricionista_id) REFERENCES nutricionista(id) ON DELETE CASCADE,
    FOREIGN KEY (estado_id)        REFERENCES cita_estado(id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Planes alimenticios ───────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS plan_alimenticio (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    paciente_id      INT UNSIGNED NOT NULL,
    nutricionista_id INT UNSIGNED NOT NULL,
    objetivo_id      INT UNSIGNED,
    fecha_inicio     DATE,
    fecha_fin        DATE,
    descripcion      TEXT,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id)      REFERENCES paciente(id)      ON DELETE CASCADE,
    FOREIGN KEY (nutricionista_id) REFERENCES nutricionista(id) ON DELETE CASCADE,
    FOREIGN KEY (objetivo_id)      REFERENCES objetivo_plan(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detalle_plan (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id         INT UNSIGNED NOT NULL,
    tipo_comida_id  INT UNSIGNED,
    descripcion     TEXT,
    calorias_kcal   DECIMAL(8,2),
    FOREIGN KEY (plan_id)        REFERENCES plan_alimenticio(id) ON DELETE CASCADE,
    FOREIGN KEY (tipo_comida_id) REFERENCES tipo_comida(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Historial nutricional ─────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS historial_nutricional (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT UNSIGNED NOT NULL,
    fecha       DATE NOT NULL,
    observacion TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES paciente(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicion_nutricional (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    historial_id  INT UNSIGNED NOT NULL,
    peso_kg       DECIMAL(5,2),
    altura_cm     DECIMAL(5,2),
    imc           DECIMAL(5,2) GENERATED ALWAYS AS
                      (CASE WHEN altura_cm > 0
                            THEN ROUND(peso_kg / POW(altura_cm / 100, 2), 2)
                            ELSE NULL END) STORED,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (historial_id) REFERENCES historial_nutricional(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- FIN DEL SCRIPT
-- ============================================================
