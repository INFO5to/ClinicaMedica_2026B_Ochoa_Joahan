<?php
require_once __DIR__.'/../includes/auth.php';
$user=exigirAcceso('auditoria.ver');
$db=conectar();
$rows=$db->query('SELECT a.fecha,a.accion,a.detalle,u.nickname AS actor,t.nickname AS destino FROM auditoria a JOIN user u ON u.pk_user=a.actor_id JOIN user t ON t.pk_user=a.usuario_afectado_id ORDER BY a.id DESC LIMIT 100');
cabecera('Historial de cambios de acceso',$user);
echo '<p>Últimas 100 operaciones. No se registran contraseñas.</p><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Fecha</th><th>Responsable</th><th>Cuenta</th><th>Acción</th><th>Detalle</th></tr></thead><tbody>';
foreach($rows as $r) { echo '<tr><td>'.h($r['fecha']).'</td><td>'.h($r['actor']).'</td><td>'.h($r['destino']).'</td><td>'.h($r['accion']).'</td><td><details><summary>Ver cambio</summary><pre>'.h($r['detalle']).'</pre></details></td></tr>'; }
echo '</tbody></table></div>'; pie();
