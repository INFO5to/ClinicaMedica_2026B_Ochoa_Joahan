<?php
$view = $view ?? 'inicio';
$pageTitle=['inicio'=>'Tu consultorio, al día.','calendario'=>'Mi calendario','agenda'=>'Agenda del día','resumen'=>'Resumen de actividad'][$view];
?>
<?php
require_once __DIR__.'/agenda.php';
$user=exigirMedico();
$tz=new DateTimeZone('America/Mexico_City'); $now=new DateTimeImmutable('now',$tz); $today=$now->format('Y-m-d');
$selected=$_GET['fecha'] ?? $today;
$date=DateTimeImmutable::createFromFormat('!Y-m-d',is_string($selected)?$selected:'',$tz);
if (!$date || $date->format('Y-m-d')!==$selected || $date->format('Y')<2020 || $date->format('Y')>2100) { $date=$now->setTime(0,0); $selected=$today; }
$month=$date->modify('first day of this month')->setTime(0,0); $next=$month->modify('+1 month');
$error=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verificarCsrf();
 try { guardarActividad($user,$_POST); $_SESSION['agenda_aviso']='Agenda actualizada.'; header('Location: agenda-medico.php?fecha='.rawurlencode($selected).'#agenda-dia'); exit; }
 catch(DomainException $e) { $error=$e->getMessage(); http_response_code(422); }
}
$db=conectar(); $from=$month->format('Y-m-d H:i:s'); $until=$next->format('Y-m-d H:i:s');
$stmt=$db->prepare('SELECT id,titulo,inicio,fin,estado FROM agenda_medica WHERE medico_id=? AND inicio<? AND fin>? ORDER BY inicio');
$stmt->bind_param('iss',$user['pk_user'],$until,$from); $stmt->execute(); $events=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$states=['programada'=>0,'completada'=>0,'cancelada'=>0]; $byDay=[]; $week=[0,0,0,0,0,0,0];
$weekStart=$date->modify('monday this week'); $weekEnd=$weekStart->modify('+7 days');
foreach($events as $event) {
 $states[$event['estado']]++;
 $eventStart=new DateTimeImmutable($event['inicio'],$tz); $eventEnd=new DateTimeImmutable($event['fin'],$tz);
 for($day=$eventStart->setTime(0,0);$day<$eventEnd;$day=$day->modify('+1 day')) { $byDay[$day->format('Y-m-d')][]=$event; }
}
// La gráfica incluye la semana completa aunque cruce de mes.
$weekFrom=$weekStart->format('Y-m-d 00:00:00'); $weekTo=$weekEnd->format('Y-m-d 00:00:00');
$stmt=$db->prepare("SELECT WEEKDAY(inicio) AS dia,COUNT(*) AS total FROM agenda_medica WHERE medico_id=? AND inicio>=? AND inicio<? AND estado<>'cancelada' GROUP BY WEEKDAY(inicio)");
$stmt->bind_param('iss',$user['pk_user'],$weekFrom,$weekTo); $stmt->execute();
foreach($stmt->get_result() as $row) { $week[(int)$row['dia']]=(int)$row['total']; }
$time=$now->format('Y-m-d H:i:s');
$stmt=$db->prepare("SELECT titulo,inicio,fin FROM agenda_medica WHERE medico_id=? AND estado='programada' AND fin>? ORDER BY inicio LIMIT 3");
$stmt->bind_param('is',$user['pk_user'],$time); $stmt->execute(); $upcoming=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$months=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$monthLabel=ucfirst($months[(int)$month->format('n')-1]).' '.$month->format('Y');
$total=array_sum($states); $done=$total?round($states['completada']/$total*100):0; $scheduled=$total?round($states['programada']/$total*100):0;
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($pageTitle)?> · Clínica</title><link rel="stylesheet" href="../css/medico.css?v=4"></head>
<body><div class="medical-app view-<?=h($view)?>"><aside class="medical-nav"><a class="medical-logo" href="medico.php" aria-label="Clínica, inicio">+</a><nav aria-label="Navegación médica"><?php foreach ([['inicio','medico.php','Mi consultorio','▦'],['calendario','calendario-medico.php','Calendario','▤'],['agenda','agenda-medico.php','Agenda del día','✓'],['resumen','resumen-medico.php','Resumen de actividad','◴']] as [$key,$url,$label,$symbol]): ?><a class="nav-item <?=$view===$key?'active':''?>" href="<?=h($url)?>?fecha=<?=h($selected)?>" aria-label="<?=h($label)?>" title="<?=h($label)?>" <?=$view===$key?'aria-current="page"':''?>><?=$symbol?><span class="nav-label"><?=h($label)?></span></a><?php endforeach; ?></nav><div class="nav-bottom"><a class="nav-item" href="perfil.php" aria-label="Mi perfil" title="Mi perfil">◎</a><form method="post" action="cerrarsesion.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button class="nav-item logout" aria-label="Cerrar sesión" title="Cerrar sesión">↪</button></form></div></aside>
<main class="medical-main"><?php if ($view!=='inicio'): ?><header class="greeting"><div><p>Hola, <?=h($user['username'])?></p><h1><?=h($pageTitle)?></h1></div><a class="small-avatar" href="perfil.php" aria-label="Editar mi foto"><img src="foto.php?vista=silueta" alt="Tu foto"></a></header><?php endif; ?>
<?php if($error): ?><div class="notice error" role="alert"><?=h($error)?></div><?php endif; ?>
<?php if(isset($_SESSION['agenda_aviso'])): ?><div class="notice" role="status"><?=h($_SESSION['agenda_aviso'])?></div><?php unset($_SESSION['agenda_aviso']); endif; ?>

<?php if ($view==='inicio'): ?>
<?php
$guides=[
    ['Tu consultorio, al día.','Tu agenda, tus actividades y tus próximos pasos, en un mismo lugar. Dale espacio a una jornada más organizada.'],
    ['Hazle espacio a tu próxima actividad.','Pulsa «Agendar actividad», elige fecha, hora y duración, y reserva ese momento en tu agenda personal.'],
    ['Encuentra tu día en el calendario.','Abre Calendario y selecciona una fecha. Los días marcados te ayudan a encontrar tus actividades programadas.'],
    ['Ten claro lo que sigue.','En Agenda del día puedes consultar tus horarios, completar actividades o cancelar las que ya no necesites.'],
    ['Tu avance, de un vistazo.','En Ver resumen puedes revisar tus actividades de la semana y el estado de tu organización durante el mes.'],
    ['Dale tu toque a este espacio.','En Personalizar mi foto puedes cambiar tu retrato. Un PNG transparente permite conservar una silueta sin fondo.'],
];
?>
<section class="medical-hero medical-hero--silhouette medical-hero--guides" aria-label="Tu consultorio y guías de uso">
    <h1 class="medical-sr-only"><?=h($pageTitle)?></h1>
    <a class="hero-profile hero-profile--silhouette" href="perfil.php" title="Cambiar mi foto"><img src="foto.php?vista=silueta" alt="Foto de <?=h($user['username'])?>"><span>Personalizar mi foto ↗</span></a>
    <div class="hero-copy" data-medical-guides>
        <span class="overline">TU ESPACIO, PASO A PASO</span>
        <div class="medical-guide-slides" aria-live="off">
            <?php foreach($guides as $index=>[$heading,$description]): ?>
            <article class="medical-guide-slide" data-guide-slide <?=$index?'hidden':''?> aria-label="Guía <?=$index+1?> de <?=count($guides)?>">
                <h2><?=h($heading)?></h2><p><?=h($description)?></p>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="hero-buttons"><a class="button light" href="agenda-medico.php?fecha=<?=h($selected)?>#nueva-actividad">+ Agendar actividad</a><a class="button ghost" href="resumen-medico.php?fecha=<?=h($selected)?>">Ver resumen</a></div>
        <div class="medical-guide-controls">
            <div class="medical-guide-dots" aria-label="Elegir una guía">
                <?php foreach($guides as $index=>[$heading]): ?><button type="button" class="medical-guide-dot" data-guide-index="<?=$index?>" aria-label="Guía <?=$index+1?>: <?=h($heading)?>" <?=$index===0?'aria-current="true"':''?>></button><?php endforeach; ?>
            </div>
            <button type="button" class="medical-guide-pause" data-guide-pause aria-pressed="false">Pausar guías</button>
        </div>
    </div>
</section>
<script src="../js/medico-guias.js?v=1" defer></script>
<div class="section-intro"><h2>Tu mes en cifras</h2><span><?=h($monthLabel)?></span></div>
<section class="stat-grid" aria-label="Resumen del mes"><article class="stat"><span class="stat-icon cyan">▤</span><div><p>Programadas</p><strong><?=$states['programada']?> <small>actividades</small></strong></div></article><article class="stat"><span class="stat-icon green">✓</span><div><p>Completadas</p><strong><?=$states['completada']?> <small>actividades</small></strong></div></article><article class="stat"><span class="stat-icon purple">◷</span><div><p>Total del mes</p><strong><?=$total?> <small>actividades</small></strong></div></article></section>

<?php elseif ($view==='resumen'): ?>
<form method="get" class="period-filter"><label for="fecha">Semana y mes de referencia</label><input id="fecha" name="fecha" type="date" value="<?=h($selected)?>" required><button class="button primary">Ver resumen</button></form><section class="chart-grid" id="resumen"><article class="panel"><div class="panel-heading"><h2>Actividad semanal</h2><span class="tiny-label">AGENDA</span></div><p class="muted">Semana del <?=$weekStart->format('d/m')?> al <?=$weekEnd->modify('-1 day')->format('d/m')?> · sin cancelaciones</p><div class="bar-chart" aria-label="Actividades por día de la semana">
<?php foreach($week as $i=>$count): ?><div class="bar-column"><strong><?=$count?></strong><div class="bar-track"><span style="height:<?=$count?max(8,round($count/max(1,max($week))*100)):0?>%"></span></div><small><?=['L','M','X','J','V','S','D'][$i]?></small></div><?php endforeach; ?></div></article>
<article class="panel"><div class="panel-heading"><h2>Balance del mes</h2><a href="agenda-medico.php?fecha=<?=h($selected)?>">Ver agenda ↗</a></div><p class="muted">Estado de tus actividades</p><div class="donut" style="--chart:<?= $total ? 'conic-gradient(#65c8d8 0 '.$scheduled.'%,#8c89db '.$scheduled.'% '.($scheduled+$done).'%,#dce3ef '.($scheduled+$done).'% 100%)' : '#e9edf5' ?>"><div><strong><?=$total?></strong><small>en total</small></div></div><ul class="chart-legend"><li><i class="dot cyan"></i>Programadas <b><?=$states['programada']?></b></li><li><i class="dot purple"></i>Completadas <b><?=$states['completada']?></b></li><li><i class="dot gray"></i>Canceladas <b><?=$states['cancelada']?></b></li></ul></article></section>

<?php elseif ($view==='agenda'): ?>
<form method="get" class="period-filter"><label for="fecha">Consultar otro día</label><input id="fecha" name="fecha" type="date" value="<?=h($selected)?>" required><button class="button primary">Ver día</button><a href="calendario-medico.php?fecha=<?=h($selected)?>">Abrir calendario ↗</a></form><section class="panel daily" id="agenda-dia"><div class="panel-heading"><div><span class="overline">MI AGENDA</span><h2><?=$date->format('d')?> de <?=h($months[(int)$date->format('n')-1])?> de <?=$date->format('Y')?></h2></div><a href="?fecha=<?=h($today)?>#agenda-dia">Hoy ↗</a></div>
<?php if(empty($byDay[$selected])): ?><div class="empty-state"><span>▤</span><h3>Un espacio libre en tu agenda</h3><p>No tienes actividades para este día. Selecciona otra fecha o agrega una nueva.</p></div><?php endif; ?>
<?php foreach($byDay[$selected] ?? [] as $event): ?><article class="event-row"><div class="event-time"><?=h(substr($event['inicio'],11,5))?><small>a <?=h(substr($event['fin'],11,5))?></small></div><div class="event-info"><h3><?=h($event['titulo'])?></h3><span class="event-status <?=h($event['estado'])?>"><?=h(ucfirst($event['estado']))?></span></div><?php if($event['estado']==='programada'): ?><form method="post" class="event-actions"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="id" value="<?=$event['id']?>"><button name="accion" value="completar" class="text-button">Completar</button><button name="accion" value="cancelar" class="text-button danger">Cancelar</button></form><?php endif; ?></article><?php endforeach; ?></section>
<section class="panel" id="nueva-actividad"><div class="panel-heading"><h2>Agendar una actividad</h2><span class="tiny-label">PERSONAL</span></div><p class="muted">Organiza tu jornada. Estas actividades aún no están vinculadas a un expediente de paciente.</p><form method="post" class="agenda-form"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="accion" value="crear"><label class="full">Actividad<input name="titulo" maxlength="100" placeholder="Ej. Bloque de consulta o reunión de equipo" required></label><label>Fecha<input type="date" name="fecha" min="2020-01-01" max="2100-12-31" value="<?=h($selected)?>" required></label><label>Hora<input type="time" name="hora" value="09:00" required></label><label>Duración (minutos)<input type="number" name="duracion" min="5" max="480" value="30" required></label><div class="full"><button class="button primary">Guardar en mi agenda</button></div></form></section>

<?php else: ?>
<p class="page-description">Selecciona una fecha para abrir su agenda. Los puntos indican días con actividad.</p><?php require __DIR__."/medico/calendario.php"; ?>
<?php endif; ?>
<footer class="medical-footer">Clínica · Consultas externas / Espacio médico</footer></main><aside class="medical-right"><header class="right-heading"><h2>Tu próxima jornada</h2><span class="status-light" title="Agenda personal"></span></header><?php if($view==="inicio") { require __DIR__."/medico/calendario.php"; } ?><section class="panel upcoming"><div class="panel-heading"><h2>Próximas actividades</h2></div><?php if(!$upcoming): ?><p class="muted">Tu agenda está libre. Agrega tu primera actividad para verla aquí.</p><?php endif; ?><?php foreach($upcoming as $event): ?><a class="upcoming-item" href="agenda-medico.php?fecha=<?=h(substr($event['inicio'],0,10))?>#agenda-dia"><span class="upcoming-icon">▤</span><div><strong><?=h($event['titulo'])?></strong><small><?=date('d/m/Y · H:i',strtotime($event['inicio']))?></small></div><span>›</span></a><?php endforeach; ?><a class="all-events" href="agenda-medico.php?fecha=<?=h($selected)?>">Ver día seleccionado →</a></section>
<?php if($view!=="inicio"): ?><section class="profile-panel"><img src="foto.php?vista=silueta" alt="Tu foto"><div><span class="overline">MI PERFIL</span><h2><?=h($user['username'])?></h2><p>Médico · Consultas externas</p><a href="perfil.php">Editar mi foto ↗</a></div></section><p class="right-note">Tu calendario es personal.<br>Solo tú administras estas actividades.</p>
<?php endif; ?></aside></div></body></html>

