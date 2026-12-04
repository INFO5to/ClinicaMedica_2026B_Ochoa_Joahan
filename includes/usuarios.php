<?php
require_once __DIR__.'/auth.php';
function guardarUsuario(array $actor,array $data): int {
    if (!puede($actor,'usuarios.gestionar')) { throw new DomainException('Acceso denegado.'); }
    $id=filter_var($data['id'] ?? 0,FILTER_VALIDATE_INT);
    if ($id===false || $id<0) { throw new DomainException('Usuario no válido.'); }
    $roles=$data['roles'] ?? [];
    if (!is_array($roles) || !$roles) { throw new DomainException('Selecciona al menos un rol.'); }
    $roles=array_unique(array_map(function($value) {
        $id=filter_var($value,FILTER_VALIDATE_INT);
        if (!$id || $id<1) { throw new DomainException('Rol no válido.'); } return $id;
    },$roles));
    $enabled=isset($data['habilitado']) ? 1 : 0;
    $db=conectar(); $db->begin_transaction();
    try {
        $db->query('SELECT id FROM acceso_bloqueo WHERE id=1 FOR UPDATE');
        // Revalidar al actor dentro del bloqueo: una petición concurrente pudo quitarle el acceso.
        $stmt=$db->prepare("SELECT u.pk_user FROM user u JOIN usuario_roles ur ON ur.usuario_id=u.pk_user JOIN rol_permisos rp ON rp.rol_id=ur.rol_id JOIN permisos p ON p.id=rp.permiso_id WHERE u.pk_user=? AND u.habilitado=1 AND u.activationstatus=1 AND p.codigo='usuarios.gestionar'");
        $stmt->bind_param('i',$actor['pk_user']); $stmt->execute();
        if (!$stmt->get_result()->num_rows) { throw new DomainException('Tu acceso cambió. Vuelve a iniciar sesión.'); }
        $catalog=$db->query('SELECT id,nombre FROM roles')->fetch_all(MYSQLI_ASSOC);
        $allowed=array_column($catalog,'nombre','id');
        foreach ($roles as $role) { if (!isset($allowed[$role])) { throw new DomainException('Rol inexistente.'); } }
        $before=null;
        if ($id) {
            $stmt=$db->prepare('SELECT pk_user,habilitado,activationstatus FROM user WHERE pk_user=? FOR UPDATE');
            $stmt->bind_param('i',$id); $stmt->execute(); $before=$stmt->get_result()->fetch_assoc();
            if (!$before) { throw new DomainException('El usuario no existe.'); }
            $stmt=$db->prepare('SELECT rol_id FROM usuario_roles WHERE usuario_id=?');
            $stmt->bind_param('i',$id); $stmt->execute();
            $before['roles']=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'rol_id');
            $stmt=$db->prepare('UPDATE user SET habilitado=? WHERE pk_user=?');
            $stmt->bind_param('ii',$enabled,$id); $stmt->execute();
            $stmt=$db->prepare('DELETE FROM usuario_roles WHERE usuario_id=?');
            $stmt->bind_param('i',$id); $stmt->execute();
        } else {
            $name=trim($data['username'] ?? ''); $nick=trim($data['nickname'] ?? '');
            $email=trim($data['email'] ?? ''); $password=$data['password'] ?? '';
            if ($name==='' || mb_strlen($name)>100 || !preg_match('/\A[a-zA-Z0-9_.-]{3,40}\z/',$nick)
                || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>100 || strlen($password)<10 || strlen($password)>72) {
                throw new DomainException('Revisa los datos: nickname de 3 a 40 letras/números/puntos/guiones, correo válido y contraseña de 10 a 72 bytes.');
            }
            $hash=password_hash($password,PASSWORD_BCRYPT);
            $stmt=$db->prepare("INSERT INTO user(username,nickname,email,usertype,password,picture,registerdate,activationcode,activationstatus,habilitado) VALUES(?,?,?,'personal',?,'../img/default.png',CURDATE(),'',1,?)");
            $stmt->bind_param('ssssi',$name,$nick,$email,$hash,$enabled); $stmt->execute(); $id=$db->insert_id;
        }
        $stmt=$db->prepare('INSERT INTO usuario_roles(usuario_id,rol_id) VALUES(?,?)');
        foreach ($roles as $role) { $stmt->bind_param('ii',$id,$role); $stmt->execute(); }
        $count=$db->query("SELECT COUNT(DISTINCT u.pk_user) AS total FROM user u JOIN usuario_roles ur ON ur.usuario_id=u.pk_user JOIN roles r ON r.id=ur.rol_id WHERE r.nombre='administrador' AND u.habilitado=1 AND u.activationstatus=1")->fetch_assoc()['total'];
        if (!$count) { throw new DomainException('Debe quedar al menos un administrador habilitado y activado.'); }
        $action=$before ? 'actualizar_acceso' : 'crear_usuario';
        $detail=json_encode(['antes'=>$before,'despues'=>['habilitado'=>$enabled,'roles'=>array_values($roles)]],JSON_UNESCAPED_UNICODE);
        $stmt=$db->prepare('INSERT INTO auditoria(actor_id,usuario_afectado_id,accion,detalle) VALUES(?,?,?,?)');
        $stmt->bind_param('iiss',$actor['pk_user'],$id,$action,$detail); $stmt->execute();
        $db->commit(); return $id;
    } catch (Throwable $e) {
        $db->rollback();
        if ($e instanceof mysqli_sql_exception && $e->getCode()===1062) { throw new DomainException('El nickname o correo ya están registrados.'); }
        throw $e;
    }
}
