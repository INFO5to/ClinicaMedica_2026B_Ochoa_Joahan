$ErrorActionPreference='Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$fixture=@'
<?php
require 'includes/bootstrap.php';
$db=conectar(); $prefix='test_'.bin2hex(random_bytes(5)); $pass=bin2hex(random_bytes(12));
$roles=array_column($db->query('SELECT id,nombre FROM roles')->fetch_all(MYSQLI_ASSOC),'id','nombre'); $ids=[];
foreach($roles as $role=>$rid) {
 $nick=$prefix.'_'.$role; $email=$nick.'@example.invalid'; $hash=password_hash($pass,PASSWORD_BCRYPT);
 $s=$db->prepare("INSERT INTO user(username,nickname,email,usertype,password,picture,registerdate,activationcode,activationstatus,habilitado) VALUES('Prueba temporal',?,?,'test',?,'../img/default.png',CURDATE(),'',1,1)");
 $s->bind_param('sss',$nick,$email,$hash); $s->execute(); $id=$db->insert_id; $ids[$role]=$id;
 $db->query("INSERT INTO usuario_roles VALUES($id,$rid)");
}
echo json_encode(['prefix'=>$prefix,'password'=>$pass,'roles'=>$roles,'ids'=>$ids]);
'@ | & C:\xampp\php\php.exe
if ($LASTEXITCODE -ne 0) { throw 'No se pudieron crear fixtures' }
$test=$fixture | ConvertFrom-Json
$sessions=@{}
$checks=0
function Check($condition,$name) {
 if (!$condition) { throw "FALLÓ: $name" }
 $script:checks++; Write-Output "OK: $name"
}
function Request($path,$session,$body=$null) {
 $params=@{Uri="http://localhost/softwarekush/$path"; WebSession=$session; SkipHttpErrorCheck=$true; MaximumRedirection=0; ErrorAction='SilentlyContinue'}
 if ($null -ne $body) { $params.Method='Post'; $params.Body=$body }
 Invoke-WebRequest @params
}
function Token($response) {
 if ($response.Content -match 'name="csrf" value="([a-f0-9]+)"') { return $Matches[1] }
 throw 'No se encontró token'
}
function Login($nick,$password,$session) {
 $r=Request 'index.php' $session
 Request 'index.php' $session @{csrf=(Token $r);nickname=$nick;password=$password}
}
try {
 foreach($role in @('administrador','recepcion','medico','anon')) { $sessions[$role]=New-Object Microsoft.PowerShell.Commands.WebRequestSession }
 foreach($page in @('proyecto','usuarios','permisos','auditoria','mensajes','registrar','procesaregistro','procesaregistro1')) {
  Check ((Request "pages/$page.php" $sessions.anon).StatusCode -eq 302) "Anónimo bloqueado: $page"
 }
 Check ((Request 'index.php' $sessions.anon @{nickname='x';password='x'}).StatusCode -eq 403) 'CSRF login'
 Check ((Login ($test.prefix+'_medico') 'incorrecta' $sessions.anon).Content -match 'incorrectos') 'Contraseña incorrecta'
 foreach($role in @('administrador','recepcion','medico')) {
  Check ((Login ($test.prefix+'_'+$role) $test.password $sessions[$role]).StatusCode -eq 302) "Login $role"
  Check ((Request $(if($role -eq 'medico'){'pages/medico.php'}else{'pages/proyecto.php'}) $sessions[$role]).StatusCode -eq 200) "Panel $role"
 }
 foreach($role in @('recepcion','medico')) {
  foreach($page in @('usuarios','permisos','auditoria','mensajes','registrar','procesaregistro','procesaregistro1')) {
   Check ((Request "pages/$page.php" $sessions[$role]).StatusCode -eq 403) "URL denegada $role / $page"
  }
 }
 foreach($page in @('usuarios','permisos','auditoria','mensajes')) {
  Check ((Request "pages/$page.php" $sessions.administrador).StatusCode -eq 200) "Administrador / $page"
 }
 $csrf=Token (Request 'pages/usuarios.php' $sessions.administrador)
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{id=$test.ids.medico;'roles[]'=$test.roles.medico}).StatusCode -eq 403) 'Cambio sin CSRF'
 # La sesión administradora por sí sola no revela ni permite modificar el listado.
 $locked=Request 'pages/usuarios.php' $sessions.administrador
 Check ($locked.Content -match 'Datos de usuarios protegidos') 'Listado protegido al entrar'
 Check (-not $locked.Content.Contains($test.prefix+'_recepcion')) 'Datos ajenos ausentes del HTML bloqueado'
 Check (-not $locked.Content.Contains('name="id"')) 'Identificadores y formularios de cuentas ausentes'
 Check ($locked.Headers['Cache-Control'] -match 'no-store') 'Datos sin almacenamiento en caché'
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{csrf=$csrf;id=$test.ids.medico;'roles[]'=$test.roles.medico}).StatusCode -eq 403) 'POST directo bloqueado sin reconfirmación'
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{accion='desbloquear_datos';admin_password=$test.password}).StatusCode -eq 403) 'Reconfirmación exige CSRF'
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{csrf=$csrf;accion='desbloquear_datos';admin_password='incorrecta'}).StatusCode -eq 422) 'Contraseña equivocada no revela datos'
 $locked=Request 'pages/usuarios.php' $sessions.administrador
 Check (-not $locked.Content.Contains($test.prefix+'_recepcion')) 'HTML sigue protegido tras contraseña incorrecta'
 $unlock=@{csrf=$csrf;accion='desbloquear_datos';admin_password=$test.password}
 Check ((Request 'pages/usuarios.php' $sessions.administrador $unlock).StatusCode -eq 303) 'Contraseña administradora desbloquea'
 $visible=Request 'pages/usuarios.php' $sessions.administrador
 Check ($visible.Content.Contains($test.prefix+'_recepcion')) 'Datos presentes tras reconfirmación correcta'
 Check ($visible.Content -match 'Ocultar datos ahora') 'Bloqueo manual disponible'
 Check ($visible.Content -match 'data-segundos="[0-9]+"') 'Caducidad enviada al controlador visual'
 Check ($visible.Headers['Cache-Control'] -match 'no-store') 'Respuesta desbloqueada sin caché'
 $sessions.otroAdmin=New-Object Microsoft.PowerShell.Commands.WebRequestSession
 Check ((Login ($test.prefix+'_administrador') $test.password $sessions.otroAdmin).StatusCode -eq 302) 'Segunda sesión administradora'
 $other=Request 'pages/usuarios.php' $sessions.otroAdmin
 Check (-not $other.Content.Contains($test.prefix+'_recepcion')) 'Desbloqueo aislado por sesión'
 $otherCsrf=Token $other
 for($attempt=1;$attempt -le 5;$attempt++) {
  $result=Request 'pages/usuarios.php' $sessions.otroAdmin @{csrf=$otherCsrf;accion='desbloquear_datos';admin_password='incorrecta'}
  Check ($result.StatusCode -eq $(if($attempt -eq 5){429}else{422})) "Límite de intentos: $attempt"
 }
 Check ((Request 'pages/usuarios.php' $sessions.otroAdmin @{csrf=$otherCsrf;accion='desbloquear_datos';admin_password=$test.password}).StatusCode -eq 429) 'Espera activa incluso con contraseña correcta'
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{csrf=$csrf;accion='bloquear_datos'}).StatusCode -eq 303) 'Ocultar datos manualmente'
 Check (-not (Request 'pages/usuarios.php' $sessions.administrador).Content.Contains($test.prefix+'_recepcion')) 'Listado oculto después del bloqueo manual'
 Check ((Request 'pages/usuarios.php' $sessions.administrador $unlock).StatusCode -eq 303) 'Reabrir exige otra confirmación'
 # Vencer exclusivamente el permiso de la sesión temporal de prueba, sin esperar cinco minutos.
 $testSessionId=$sessions.administrador.Cookies.GetCookies([uri]'http://localhost/softwarekush/')['PHPSESSID'].Value
 if ($testSessionId -notmatch '^[a-zA-Z0-9,-]{16,128}$') { throw 'Sesión temporal no válida' }
 $expireCode='session_id($argv[1]); session_start(); if ((int)($_SESSION["pkuser"] ?? 0)!==(int)$argv[2]) { throw new Exception("No es la sesión temporal"); } $_SESSION["usuarios_datos"]["hasta"]=time()-1; session_write_close();'
 & C:\xampp\php\php.exe -r $expireCode $testSessionId $test.ids.administrador
 if ($LASTEXITCODE -ne 0) { throw 'No se pudo simular la caducidad temporal' }
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{csrf=$csrf;id=$test.ids.medico;'roles[]'=$test.roles.medico}).StatusCode -eq 403) 'Caducidad impide cambios por POST'
 Check (-not (Request 'pages/usuarios.php' $sessions.administrador).Content.Contains($test.prefix+'_recepcion')) 'Caducidad oculta los datos en el servidor'
 Check ((Request 'pages/usuarios.php' $sessions.administrador $unlock).StatusCode -eq 303) 'Confirmar de nuevo tras caducidad'
 $form=@{csrf=$csrf;username='Prueba creada';nickname=($test.prefix+'_nueva');email=($test.prefix+'@example.invalid');password=$test.password;'roles[]'=$test.roles.recepcion;habilitado='on'}
 Check ((Request 'pages/usuarios.php' $sessions.administrador $form).StatusCode -eq 302) 'Crear cuenta'
 Check ((Request 'pages/usuarios.php' $sessions.administrador $form).StatusCode -eq 422) 'Duplicado rechazado'
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{csrf=$csrf;id=$test.ids.medico;'roles[]'=999999;habilitado='on'}).StatusCode -eq 422) 'Rol inexistente'
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{csrf=$csrf;id=$test.ids.medico;'roles[]'=$test.roles.medico}).StatusCode -eq 302) 'Deshabilitar'
 Check ((Request 'pages/proyecto.php' $sessions.medico).StatusCode -eq 302) 'Revocar sesión abierta'
 Check ((Login ($test.prefix+'_medico') $test.password $sessions.medico).Content -match 'deshabilitada') 'Login deshabilitado'
 Check ((Request 'pages/usuarios.php' $sessions.administrador @{csrf=$csrf;id=$test.ids.recepcion;'roles[]'=$test.roles.medico;habilitado='on'}).StatusCode -eq 302) 'Cambiar rol'
 $panel=Request 'pages/medico.php' $sessions.recepcion
 Check (($panel.Content -match 'Tu consultorio, al día') -and ($panel.Content -notmatch 'Agenda de recepción')) 'Cambio de rol en sesión abierta'
 $id=[int]$test.ids.medico
 & C:\xampp\mysql\bin\mysql.exe -u root softwarekush -e "UPDATE user SET habilitado=1,activationstatus=0 WHERE pk_user=$id;"
 Check ((Login ($test.prefix+'_medico') $test.password $sessions.medico).Content -match 'pendiente') 'Cuenta inactiva'
 & C:\xampp\mysql\bin\mysql.exe -u root softwarekush -e "UPDATE user SET activationstatus=1 WHERE pk_user=$id; DELETE FROM usuario_roles WHERE usuario_id=$id;"
 Check ((Login ($test.prefix+'_medico') $test.password $sessions.medico).Content -match 'no tiene roles') 'Sin roles'
 $csrf=Token (Request 'pages/proyecto.php' $sessions.administrador)
 Check ((Request 'pages/cerrarsesion.php' $sessions.administrador @{csrf=$csrf}).StatusCode -eq 302) 'Cerrar sesión'
 Check ((Request 'pages/usuarios.php' $sessions.administrador).StatusCode -eq 302) 'Acceso tras cerrar sesión'
 $id=[int]$test.ids.administrador
 $count=& C:\xampp\mysql\bin\mysql.exe -u root -N softwarekush -e "SELECT COUNT(*) FROM sesion WHERE fkuser=$id AND logout IS NOT NULL;"
 Check ([int]$count -gt 0) 'Salida registrada'
 $count=& C:\xampp\mysql\bin\mysql.exe -u root -N softwarekush -e "SELECT COUNT(*) FROM auditoria WHERE actor_id=$id;"
 Check ([int]$count -eq 3) 'Auditoría de operaciones confirmadas'
} finally {
 # El prefijo solo contiene caracteres hexadecimales generados arriba.
 if ($test.prefix -notmatch '^test_[a-f0-9]{10}$') { throw 'Prefijo no válido para limpiar fixtures' }
 $prefix=$test.prefix
 & C:\xampp\mysql\bin\mysql.exe -u root softwarekush -e "DELETE a FROM auditoria a JOIN user u ON u.pk_user=a.actor_id OR u.pk_user=a.usuario_afectado_id WHERE u.nickname LIKE '${prefix}%'; DELETE ur FROM usuario_roles ur JOIN user u ON u.pk_user=ur.usuario_id WHERE u.nickname LIKE '${prefix}%'; DELETE FROM user WHERE nickname LIKE '${prefix}%';"
}
Write-Output "Completadas $checks comprobaciones; cuentas temporales eliminadas."

