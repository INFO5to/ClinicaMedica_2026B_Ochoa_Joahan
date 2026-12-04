<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$code = $_GET['code'] ?? '';
if (!is_string($code) || !preg_match('/\A[a-f0-9]{32,40}\z/', $code)) {
    mostrarMensaje('El enlace de activación no es válido.'); exit;
}
$conn = conectar();
$stmt = $conn->prepare("UPDATE user SET activationstatus = 1, activationcode = '' WHERE activationcode = ? AND activationstatus = 0");
$stmt->bind_param('s', $code);
$stmt->execute();
mostrarMensaje($stmt->affected_rows === 1
    ? 'Tu cuenta ha sido activada. Ya puedes ingresar con tu nickname y contraseña.'
    : 'El enlace no existe o ya fue utilizado. Si activaste tu cuenta, intenta iniciar sesión.');
