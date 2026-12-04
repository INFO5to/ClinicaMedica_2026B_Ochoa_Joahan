<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../includes/bootstrap.php';
date_default_timezone_set('America/Mexico_City');
$db=conectar();
// Nunca reemplazar una instalación existente, ni importar un respaldo de usuarios reales.
if ($db->query('SHOW TABLES')->num_rows) {
    fwrite(STDERR,"La base debe estar vacía. No se modificó su contenido.\n"); exit(1);
}
$password=getenv('CLINICA_DEMO_PASSWORD') ?: bin2hex(random_bytes(12));
if (strlen($password)<12 || strlen($password)>72) { throw new RuntimeException('Usa una contraseña de demostración de 12 a 72 bytes.'); }
foreach (['schema.sql','seed_roles.sql'] as $name) {
    $db->multi_query(file_get_contents(__DIR__.'/../database/'.$name));
    do { if ($result=$db->store_result()) { $result->free(); } }
    while ($db->more_results() && $db->next_result());
}
$hash=password_hash($password,PASSWORD_BCRYPT);
foreach ([['MaestroDemo','Docente de demostración',['administrador','medico']],['MedicoDemo','Médico de demostración',['medico']],['RecepcionDemo','Recepción de demostración',['recepcion']]] as [$nickname,$name,$roles]) {
    $email=strtolower($nickname).'@example.invalid';
    $stmt=$db->prepare("INSERT INTO user(username,nickname,email,usertype,password,picture,registerdate,activationcode,activationstatus,habilitado) VALUES(?,?,?,'demo',?,'../img/default.png',CURDATE(),'',1,1)");
    $stmt->bind_param('ssss',$name,$nickname,$email,$hash); $stmt->execute(); $id=$db->insert_id;
    $stmt=$db->prepare('INSERT INTO usuario_roles(usuario_id,rol_id) SELECT ?,id FROM roles WHERE nombre=?');
    foreach ($roles as $role) { $stmt->bind_param('is',$id,$role); $stmt->execute(); }
    if (in_array('medico',$roles,true)) {
        foreach ([['Organizar la jornada',1,'09:00','09:30'],['Reunión de equipo',2,'10:00','10:45'],['Revisar actividades personales',3,'11:00','11:30']] as [$title,$days,$start,$end]) {
            $date=date('Y-m-d',strtotime('+'.$days.' days')); $from=$date.' '.$start.':00'; $until=$date.' '.$end.':00';
            $stmt=$db->prepare('INSERT INTO agenda_medica(medico_id,titulo,inicio,fin) VALUES(?,?,?,?)');
            $stmt->bind_param('isss',$id,$title,$from,$until); $stmt->execute();
        }
    }
}
echo "Demostración instalada con datos ficticios.\nUsuarios: MaestroDemo / MedicoDemo / RecepcionDemo\nContraseña de demostración: ".$password."\nGuarda la contraseña fuera del repositorio.\n";
