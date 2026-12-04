<?php
require_once __DIR__.'/auth.php';
function tienePerfilPersonal(array $user): bool {
    return (bool)array_intersect(['medico','recepcion'],$user['roles']);
}
function exigirPerfilPersonal(): array {
    $user=exigirAcceso();
    if (!tienePerfilPersonal($user)) { http_response_code(403); mostrarMensaje('El perfil personal está disponible para médicos y recepción.'); exit; }
    return $user;
}
function imagenPersonal(array $user): string {
    $picture=$user['picture'] ?? '';
    if (preg_match('~\Aperfil/([a-f0-9]{32}\.(?:jpg|png))\z~',$picture,$m)) {
        $path=__DIR__.'/../config/photos/'.$m[1];
        if (is_file($path)) { return $path; }
    }
    if (preg_match('~\A\.\./img/([a-zA-Z0-9_-]+\.(?:jpg|png|webp))\z~',$picture,$m) && $m[1]!=='default.png') {
        $path=__DIR__.'/../img/'.$m[1];
        if (is_file($path)) { return $path; }
    }
    return __DIR__.'/../img/avatar-default.svg';
}
function imagenSiluetaPersonal(array $user): string {
    $original=imagenPersonal($user);
    if (basename($original)==='avatar-default.svg') { return __DIR__.'/../img/avatar-silueta.svg'; }
    $version=hash_file('sha256',$original);
    $cutout=__DIR__.'/../config/photos/siluetas/'.$version.'.png';
    return is_file($cutout) ? $cutout : $original;
}
