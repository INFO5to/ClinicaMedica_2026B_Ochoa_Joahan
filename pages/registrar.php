<?php
require_once __DIR__.'/../includes/auth.php';
$user=exigirAcceso('usuarios.gestionar');
header('Location: usuarios.php'); exit;
