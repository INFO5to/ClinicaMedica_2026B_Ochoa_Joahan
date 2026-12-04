<?php
require_once __DIR__.'/../includes/perfil-personal.php';
$user=exigirPerfilPersonal();
$path=($_GET['vista'] ?? '')==='silueta' ? imagenSiluetaPersonal($user) : imagenPersonal($user);
header('Content-Type: '.(str_ends_with($path,'.svg') ? 'image/svg+xml' : (new finfo(FILEINFO_MIME_TYPE))->file($path)));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
