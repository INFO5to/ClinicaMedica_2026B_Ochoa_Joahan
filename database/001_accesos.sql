-- Etapa 1: ejecutar mediante scripts/migrar_accesos.ps1, una sola vez.
ALTER TABLE user ADD COLUMN habilitado TINYINT NOT NULL DEFAULT 1,
 ADD CONSTRAINT chk_user_habilitado CHECK (habilitado IN (0,1)),
 ADD UNIQUE KEY uq_user_nickname (nickname), ADD UNIQUE KEY uq_user_email (email);
CREATE TABLE roles (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(40) NOT NULL UNIQUE,
 descripcion VARCHAR(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE permisos (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 codigo VARCHAR(80) NOT NULL UNIQUE,
 descripcion VARCHAR(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE usuario_roles (
 usuario_id INT NOT NULL, rol_id INT NOT NULL,
 PRIMARY KEY (usuario_id,rol_id),
 FOREIGN KEY (usuario_id) REFERENCES user(pk_user) ON DELETE RESTRICT,
 FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE rol_permisos (
 rol_id INT NOT NULL, permiso_id INT NOT NULL,
 PRIMARY KEY (rol_id,permiso_id),
 FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE RESTRICT,
 FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE auditoria (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 actor_id INT NOT NULL, usuario_afectado_id INT NOT NULL,
 accion VARCHAR(40) NOT NULL, detalle TEXT NOT NULL,
 fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (actor_id) REFERENCES user(pk_user) ON DELETE RESTRICT,
 FOREIGN KEY (usuario_afectado_id) REFERENCES user(pk_user) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO roles(nombre,descripcion) VALUES
 ('administrador','Cuentas, roles y configuración'),
 ('recepcion','Datos administrativos de pacientes y citas'),
 ('medico','Atención clínica de pacientes autorizados');
INSERT INTO permisos(codigo,descripcion) VALUES
 ('usuarios.gestionar','Crear cuentas, asignar roles y habilitar o deshabilitar'),
 ('auditoria.ver','Consultar cambios de acceso'),
 ('mensajes.gestionar','Gestionar el módulo de mensajes existente'),
 ('catalogos.gestionar','Especialidades y consultorios: siguiente etapa'),
 ('pacientes.gestionar','Datos administrativos de pacientes: siguiente etapa'),
 ('citas.gestionar','Agenda de recepción: siguiente etapa'),
 ('citas.propias','Agenda del médico: siguiente etapa'),
 ('consultas.gestionar','Atención e historial autorizado: siguiente etapa');
INSERT INTO rol_permisos(rol_id,permiso_id)
 SELECT r.id,p.id FROM roles r CROSS JOIN permisos p WHERE
 (r.nombre='administrador' AND p.codigo IN ('usuarios.gestionar','auditoria.ver','mensajes.gestionar','catalogos.gestionar')) OR
 (r.nombre='recepcion' AND p.codigo IN ('pacientes.gestionar','citas.gestionar')) OR
 (r.nombre='medico' AND p.codigo IN ('citas.propias','consultas.gestionar'));
-- Serializa cambios de cuentas para evitar deshabilitar dos administradores a la vez.
CREATE TABLE acceso_bloqueo (id INT PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO acceso_bloqueo VALUES (1);
CREATE TABLE migraciones (version VARCHAR(80) PRIMARY KEY, aplicada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
