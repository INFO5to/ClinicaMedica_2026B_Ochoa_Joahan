<?php
require_once __DIR__.'/includes/auth.php';
if (usuarioActual()) { header('Location: pages/proyecto.php'); exit; }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verificarCsrf();
    $db=conectar();
    $nickname=trim($_POST['nickname'] ?? ''); $password=$_POST['password'] ?? '';
    $stmt=$db->prepare('SELECT pk_user,password,activationstatus,habilitado FROM user WHERE nickname=?');
    $stmt->bind_param('s',$nickname); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc();
    if (!$row || !password_verify($password,$row['password'])) {
        $message='Usuario o contraseña incorrectos.';
    } elseif (!$row['habilitado']) {
        $message='Tu cuenta está deshabilitada. Contacta a administración.';
    } elseif (!$row['activationstatus']) {
        $message='Tu cuenta está pendiente de activación.';
    } else {
        $stmt=$db->prepare('SELECT rol_id FROM usuario_roles WHERE usuario_id=?');
        $stmt->bind_param('i',$row['pk_user']); $stmt->execute();
        if (!$stmt->get_result()->num_rows) {
            $message='Tu cuenta no tiene roles asignados. Contacta a administración.';
        } else {
            $ip=$_SERVER['REMOTE_ADDR'] ?? ''; $agent=$_SERVER['HTTP_USER_AGENT'] ?? '';
            $stmt=$db->prepare('INSERT INTO sesion(fkuser,login,ip,useragent) VALUES(?,NOW(),?,?)');
            $stmt->bind_param('iss',$row['pk_user'],$ip,$agent); $stmt->execute();
            session_regenerate_id(true);
            $_SESSION=['pkuser'=>$row['pk_user'],'nickname'=>$nickname,'pksesion'=>$db->insert_id,'csrf'=>bin2hex(random_bytes(32))];
            header('Location: pages/proyecto.php'); exit;
        }
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Clínica · Acceso del personal</title><link rel="stylesheet" href="css/bootstrap.min.css"><link rel="stylesheet" href="css/clinica.css?v=1"></head>
<body class="login-page"><header class="login-brand"><a class="brand" href="index.php"><span class="medical-mark" aria-hidden="true">+</span><span>Clínica<small>Consultas externas</small></span></a></header>
<main class="login-layout"><section class="login-story"><div class="eyebrow">Tu espacio de trabajo</div><h1>Más organización.<br><span>Mejor atención.</span></h1><p>Un punto de encuentro para el equipo que hace posible cada consulta.</p><svg class="care-line" viewBox="0 0 460 70" fill="none" aria-hidden="true"><path d="M0 38H105L125 20L147 53L177 7L209 65L232 38H460" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/></svg><div class="story-labels"><span>Administración</span><span>Recepción</span><span>Equipo médico</span></div></section>
<section class="login-form-panel"><p class="eyebrow">Bienvenido a la clínica</p><h2>Acceso del personal</h2><p class="text-muted">Ingresa con tu cuenta para continuar a tu panel.</p>
<?php if(isset($message)): ?><div class="alert alert-danger" role="alert"><?=h($message)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><label class="form-label" for="nickname">Usuario / nickname</label><input class="form-control mb-3" id="nickname" name="nickname" maxlength="40" autocomplete="username" placeholder="Escribe tu usuario" required value="<?=h($_POST['nickname'] ?? '')?>"><label class="form-label" for="password">Contraseña</label><input class="form-control mb-4" id="password" type="password" name="password" autocomplete="current-password" placeholder="Escribe tu contraseña" required><button class="btn btn-primary w-100">Ingresar al panel &nbsp; →</button></form>
<p class="login-help">¿Necesitas una cuenta o recuperar el acceso?<br>Contacta al administrador de la clínica.</p></section></main><footer class="login-footer">Clínica · Consultas externas — Acceso exclusivo del personal</footer></body></html>
