<?php
require_once __DIR__.'/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); header('Allow: POST'); mostrarMensaje('Cierra sesión desde el botón del panel.'); exit; }
verificarCsrf();
try {
    if (isset($_SESSION['pksesion'],$_SESSION['pkuser'])) {
        $db=conectar();
        $stmt=$db->prepare('UPDATE sesion SET logout=NOW(),duration=TIMESTAMPDIFF(SECOND,login,NOW()) WHERE pksesion=? AND fkuser=? AND logout IS NULL');
        $stmt->bind_param('ii',$_SESSION['pksesion'],$_SESSION['pkuser']); $stmt->execute();
    }
} finally {
    $_SESSION=[];
    $params=session_get_cookie_params();
    unset($params['lifetime']);
    setcookie(session_name(),'',array_merge($params,['expires'=>time()-3600]));
    session_destroy();
}
header('Location: ../index.php'); exit;
