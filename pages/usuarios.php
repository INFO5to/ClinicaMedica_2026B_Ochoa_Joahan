<?php
require_once __DIR__.'/../includes/usuarios.php';
require_once __DIR__.'/../includes/usuarios-privacidad.php';
header('Cache-Control: no-store, private, max-age=0, must-revalidate');
header('Pragma: no-cache');
$user=exigirAcceso('usuarios.gestionar');
if (!usuariosDatosAutorizado($user)) {
    http_response_code(403); mostrarMensaje('Solo administración puede consultar estos datos.'); exit;
}
$error=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verificarCsrf();
    $action=$_POST['accion'] ?? 'guardar_usuario';
    if ($action==='bloquear_datos') {
        bloquearDatosUsuarios();
        header('Location: usuarios.php',true,303); exit;
    }
    if ($action==='desbloquear_datos') {
        try {
            desbloquearDatosUsuarios($user,$_POST['admin_password'] ?? null);
            header('Location: usuarios.php',true,303); exit;
        } catch (DomainException $e) { $error=$e->getMessage(); }
    } elseif (!usuariosDatosDesbloqueados($user)) {
        http_response_code(403);
        $error='Confirma tu contraseña de administrador antes de consultar o cambiar datos.';
    } else {
        try { guardarUsuario($user,$_POST); $_SESSION['aviso']='Cambios guardados.'; header('Location: usuarios.php'); exit; }
        catch (DomainException $e) { http_response_code(422); $error=$e->getMessage(); }
    }
}
if (!usuariosDatosDesbloqueados($user)) {
    cabecera('Usuarios y permisos',$user);
    if ($error) { echo '<div class="alert alert-danger" role="alert">'.h($error).'</div>'; }
    ?>
    <section class="card p-4 mx-auto" style="max-width:640px" aria-labelledby="datos-protegidos">
        <p class="eyebrow" style="color:var(--teal)">Privacidad del personal</p>
        <h2 class="h4" id="datos-protegidos">Datos de usuarios protegidos</h2>
        <p class="text-muted">Los nombres, correos y permisos del personal están ocultos. Confirma la contraseña de tu cuenta administradora para verlos durante 5 minutos.</p>
        <div class="p-3 mb-4 rounded" style="background:var(--paper)" aria-hidden="true">
            <div class="placeholder-glow"><span class="placeholder col-7"></span></div>
            <div class="placeholder-glow"><span class="placeholder col-10"></span></div>
            <div class="placeholder-glow"><span class="placeholder col-5"></span></div>
        </div>
        <form method="post" action="usuarios.php">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <input type="hidden" name="accion" value="desbloquear_datos">
            <label class="form-label" for="admin-password">Contraseña de administrador</label>
            <input class="form-control mb-3" id="admin-password" name="admin_password" type="password" autocomplete="current-password" maxlength="4096" required>
            <button class="btn btn-primary" type="submit">Ver datos de usuarios</button>
        </form>
    </section>
    <?php
    pie(); exit;
}
$db=conectar();
$roles=$db->query('SELECT * FROM roles ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$users=$db->query('SELECT pk_user,username,nickname,email,habilitado,activationstatus FROM user ORDER BY pk_user')->fetch_all(MYSQLI_ASSOC);
$assigned=[];
foreach ($db->query('SELECT usuario_id,rol_id FROM usuario_roles') as $row) { $assigned[$row['usuario_id']][]=(int)$row['rol_id']; }
cabecera('Usuarios y permisos',$user);
if ($error) { echo '<div class="alert alert-danger">'.h($error).'</div>'; }
if (isset($_SESSION['aviso'])) { echo '<div class="alert alert-success">'.h($_SESSION['aviso']).'</div>'; unset($_SESSION['aviso']); }
?>
<div data-usuarios-privados data-segundos="<?=max(0,$_SESSION['usuarios_datos']['hasta']-time())?>">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <p class="text-muted mb-0">Datos visibles temporalmente · Se ocultarán al cumplirse 5 minutos.</p>
    <form method="post" action="usuarios.php">
        <input type="hidden" name="csrf" value="<?=h(csrf())?>">
        <input type="hidden" name="accion" value="bloquear_datos">
        <button class="btn btn-outline-primary btn-sm" type="submit">Ocultar datos ahora</button>
    </form>
</div>
<p>Las cuentas del personal se crean aquí. Los cambios de acceso se aplican en la siguiente petición, incluso si el usuario ya inició sesión.</p>
<section class="card p-4 mb-4"><h2 class="h4">Crear cuenta del personal</h2>
<p class="text-muted">Alta interna autorizada por administración. La cuenta queda activada sin enviar correo; entrega sus credenciales personalmente.</p>
<form method="post" class="row g-3">
<input type="hidden" name="csrf" value="<?=h(csrf())?>">
<div class="col-md-6"><label class="form-label" for="name">Nombre completo</label><input class="form-control" id="name" name="username" maxlength="100" required></div>
<div class="col-md-6"><label class="form-label" for="nick">Nickname</label><input class="form-control" id="nick" name="nickname" pattern="[a-zA-Z0-9_.\-]{3,40}" maxlength="40" required></div>
<div class="col-md-6"><label class="form-label" for="email">Correo</label><input class="form-control" id="email" type="email" name="email" maxlength="100" required></div>
<div class="col-md-6"><label class="form-label" for="pass">Contraseña (mínimo 10 caracteres)</label><input class="form-control" id="pass" type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required></div>
<fieldset class="col-12"><legend class="h6">Roles</legend><?php foreach($roles as $r): ?><label class="me-3"><input type="checkbox" name="roles[]" value="<?=$r['id']?>"> <?=h($r['nombre'])?></label><?php endforeach; ?></fieldset>
<div class="col-12"><label><input type="checkbox" name="habilitado" checked> Cuenta habilitada</label></div>
<div class="col-12"><button class="btn btn-primary">Crear usuario</button></div></form></section>
<h2 class="h4">Cuentas existentes</h2>
<?php foreach($users as $account): ?>
<section class="card p-3 mb-3"><h3 class="h5"><?=h($account['username'])?> <small class="text-muted">@<?=h($account['nickname'])?></small></h3>
<p><?=h($account['email'])?> · <?=$account['activationstatus'] ? 'Activada' : 'Pendiente de activación'?></p>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="id" value="<?=$account['pk_user']?>">
<fieldset><legend class="h6">Roles de <?=h($account['nickname'])?></legend><?php foreach($roles as $r): ?><label class="me-3"><input type="checkbox" name="roles[]" value="<?=$r['id']?>" <?=in_array((int)$r['id'],$assigned[$account['pk_user']] ?? [],true)?'checked':''?>> <?=h($r['nombre'])?></label><?php endforeach; ?></fieldset>
<label class="my-3 me-3"><input type="checkbox" name="habilitado" <?=$account['habilitado']?'checked':''?>> Habilitada</label><button class="btn btn-outline-primary btn-sm">Guardar acceso</button></form></section>
<?php endforeach; ?>
</div>
<script src="/softwarekush/js/usuarios-privacidad.js?v=1" defer></script>
<?php pie(); ?>
