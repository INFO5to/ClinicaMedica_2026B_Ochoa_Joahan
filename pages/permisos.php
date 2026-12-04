<?php
require_once __DIR__.'/../includes/auth.php';
$user=exigirAcceso('usuarios.gestionar');
$db=conectar();
$rows=$db->query('SELECT r.nombre,p.codigo,p.descripcion FROM roles r JOIN rol_permisos rp ON rp.rol_id=r.id JOIN permisos p ON p.id=rp.permiso_id ORDER BY r.id,p.codigo');
$roleNames=['administrador'=>'Administrador','recepcion'=>'Recepción','medico'=>'Médico'];
$permissionLabels=[
    'auditoria.ver'=>['Consultar el historial de accesos','Ver quién creó una cuenta o modificó sus roles y su estado de acceso.'],
    'catalogos.gestionar'=>['Administrar especialidades y consultorios','Organizar las especialidades médicas y los espacios de atención. Disponible próximamente.'],
    'mensajes.gestionar'=>['Gestionar mensajes','Consultar los mensajes recibidos, marcarlos como leídos o eliminarlos.'],
    'usuarios.gestionar'=>['Administrar cuentas del personal','Crear cuentas, asignar roles y habilitar o deshabilitar el acceso al sistema.'],
    'citas.gestionar'=>['Organizar las citas','Programar y actualizar las citas de los pacientes desde recepción. Disponible próximamente.'],
    'pacientes.gestionar'=>['Registrar y actualizar pacientes','Gestionar los datos personales y de contacto de los pacientes. Disponible próximamente.'],
    'citas.propias'=>['Consultar su agenda médica','Ver las citas asignadas al médico que inició sesión. Disponible próximamente.'],
    'consultas.gestionar'=>['Registrar la atención médica','Documentar las consultas y revisar el historial de los pacientes autorizados. Disponible próximamente.'],
];
cabecera('Roles y permisos',$user);
echo '<p>Consulta qué puede hacer cada integrante de la clínica según su rol. Una cuenta puede tener más de un rol, asignado por administración.</p><div class="table-responsive"><table class="table table-striped"><thead><tr><th scope="col">Rol del personal</th><th scope="col">Acción permitida</th><th scope="col">¿Qué permite hacer?</th></tr></thead><tbody>';
foreach($rows as $r) {
    [$label,$description]=$permissionLabels[$r['codigo']] ?? ['Permiso adicional',$r['descripcion']];
    echo '<tr><td>'.h($roleNames[$r['nombre']] ?? ucfirst($r['nombre'])).'</td><td>'.h($label).'</td><td>'.h($description).'</td></tr>';
}
echo '</tbody></table></div>'; pie();
