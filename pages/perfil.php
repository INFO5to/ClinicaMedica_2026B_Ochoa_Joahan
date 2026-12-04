<?php
require_once __DIR__.'/../includes/perfil-personal.php';
$user=exigirPerfilPersonal(); $error=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verificarCsrf(); $newPath=null;
    try {
        $picture='../img/default.png';
        if (($_POST['accion'] ?? '')==='subir') {
            $file=$_FILES['foto'] ?? null;
            if (!$file || $file['error']!==UPLOAD_ERR_OK || $file['size']>2*1024*1024) { throw new DomainException('Selecciona una foto de hasta 2 MB.'); }
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $size=@getimagesize($file['tmp_name']);
            if (!in_array($mime,['image/jpeg','image/png','image/webp'],true) || !$size || $size[0]>6000 || $size[1]>6000 || $size[0]*$size[1]>16000000) { throw new DomainException('Usa una imagen JPG, PNG o WebP de hasta 16 megapíxeles y 6000 píxeles por lado.'); }
            $source=@imagecreatefromstring(file_get_contents($file['tmp_name']));
            if (!$source) { throw new DomainException('No se pudo leer la imagen.'); }
            $ratio=min(1,1024/max($size[0],$size[1]));
            $width=max(1,(int)round($size[0]*$ratio)); $height=max(1,(int)round($size[1]*$ratio));
            $canvas=imagecreatetruecolor($width,$height);
            $transparent=$mime!=='image/jpeg';
            if ($transparent) {
                imagealphablending($canvas,false); imagesavealpha($canvas,true);
                imagefill($canvas,0,0,imagecolorallocatealpha($canvas,0,0,0,127));
            } else { imagefill($canvas,0,0,imagecolorallocate($canvas,255,255,255)); }
            imagecopyresampled($canvas,$source,0,0,0,0,$width,$height,$size[0],$size[1]);
            $folder=__DIR__.'/../config/photos';
            if (!is_dir($folder) && !mkdir($folder,0700,true)) { throw new RuntimeException('No se pudo crear la carpeta de fotos.'); }
            $filename=bin2hex(random_bytes(16)).($transparent?'.png':'.jpg'); $newPath=$folder.'/'.$filename;
            if (!($transparent ? imagepng($canvas,$newPath,6) : imagejpeg($canvas,$newPath,88))) { throw new RuntimeException('No se pudo guardar la foto.'); }
            imagedestroy($source); imagedestroy($canvas); $picture='perfil/'.$filename;
        } elseif (($_POST['accion'] ?? '')!=='quitar') { throw new DomainException('Acción no válida.'); }
        $db=conectar(); $stmt=$db->prepare('UPDATE user SET picture=? WHERE pk_user=?');
        $stmt->bind_param('si',$picture,$user['pk_user']); $stmt->execute();
        $old=imagenPersonal($user);
        if (str_starts_with($user['picture'],'perfil/') && is_file($old) && $old!==$newPath && basename($old)!=='avatar-default.svg') { unlink($old); }
        $_SESSION['perfil_aviso']='Tu foto de perfil se actualizó.';
        header('Location: perfil.php'); exit;
    } catch (Throwable $e) {
        if ($newPath && is_file($newPath)) { unlink($newPath); }
        if (!($e instanceof DomainException)) { error_log((string)$e); }
        $error=$e instanceof DomainException ? $e->getMessage() : 'No se pudo guardar la foto. Inténtalo de nuevo.';
        http_response_code(422);
    }
}
cabecera('Mi perfil',$user);
if($error) { echo '<div class="alert alert-danger">'.h($error).'</div>'; }
if(isset($_SESSION['perfil_aviso'])) { echo '<div class="alert alert-success">'.h($_SESSION['perfil_aviso']).'</div>'; unset($_SESSION['perfil_aviso']); }
?>
<section class="card p-4" style="max-width:760px"><div class="d-flex flex-wrap gap-4 align-items-center"><img src="foto.php?vista=silueta" alt="Tu foto de perfil" width="144" height="180" style="object-fit:contain;object-position:center bottom"><div><h2 class="h4"><?=h($user['username'])?></h2><p class="text-muted mb-0">@<?=h($user['nickname'])?></p></div></div>
<hr><h3 class="h5">Elige cómo quieres aparecer</h3><p>Solo modificas tu propia foto. Se conserva la proporción de tu imagen, sin recortarla al centro. Para una silueta sin fondo, utiliza un PNG transparente.</p>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="accion" value="subir"><label for="foto" class="form-label">Fotografía (JPG, PNG o WebP · máximo 2 MB)</label><input class="form-control mb-3" id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required><button class="btn btn-primary">Guardar mi foto</button></form>
<form method="post" class="mt-3"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button class="btn btn-outline-secondary" name="accion" value="quitar">Usar avatar predeterminado</button></form></section>
<?php pie(); ?>
