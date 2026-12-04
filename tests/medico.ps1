$ErrorActionPreference='Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$fixture=@'
<?php
require 'includes/bootstrap.php';
$db=conectar(); $prefix='mdtest_'.bin2hex(random_bytes(5)); $password=bin2hex(random_bytes(12)); $ids=[];
foreach(['medico','otro','recepcion','administrador'] as $key) {
 $role=$key==='otro'?'medico':$key; $nick=$prefix.'_'.$key; $email=$nick.'@example.invalid'; $hash=password_hash($password,PASSWORD_BCRYPT);
 $s=$db->prepare("INSERT INTO user(username,nickname,email,usertype,password,picture,registerdate,activationcode,activationstatus,habilitado) VALUES('Prueba médico',?,?,'test',?,'../img/default.png',CURDATE(),'',1,1)");
 $s->bind_param('sss',$nick,$email,$hash); $s->execute(); $id=$db->insert_id; $ids[$key]=$id;
 $db->query("INSERT INTO usuario_roles SELECT $id,id FROM roles WHERE nombre='$role'");
}
echo json_encode(['prefix'=>$prefix,'password'=>$password,'ids'=>$ids]);
'@ | & C:\xampp\php\php.exe
$t=$fixture | ConvertFrom-Json
$sessions=@{}; $checks=0
function Check($condition,$name){if(!$condition){throw "FALLÓ: $name"};$script:checks++; "OK: $name"}
function Req($path,$session,$body=$null){
 $params=@{Uri="http://localhost/softwarekush/$path";WebSession=$session;SkipHttpErrorCheck=$true;MaximumRedirection=0;ErrorAction='SilentlyContinue'}
 if($null -ne $body){$params.Method='Post';$params.Body=$body}; Invoke-WebRequest @params
}
function Token($r){if($r.Content -match 'name="csrf" value="([a-f0-9]+)"'){return $Matches[1]};throw 'Falta CSRF'}
$img=Join-Path $env:TEMP ($t.prefix+'.png');$bad=Join-Path $env:TEMP ($t.prefix+'.txt');$alphaImg=Join-Path $env:TEMP ($t.prefix+'_alpha.png');$download=Join-Path $env:TEMP ($t.prefix+'_download.png');$jpeg=Join-Path $env:TEMP ($t.prefix+'.jpg')
try {
 foreach($key in @('medico','otro','recepcion','administrador','anon')){
  $sessions[$key]=New-Object Microsoft.PowerShell.Commands.WebRequestSession
  if($key -ne 'anon'){$r=Req 'index.php' $sessions[$key];$r=Req 'index.php' $sessions[$key] @{csrf=(Token $r);nickname=($t.prefix+'_'+$key);password=$t.password};Check ($r.StatusCode -eq 302) "Login $key"}
 }
 foreach($page in @('medico.php','calendario-medico.php','agenda-medico.php','resumen-medico.php')) {
  Check ((Req ('pages/'+$page) $sessions.medico).StatusCode -eq 200) "Página médica: $page"
  Check ((Req ('pages/'+$page) $sessions.recepcion).StatusCode -eq 403) "Recepción bloqueada: $page"
 }
 $inicio=Req 'pages/medico.php' $sessions.medico
 Check ($inicio.Content -notmatch 'class="agenda-form"|class="chart-grid"|class="panel daily"') 'Inicio compacto sin formularios ni gráficas extensas'
 foreach($page in @('calendario-medico.php','agenda-medico.php','resumen-medico.php')) {
  Check ($inicio.Content.Contains('href="'+$page+'?fecha=')) "Navegación a página: $page"
 }
 Check ((Req 'pages/agenda-medico.php' $sessions.anon).StatusCode -eq 302) 'Médico requiere login'
 Check ((Req 'pages/agenda-medico.php' $sessions.recepcion).StatusCode -eq 403) 'Recepción sin acceso a agenda médica'
 Check ((Req 'pages/agenda-medico.php' $sessions.administrador).StatusCode -eq 403) 'Administrador sin rol médico no accede'
 Check ((Req 'pages/perfil.php' $sessions.administrador).StatusCode -eq 403) 'Foto limitada a médico y recepción'
 Check ((Req 'pages/perfil.php' $sessions.recepcion).StatusCode -eq 200) 'Recepción tiene perfil'
 Check ((Req 'pages/foto.php' $sessions.medico).Headers.'Content-Type' -match 'image/svg') 'Avatar predeterminado'
 $r=Req 'pages/agenda-medico.php?fecha=2028-02-29' $sessions.medico
 Check ($r.Content -match '29 de febrero de 2028') 'Calendario año bisiesto'
 $csrf=Token $r
 $event=@{csrf=$csrf;accion='crear';titulo='Actividad prueba privada';fecha='2028-02-29';hora='09:00';duracion='30'}
 Check ((Req 'pages/agenda-medico.php?fecha=2028-02-29' $sessions.medico $event).StatusCode -eq 302) 'Guardar actividad'
 Check ((Req 'pages/agenda-medico.php?fecha=2028-02-29' $sessions.medico $event).StatusCode -eq 422) 'Rechazar traslape'
 $event.hora='09:30';Check ((Req 'pages/agenda-medico.php?fecha=2028-02-29' $sessions.medico $event).StatusCode -eq 302) 'Permitir horario contiguo'
 Check ((Req 'pages/agenda-medico.php?fecha=2028-02-29' $sessions.medico).Content -match 'Actividad prueba privada') 'Actividad visible a su dueño'
 Check ((Req 'pages/agenda-medico.php?fecha=2028-02-29' $sessions.otro).Content -notmatch 'Actividad prueba privada') 'Agenda privada entre médicos'
 $mid=[int]$t.ids.medico
 $id=& C:\xampp\mysql\bin\mysql.exe -u root -N softwarekush -e "SELECT MIN(id) FROM agenda_medica WHERE medico_id=$mid;"
 $otherToken=Token (Req 'pages/agenda-medico.php' $sessions.otro)
 Check ((Req 'pages/agenda-medico.php' $sessions.otro @{csrf=$otherToken;accion='cancelar';id=$id}).StatusCode -eq 422) 'No alterar actividad ajena'
 Check ((Req 'pages/agenda-medico.php' $sessions.medico @{accion='cancelar';id=$id}).StatusCode -eq 403) 'Agenda exige CSRF'
 Check ((Req 'pages/agenda-medico.php' $sessions.medico @{csrf=$csrf;accion='cancelar';id=$id}).StatusCode -eq 302) 'Cancelar actividad propia'
 $event.hora='09:00';Check ((Req 'pages/agenda-medico.php' $sessions.medico $event).StatusCode -eq 302) 'Horario cancelado queda libre'
 $id=& C:\xampp\mysql\bin\mysql.exe -u root -N softwarekush -e "SELECT MAX(id) FROM agenda_medica WHERE medico_id=$mid;"
 Check ((Req 'pages/agenda-medico.php' $sessions.medico @{csrf=$csrf;accion='completar';id=$id}).StatusCode -eq 302) 'Completar actividad'
 $r=Req 'pages/perfil.php' $sessions.medico;$csrf=Token $r
 Copy-Item -LiteralPath img/default.png -Destination $img
 Set-Content $bad 'Esto no es una imagen'
 $r=Invoke-WebRequest 'http://localhost/softwarekush/pages/perfil.php' -Method Post -Form @{csrf=$csrf;accion='subir';foto=(Get-Item $bad)} -WebSession $sessions.medico -SkipHttpErrorCheck
 Check ($r.StatusCode -eq 422) 'Rechazar archivo que no es imagen'
 $r=Invoke-WebRequest 'http://localhost/softwarekush/pages/perfil.php' -Method Post -Form @{csrf=$csrf;accion='subir';foto=(Get-Item $img);id=$t.ids.otro} -WebSession $sessions.medico -SkipHttpErrorCheck -MaximumRedirection 0 -ErrorAction SilentlyContinue
 Check (($r.StatusCode -eq 302) -and ((Req 'pages/perfil.php' $sessions.medico).Content -match 'Tu foto de perfil se actualizó')) 'Subir foto propia'
 Check ((Req 'pages/foto.php' $sessions.medico).Headers.'Content-Type' -match 'image/png') 'PNG se conserva como PNG'
 Check ((Req 'pages/foto.php' $sessions.otro).Headers.'Content-Type' -match 'image/svg') 'ID manipulado no cambia foto ajena'
 Check ((Req 'config/photos/' $sessions.medico).StatusCode -eq 403) 'Fotos no accesibles por URL directa'
 Check ($inicio.Content -match 'hero-profile--silhouette') 'Inicio usa retrato sin marco circular'
 Check ($inicio.Content.Contains('foto.php?vista=silueta')) 'Foto principal utiliza variante de silueta'
 Check ((Req 'pages/foto.php?vista=silueta&id=1' $sessions.otro).Headers.'Content-Type' -match 'image/svg') 'La variante no permite consultar fotos ajenas'
 $makeAlpha=' $i=imagecreatetruecolor(160,300); imagealphablending($i,false); imagesavealpha($i,true); imagefill($i,0,0,imagecolorallocatealpha($i,0,0,0,127)); imagefilledrectangle($i,40,20,120,290,imagecolorallocatealpha($i,30,120,150,0)); imagepng($i,$argv[1]); $j=imagecreatetruecolor(160,300); imagefill($j,0,0,imagecolorallocate($j,255,255,255)); imagejpeg($j,$argv[2]); '
 & C:\xampp\php\php.exe -r $makeAlpha $alphaImg $jpeg
 if ($LASTEXITCODE -ne 0) { throw 'No se pudieron crear imágenes temporales' }
 $r=Invoke-WebRequest 'http://localhost/softwarekush/pages/perfil.php' -Method Post -Form @{csrf=$csrf;accion='subir';foto=(Get-Item $alphaImg)} -WebSession $sessions.medico -SkipHttpErrorCheck -MaximumRedirection 0 -ErrorAction SilentlyContinue
 Check ($r.StatusCode -eq 302) 'Subir retrato PNG transparente'
 Invoke-WebRequest 'http://localhost/softwarekush/pages/foto.php?vista=silueta' -WebSession $sessions.medico -OutFile $download
 $inspect=' $i=imagecreatefrompng($argv[1]); echo json_encode(["w"=>imagesx($i),"h"=>imagesy($i),"alpha"=>(imagecolorat($i,0,0)>>24)&127]); '
 $info=(& C:\xampp\php\php.exe -r $inspect $download) | ConvertFrom-Json
 Check (($info.w -eq 160) -and ($info.h -eq 300)) 'Retrato conserva proporción sin recorte cuadrado'
 Check ($info.alpha -eq 127) 'Transparencia conservada sin fondo blanco'
 $r=Invoke-WebRequest 'http://localhost/softwarekush/pages/perfil.php' -Method Post -Form @{csrf=$csrf;accion='subir';foto=(Get-Item $jpeg)} -WebSession $sessions.medico -SkipHttpErrorCheck -MaximumRedirection 0 -ErrorAction SilentlyContinue
 Check (($r.StatusCode -eq 302) -and ((Req 'pages/foto.php' $sessions.medico).Headers.'Content-Type' -match 'image/jpeg')) 'JPG continúa siendo compatible'

 Check ((Req 'pages/perfil.php' $sessions.medico @{csrf=$csrf;accion='quitar'}).StatusCode -eq 302) 'Restaurar avatar'
 Check ((Req 'pages/foto.php' $sessions.medico).Headers.'Content-Type' -match 'image/svg') 'Avatar restaurado'
} finally {
 if($t.prefix -notmatch '^mdtest_[a-f0-9]{10}$'){throw 'Prefijo inválido'}
 $p=$t.prefix
 $pictures=& C:\xampp\mysql\bin\mysql.exe -u root -N softwarekush -e "SELECT picture FROM user WHERE nickname LIKE '${p}%';"
 foreach($picture in $pictures){if($picture -match '^perfil/([a-f0-9]{32}\.(?:jpg|png))$'){ $path=Join-Path (Join-Path $PWD 'config/photos') $Matches[1]; if(Test-Path -LiteralPath $path){Remove-Item -LiteralPath $path} }}
 & C:\xampp\mysql\bin\mysql.exe -u root softwarekush -e "DELETE a FROM agenda_medica a JOIN user u ON u.pk_user=a.medico_id WHERE u.nickname LIKE '${p}%'; DELETE ur FROM usuario_roles ur JOIN user u ON u.pk_user=ur.usuario_id WHERE u.nickname LIKE '${p}%'; DELETE FROM user WHERE nickname LIKE '${p}%';"
 foreach($path in @($img,$bad,$alphaImg,$download,$jpeg)){if(Test-Path -LiteralPath $path){Remove-Item -LiteralPath $path}}
}
"Completadas $checks comprobaciones; fixtures eliminados."

