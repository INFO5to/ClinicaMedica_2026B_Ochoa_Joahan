<?php
require_once __DIR__.'/../includes/auth.php';
$user=exigirAcceso();
if (in_array('medico',$user['roles'],true) && !in_array('administrador',$user['roles'],true)) { header('Location: medico.php'); exit; }
cabecera('Panel del personal',$user);
?>
<section class="welcome-banner"><div class="eyebrow">Tu jornada comienza aquí</div><h2>Bienvenido, <?=h($user['username'])?></h2><p>Organiza tu trabajo desde los accesos disponibles para tu cuenta.</p><div><?php foreach($user['roles'] as $role): ?><span class="role-pill"><?=h(ucfirst($role))?></span><?php endforeach; ?></div></section><div class="module-heading"><h2>Tu espacio de trabajo</h2><span>Accesos por rol</span></div>
<div class="row g-4 module-grid">
<?php
$cards=[
 ['usuarios.gestionar','Usuarios','Crea cuentas y administra sus roles y estado.','usuarios.php'],
 ['usuarios.gestionar','Roles y permisos','Consulta qué puede hacer cada rol.','permisos.php'],
 ['auditoria.ver','Historial de accesos administrativos','Revisa quién cambió las cuentas y sus permisos.','auditoria.php'],
 ['mensajes.gestionar','Mensajes','Módulo existente conservado para administración.','mensajes.php'],
 ['catalogos.gestionar','Especialidades y consultorios','Se implementará en la siguiente etapa.',null],
 ['pacientes.gestionar','Pacientes','Registro administrativo: siguiente etapa.',null],
 ['citas.gestionar','Agenda de recepción','Programación de citas: siguiente etapa.',null],
 ['citas.propias','Mis citas','Agenda del médico: siguiente etapa.',null],
 ['consultas.gestionar','Atención clínica','Consultas e historial autorizado: siguiente etapa.',null],
];
foreach($cards as [$permission,$title,$description,$url]) {
 if (!puede($user,$permission)) { continue; }
 echo '<section class="col-md-6 col-lg-4"><div class="card module-card h-100 p-4' . ($url ? '' : ' is-pending') . '"><h2 class="h5">'.h($title).'</h2><p>'.h($description).'</p>';
 echo $url ? '<a class="btn btn-outline-primary mt-auto" href="'.h($url).'">Abrir</a>' : '<span class="badge text-bg-secondary align-self-start">Próximamente</span>';
 echo '</div></section>';
}
?>
</div><?php pie(); ?>

