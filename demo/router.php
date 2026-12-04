<?php
// Enrutador para `php -S`: solo expone las páginas y los recursos de la aplicación.
// Las reglas .htaccess no se ejecutan con el servidor integrado de PHP.
$project=realpath(__DIR__.'/..');
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?? '/');
if ($path==='/' || $path==='/softwarekush') { header('Location: /softwarekush/'); return true; }
if (!str_starts_with($path,'/softwarekush/')) { http_response_code(404); return true; }
$relative=substr($path,strlen('/softwarekush/'));
if ($relative==='') { $relative='index.php'; }
$php=$relative==='index.php' || (bool)preg_match('~\Apages/[a-z0-9-]+\.php\z~i',$relative);
$asset=(bool)preg_match('~\A(?:css|js|img|icons)/[a-zA-Z0-9_./-]+\.(?:css|js|svg|png|jpe?g|webp|ico|woff2?|ttf)\z~i',$relative);
$file=realpath($project.'/'.$relative);
if ((!$php && !$asset) || !$file || !is_file($file) || !str_starts_with($file,$project.DIRECTORY_SEPARATOR)) {
    http_response_code(404); return true;
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
if ($php) {
    $_SERVER['SCRIPT_NAME']='/softwarekush/'.$relative;
    if (getenv('CLINICA_HTTPS_PROXY')==='1') { $_SERVER['HTTPS']='on'; }
    require $file;
} else {
    $types=['css'=>'text/css','js'=>'text/javascript','svg'=>'image/svg+xml','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','webp'=>'image/webp','woff'=>'font/woff','woff2'=>'font/woff2','ttf'=>'font/ttf','ico'=>'image/x-icon'];
    header('Content-Type: '.$types[strtolower(pathinfo($file,PATHINFO_EXTENSION))]);
    readfile($file);
}
return true;
