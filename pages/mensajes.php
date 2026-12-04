<?php
require_once __DIR__.'/../includes/auth.php';
$user=exigirAcceso('mensajes.gestionar');
$db=conectar();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verificarCsrf();
    $id=filter_var($_POST['mensaje_id'] ?? '',FILTER_VALIDATE_INT);
    $action=$_POST['accion'] ?? '';
    if (!$id || !in_array($action,['marcar_leido','eliminar'],true)) { http_response_code(422); mostrarMensaje('Acción no válida.'); exit; }
    $sql=$action==='marcar_leido' ? "UPDATE mensajes SET estado='leido' WHERE id=?" : 'DELETE FROM mensajes WHERE id=?';
    $stmt=$db->prepare($sql); $stmt->bind_param('i',$id); $stmt->execute();
    header('Location: mensajes.php'); exit;
}
$messages=$db->query('SELECT id,nombre,email,mensaje,estado FROM mensajes ORDER BY id DESC');
cabecera('Mensajes',$user);
if (!$messages->num_rows) { echo '<div class="alert alert-info">No hay mensajes disponibles.</div>'; }
foreach($messages as $m): ?>
<section class="card p-3 mb-3"><h2 class="h5"><?=h($m['nombre'])?></h2><p><?=h($m['email'])?> · <?=h($m['estado'])?></p><p><?=nl2br(h($m['mensaje']))?></p>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="mensaje_id" value="<?=$m['id']?>"><button class="btn btn-outline-success btn-sm" name="accion" value="marcar_leido">Marcar leído</button> <button class="btn btn-outline-danger btn-sm" name="accion" value="eliminar">Eliminar</button></form></section>
<?php endforeach; pie(); ?>
