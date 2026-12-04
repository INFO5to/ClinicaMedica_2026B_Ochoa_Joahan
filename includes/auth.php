<?php
require_once __DIR__ . '/bootstrap.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
    session_start();
}
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function verificarCsrf(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(), $_POST['csrf'])) {
        http_response_code(403); mostrarMensaje('Formulario vencido o no válido. Vuelve a abrir la página.'); exit;
    }
}
function usuarioActual(): ?array {
    if (empty($_SESSION['pkuser'])) { return null; }
    $db=conectar();
    $stmt=$db->prepare('SELECT pk_user,username,nickname,picture,habilitado,activationstatus FROM user WHERE pk_user=?');
    $stmt->bind_param('i',$_SESSION['pkuser']); $stmt->execute();
    $user=$stmt->get_result()->fetch_assoc();
    if (!$user || !$user['habilitado'] || !$user['activationstatus']) {
        $_SESSION=[]; session_regenerate_id(true); return null;
    }
    $stmt=$db->prepare('SELECT r.nombre FROM roles r JOIN usuario_roles ur ON ur.rol_id=r.id WHERE ur.usuario_id=?');
    $stmt->bind_param('i',$user['pk_user']); $stmt->execute();
    $user['roles']=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'nombre');
    $stmt=$db->prepare('SELECT DISTINCT p.codigo FROM permisos p JOIN rol_permisos rp ON rp.permiso_id=p.id JOIN usuario_roles ur ON ur.rol_id=rp.rol_id WHERE ur.usuario_id=?');
    $stmt->bind_param('i',$user['pk_user']); $stmt->execute();
    $user['permisos']=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'codigo');
    return $user;
}
function puede(array $user,string $permiso): bool { return in_array($permiso,$user['permisos'],true); }
function exigirAcceso(?string $permiso=null): array {
    $user=usuarioActual();
    if (!$user) { header('Location: /softwarekush/index.php'); exit; }
    if (!$user['roles'] || ($permiso && !puede($user,$permiso))) {
        http_response_code(403); mostrarMensaje('No tienes permiso para acceder a esta sección.'); exit;
    }
    return $user;
}
function cabecera(string $title,array $user): void {
    $current=basename($_SERVER['SCRIPT_NAME'] ?? '');
    $links=[['proyecto.php','Inicio',null,'01'],['usuarios.php','Usuarios','usuarios.gestionar','02'],['permisos.php','Roles y permisos','usuarios.gestionar','03'],['auditoria.php','Historial de accesos','auditoria.ver','04'],['mensajes.php','Mensajes','mensajes.gestionar','05']];
    if (array_intersect(['medico','recepcion'],$user['roles'])) { $links[]=['perfil.php','Mi perfil',null,'06']; }
    if (in_array('medico',$user['roles'],true)) { $links[]=['medico.php','Mi consultorio','citas.propias','07']; }
    $hasProfile = (bool) array_intersect(['medico','recepcion'],$user['roles']);
    $avatarContent = $hasProfile
        ? '<img src="/softwarekush/pages/foto.php" alt="Tu foto" class="avatar" style="border-radius:50%;object-fit:cover">'
        : '<span class="avatar" aria-hidden="true">'.h(mb_strtoupper(mb_substr($user['nickname'],0,1))).'</span>';
    $avatar = $hasProfile
        ? '<a href="/softwarekush/pages/perfil.php" aria-label="Mi foto y perfil">'.$avatarContent.'</a>'
        : $avatarContent;
    // Solo administración y recepción alternan su imagen con el rol.
    $headerRole = in_array('administrador',$user['roles'],true) ? 'Administrador'
        : (in_array('recepcion',$user['roles'],true) && !in_array('medico',$user['roles'],true) ? 'Recepción' : null);
    if ($headerRole !== null) {
        $cycle = '<span class="profile-cycle-photo" aria-hidden="true">'.$avatarContent.'</span>'
            .'<span class="profile-cycle-role" aria-hidden="true"><span>'.h($headerRole).'</span></span>';
        $avatar = $hasProfile
            ? '<a class="profile-cycle" href="/softwarekush/pages/perfil.php" aria-label="Mi foto y perfil">'.$cycle.'</a>'
            : '<span class="profile-cycle">'.$cycle.'</span>';
    }
    $profileName = '<span class="profile-name">'.h($user['nickname'])
        .($headerRole !== null ? '<span class="visually-hidden"> · '.h($headerRole).'</span>' : '').'</span>';
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).' · Clínica</title><link rel="stylesheet" href="/softwarekush/css/bootstrap.min.css"><link rel="stylesheet" href="/softwarekush/css/clinica.css?v=2"></head><body><aside class="clinic-sidebar"><a class="brand" href="/softwarekush/pages/proyecto.php"><span class="medical-mark" aria-hidden="true">+</span><span>Clínica<small>Consultas externas</small></span></a><p class="eyebrow nav-caption">Espacio de trabajo</p><nav class="clinic-nav" aria-label="Navegación principal">';
    foreach($links as [$url,$label,$permission,$symbol]) {
        if ($permission && !puede($user,$permission)) { continue; }
        $active=$current===$url;
        echo '<a href="/softwarekush/pages/'.h($url).'"'.($active?' class="active" aria-current="page"':'').'><span class="nav-symbol" aria-hidden="true">'.$symbol.'</span>'.h($label).'</a>';
    }
    echo '</nav><div class="sidebar-note"><strong>Un espacio para cuidar.</strong>Organización y atención<br>en un mismo lugar.</div></aside><div class="clinic-workspace"><header class="clinic-topbar"><span class="topbar-context">Consultorio / Gestión del personal</span><div class="profile">'.$avatar.$profileName.'<form method="post" action="/softwarekush/pages/cerrarsesion.php"><input type="hidden" name="csrf" value="'.h(csrf()).'"><button class="btn btn-outline-light btn-sm">Cerrar sesión</button></form></div></header><main class="clinic-main"><div class="page-heading"><p class="eyebrow">Gestión clínica</p><h1>'.h($title).'</h1></div>';
}
function pie(): void { echo '</main><footer class="clinic-footer">Clínica · Consultas externas &nbsp; / &nbsp; Espacio del personal</footer></div></body></html>'; }

