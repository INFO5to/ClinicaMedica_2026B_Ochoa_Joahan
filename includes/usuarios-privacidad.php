<?php
require_once __DIR__.'/auth.php';

const USUARIOS_DATOS_SEGUNDOS = 300;
const USUARIOS_DATOS_INTENTOS = 5;
const USUARIOS_DATOS_ESPERA = 60;

function usuariosDatosAutorizado(array $user): bool {
    return in_array('administrador',$user['roles'],true) && puede($user,'usuarios.gestionar');
}

function bloquearDatosUsuarios(): void {
    unset($_SESSION['usuarios_datos']);
}

function usuariosDatosDesbloqueados(array $user): bool {
    $grant = $_SESSION['usuarios_datos'] ?? [];
    if (!usuariosDatosAutorizado($user)
        || ($grant['usuario_id'] ?? null) !== (int)$user['pk_user']
        || ($grant['hasta'] ?? 0) <= time()) {
        bloquearDatosUsuarios();
        return false;
    }
    return true;
}

function desbloquearDatosUsuarios(array $user, mixed $password): void {
    if (!usuariosDatosAutorizado($user)) {
        throw new DomainException('Solo un administrador puede consultar estos datos.');
    }
    $attempts = $_SESSION['usuarios_datos_intentos'] ?? [];
    if (($attempts['usuario_id'] ?? null) !== (int)$user['pk_user']) { $attempts = []; }
    if (($attempts['esperar_hasta'] ?? 0) > time()) {
        http_response_code(429);
        header('Retry-After: '.($attempts['esperar_hasta']-time()));
        throw new DomainException('Demasiados intentos. Espera un minuto antes de volver a intentarlo.');
    }
    if (isset($attempts['esperar_hasta'])) { $attempts = []; }
    // Verificar la contraseña de la cuenta administradora conectada, nunca la de otra cuenta.
    $db = conectar();
    $stmt = $db->prepare("SELECT u.password FROM user u WHERE u.pk_user=? AND u.habilitado=1 AND u.activationstatus=1 AND EXISTS (SELECT 1 FROM usuario_roles ur JOIN roles r ON r.id=ur.rol_id WHERE ur.usuario_id=u.pk_user AND r.nombre='administrador')");
    $stmt->bind_param('i',$user['pk_user']); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!is_string($password) || $password === '' || strlen($password)>4096
        || !$row || !password_verify($password,$row['password'])) {
        bloquearDatosUsuarios();
        $failures = ($attempts['fallos'] ?? 0)+1;
        $_SESSION['usuarios_datos_intentos'] = ['usuario_id'=>(int)$user['pk_user'],'fallos'=>$failures];
        if ($failures >= USUARIOS_DATOS_INTENTOS) {
            $_SESSION['usuarios_datos_intentos']['esperar_hasta'] = time()+USUARIOS_DATOS_ESPERA;
            http_response_code(429);
            header('Retry-After: '.USUARIOS_DATOS_ESPERA);
            throw new DomainException('Demasiados intentos. Espera un minuto antes de volver a intentarlo.');
        }
        http_response_code(422);
        throw new DomainException('Contraseña incorrecta. Los datos siguen protegidos.');
    }
    session_regenerate_id(true);
    unset($_SESSION['usuarios_datos_intentos']);
    $_SESSION['usuarios_datos'] = ['usuario_id'=>(int)$user['pk_user'],'hasta'=>time()+USUARIOS_DATOS_SEGUNDOS];
}
