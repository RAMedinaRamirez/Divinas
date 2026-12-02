-- Migración de seguridad y esquema - 2026-12-01
-- Ejecutar con un usuario con privilegios (root) sobre la base "divinas".
-- Hacer una copia de seguridad antes (mysqldump).

USE divinas;

-- 1) Motor InnoDB (transaccional, resistente a caídas) en todas las tablas
ALTER TABLE comentarios ENGINE=InnoDB;
ALTER TABLE servicios   ENGINE=InnoDB, MODIFY descripcion TEXT NOT NULL;
ALTER TABLE sexshop     ENGINE=InnoDB, MODIFY descripcion TEXT NOT NULL;

-- 2) Usuarios: correo único y rol de administrador en la base de datos
ALTER TABLE usuarios
  ENGINE=InnoDB,
  ADD COLUMN rol VARCHAR(20) NOT NULL DEFAULT 'usuario' AFTER password,
  ADD UNIQUE KEY uq_usuarios_correo (correo);
UPDATE usuarios SET rol = 'admin' WHERE correo = 'admin@divinasvip.com';

-- 3) Modelos: utf8mb4, tamaños alineados con el código, fecha real y autorización de datos
ALTER TABLE modelos CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
ALTER TABLE modelos
  MODIFY perfil    TEXT        NOT NULL,
  MODIFY colorPiel VARCHAR(30) NOT NULL,
  MODIFY tatuajes  VARCHAR(30) NOT NULL,
  MODIFY birthday  DATE        NULL,
  ADD COLUMN autorizaDatos DATETIME NULL COMMENT 'Fecha en que aceptó la política de tratamiento de datos (Ley 1581)';

-- 4) Registro de intentos para limitar abusos por IP (login, formularios públicos)
CREATE TABLE IF NOT EXISTS intentos (
  id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  accion  VARCHAR(30)     NOT NULL,
  ip      VARCHAR(45)     NOT NULL,
  creado  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_intentos (accion, ip, creado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 5) Usuario propio de la aplicación con permisos mínimos (NO usar root desde la web).
--    La contraseña real se define al ejecutar esto; cámbiala aquí si lo ejecutas a mano:
-- CREATE USER 'divinas_app'@'localhost' IDENTIFIED BY 'CAMBIAR_POR_CLAVE_LARGA';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON divinas.* TO 'divinas_app'@'localhost';

-- 6) En el servidor de producción (my.ini / my.cnf), recomendado:
--    [mysqld]
--    bind-address = 127.0.0.1
--    sql_mode     = STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION
--    Y ponerle contraseña a root:
--    ALTER USER 'root'@'localhost' IDENTIFIED BY 'OTRA_CLAVE_FUERTE';

-- 7) Documento de identidad cifrado (AES-256-GCM): ampliar la columna y luego ejecutar
--    php sql/cifrar_documentos.php
ALTER TABLE modelos MODIFY document VARCHAR(255) NOT NULL;


-- 8) Versión en inglés del contenido (opcional: si está vacío se muestra el español)
ALTER TABLE servicios ADD COLUMN titulo_en VARCHAR(256) NOT NULL DEFAULT '' AFTER titulo,
                      ADD COLUMN descripcion_en TEXT NULL AFTER descripcion;
ALTER TABLE sexshop   ADD COLUMN producto_en VARCHAR(256) NOT NULL DEFAULT '' AFTER producto,
                      ADD COLUMN descripcion_en TEXT NULL AFTER descripcion;
