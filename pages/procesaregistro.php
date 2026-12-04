<?php
require_once __DIR__.'/../includes/auth.php';
$user=exigirAcceso('usuarios.gestionar');
http_response_code(410);
mostrarMensaje('El registro público está cerrado. Crea las cuentas desde Usuarios en el panel.');
