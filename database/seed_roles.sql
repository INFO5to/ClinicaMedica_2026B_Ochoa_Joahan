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

INSERT INTO acceso_bloqueo VALUES(1);
INSERT INTO migraciones(version) VALUES('001_accesos'),('002_agenda_medica');
