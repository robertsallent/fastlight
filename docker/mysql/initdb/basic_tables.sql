-- Base de datos limpia para el framework FastLight.
-- Servirá como punto de partida de los proyectos FastLight.

-- se incluye:
--  la tabla para usuarios, con algunos usuarios para pruebas.
--  la tabla errores, permite registrar los errores de la aplicación en BDD.
--  la tabla stats, para contar las visitas de cada URL de la aplicación.
--  la tabla login_attempts, para limitar intentos de acceso.
--  la tabla password_resets, para los enlaces de recuperación de contraseña.

-- Última modificación: 24/11/2026


DROP DATABASE IF EXISTS fastlight;

CREATE DATABASE fastlight
	DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE fastlight;

-- tabla users
-- se pueden crear campos adicionales o relaciones con otras entidades si es necesario
CREATE TABLE users(
	id INT PRIMARY KEY AUTO_INCREMENT,
	displayname VARCHAR(32) NOT NULL,
	email VARCHAR(255) NOT NULL UNIQUE KEY,
	phone VARCHAR(32) NOT NULL UNIQUE KEY,
	password VARCHAR(255) NOT NULL,
	roles VARCHAR(1024) NOT NULL DEFAULT '["ROLE_USER"]',
	picture VARCHAR(256) DEFAULT NULL,
	template VARCHAR(32) NULL DEFAULT NULL COMMENT 'Template a cargar, de entre los que se encuentran en la carpeta templates',
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- usuarios para las pruebas, podéis crear tantos como necesitéis
-- Contraseña de ejemplo: 1234. Hashes generados con User::hashPassword y la APP_KEY por defecto.
-- Si cambias APP_KEY, regenera estos hashes con la clave de esa instalación.
INSERT INTO users(id, displayname, email, phone, picture, password, roles) VALUES 
	(1, 'admin', 'admin@fastlight.org', '000001', 'admin.png', '$2y$12$VJQB9g5D9S6uDERd74aF0.kbHSk9eVRxH2bw6kEW.zLWi3rrXOnxe', '["ROLE_USER", "ROLE_ADMIN"]'),
	(2, 'editor', 'editor@fastlight.org', '000002', 'editor.png', '$2y$12$UKqU0ouWf34KYFZ047EywOsYVDfixS11ePb.Gl0j4RQPVzKjFaioe', '["ROLE_USER", "ROLE_EDITOR"]'),
	(3, 'user', 'user@fastlight.org', '000003', 'user.png', '$2y$12$8Bq7w4KGK3k8MI9OkXWgZuPz6LueI5m9vNPZPZLtGnpE.P4yRjBnK', '["ROLE_USER"]'),
	(4, 'test', 'test@fastlight.org', '000004', 'test.png', '$2y$12$qJPuA6KSh9xIIAYK9MfE2eJDIIk8Nh44X1ICEJYVNCVVXoqVrwpYG', '["ROLE_USER", "ROLE_TEST", "ROLE_DEBUG"]'),
	(5, 'api', 'api@fastlight.org', '000005', 'api.png', '$2y$12$nRcQ92SsTAHD99hjfbYOEOmWVNISrz/FHcRrDqWi2N77f9d/3ou7m', '["ROLE_API"]'),
    (6, 'blocked', 'blocked@fastlight.org', '000006', 'blocked.png', '$2y$12$g6wrEZdtnVvYp5DbkT4LFeuWpS.zwYKRaLFQAosCxDQVoVt0/NrgW', '["ROLE_USER", "ROLE_BLOCKED"]'),
    (7, 'default', 'default@fastlight.org', '000007', NULL, '$2y$12$yA1ys23Axky4s.RBlJIrne3ce20d877HaxnezwnWlNoe3zxHkIpMS', '[]'),
    (8, 'Robert', 'robert@fastlight.org', '000008', 'other.png', '$2y$12$jAAJ..Whk1rGQbUVFKUv5.kPmPoRDlu1a5DkOheAbsuuBY6dVF.wS', '["ROLE_USER", "ROLE_ADMIN", "ROLE_TEST"]')    
;



-- tabla errors
-- por si queremos registrar los errores en base de datos.
CREATE TABLE errors(
	id INT PRIMARY KEY AUTO_INCREMENT,
    date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    type CHAR(3) NOT NULL DEFAULT 'WEB',
    level VARCHAR(32) NOT NULL DEFAULT 'ERROR',
    url VARCHAR(256) NOT NULL,
	message VARCHAR(2048) NOT NULL,
	user VARCHAR(128) DEFAULT NULL,
	ip VARCHAR(45) NOT NULL
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- tabla stats
-- por si queremos registrar las estadísticas de visitas a las disintas URLs de nuestra aplicación.
CREATE TABLE stats(
	id INT PRIMARY KEY AUTO_INCREMENT,
    url VARCHAR(250) NOT NULL UNIQUE KEY,
	count INT NOT NULL DEFAULT 1,
	user VARCHAR(128) DEFAULT NULL,
	ip CHAR(45) NOT NULL, 
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



-- tabla para registrar los intentos erróneos de login para el LOGIN THROTTLE
CREATE TABLE login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user VARCHAR(255) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_attempt DATETIME NOT NULL,
    blocked_until DATETIME NULL,

    UNIQUE KEY login_attempt_user_ip (user, ip)
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- tabla para los enlaces de recuperación de contraseña
CREATE TABLE IF NOT EXISTS password_resets (
    iduser INT NOT NULL PRIMARY KEY,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    issued_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    CONSTRAINT fk_password_resets_user FOREIGN KEY (iduser)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

