<?php
require_once __DIR__.'/perfil-personal.php';
function exigirMedico(): array {
    $user=exigirAcceso('citas.propias');
    if (!in_array('medico',$user['roles'],true)) { http_response_code(403); mostrarMensaje('Esta agenda pertenece al equipo médico.'); exit; }
    return $user;
}
function guardarActividad(array $user,array $data): void {
    $db=conectar(); $db->begin_transaction();
    try {
        $stmt=$db->prepare('SELECT pk_user FROM user WHERE pk_user=? FOR UPDATE');
        $stmt->bind_param('i',$user['pk_user']); $stmt->execute(); $stmt->get_result();
        if (($data['accion'] ?? '')==='crear') {
            $title=trim($data['titulo'] ?? '');
            $raw=($data['fecha'] ?? '').' '.($data['hora'] ?? '');
            $start=DateTimeImmutable::createFromFormat('!Y-m-d H:i',$raw,new DateTimeZone('America/Mexico_City'));
            $duration=filter_var($data['duracion'] ?? '',FILTER_VALIDATE_INT);
            if (!$start || $start->format('Y-m-d H:i')!==$raw || $start->format('Y')<2020 || $start->format('Y')>2100 || !$duration || $duration<5 || $duration>480 || $title==='' || mb_strlen($title)>100) { throw new DomainException('Indica un título, una fecha válida y una duración de 5 a 480 minutos.'); }
            $inicio=$start->format('Y-m-d H:i:s'); $fin=$start->modify('+'.$duration.' minutes')->format('Y-m-d H:i:s');
            $stmt=$db->prepare("SELECT id FROM agenda_medica WHERE medico_id=? AND estado<>'cancelada' AND inicio<? AND fin>? LIMIT 1");
            $stmt->bind_param('iss',$user['pk_user'],$fin,$inicio); $stmt->execute();
            if ($stmt->get_result()->num_rows) { throw new DomainException('Ya tienes una actividad en ese horario. Elige otra hora.'); }
            $stmt=$db->prepare('INSERT INTO agenda_medica(medico_id,titulo,inicio,fin) VALUES(?,?,?,?)');
            $stmt->bind_param('isss',$user['pk_user'],$title,$inicio,$fin); $stmt->execute();
        } else {
            $id=filter_var($data['id'] ?? '',FILTER_VALIDATE_INT);
            $status=['completar'=>'completada','cancelar'=>'cancelada'][$data['accion'] ?? ''] ?? null;
            if (!$id || !$status) { throw new DomainException('Acción no válida.'); }
            $stmt=$db->prepare("UPDATE agenda_medica SET estado=? WHERE id=? AND medico_id=? AND estado='programada'");
            $stmt->bind_param('sii',$status,$id,$user['pk_user']); $stmt->execute();
            if (!$stmt->affected_rows) { throw new DomainException('La actividad no está disponible para este cambio.'); }
        }
        $db->commit();
    } catch(Throwable $e) { $db->rollback(); throw $e; }
}
