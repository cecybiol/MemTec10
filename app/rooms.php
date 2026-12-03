<?php
$roomId=max(0,(int)($_GET['view']??0));
if ($roomId) {
 $room=query('SELECT * FROM rooms WHERE id=?',[$roomId])->fetch();
 if (!$room) { http_response_code(404); echo '<div class="notice error">Sala inexistente.</div>'; return; }
 ?>
 <?php if(admin()): ?><a class="button" href="index.php?page=credentials&amp;room=<?= (int)$roomId ?>">Contraseñas</a><?php endif; ?>
<a class="back" href="index.php?page=rooms">← Todas las salas</a>
 <section class="card"><h2><?=e($room['name'])?></h2><p><?=nl2br(e($room['description']))?></p><p>Responsable: <?=e($room['responsible']?:'Sin registrar')?></p>
 <?php if(canEdit()):?><p><a href="index.php?page=rooms&edit=<?=$roomId?>">Editar sala</a> · <a class="button" href="index.php?page=equipment&edit=0&room=<?=$roomId?>">+ Registrar equipo en esta sala</a></p><?php endif;?></section>
 <section class="card"><h2>Inventario por tipo</h2><?php
 $groups=query('SELECT type,COUNT(*) total FROM equipment WHERE room_id=? GROUP BY type ORDER BY type',[$roomId])->fetchAll();
 foreach($groups as $g):?><p><a href="index.php?<?=e(http_build_query(['page'=>'equipment','room'=>$roomId,'type'=>$g['type']]))?>"><?=e($g['type'])?>: <?=$g['total']?></a></p><?php endforeach;
 if(!$groups) echo '<p>Esta sala todavía no tiene equipos asignados.</p>'; ?>
 <a class="button secondary" href="index.php?page=equipment&room=<?=$roomId?>">Ver todos los equipos de esta sala</a></section>
 <?php return;
}
?>
<div class="toolbar"><p>Elegí una sala para consultar su inventario o cargar equipos.</p><?php if(canEdit()):?><a class="button" href="index.php?page=rooms&edit=0">+ Registrar sala / espacio</a><?php endif;?></div>
<div class="guide-grid"><?php foreach(query('SELECT r.*,COUNT(e.id) total FROM rooms r LEFT JOIN equipment e ON e.room_id=r.id GROUP BY r.id,r.name,r.description,r.responsible ORDER BY r.name') as $room):?>
<article class="card"><span class="eyebrow">SALA / ESPACIO</span><h2><a href="index.php?page=rooms&view=<?=$room['id']?>"><?=e($room['name'])?></a></h2><p><?=e($room['responsible'])?></p><p><strong><?=$room['total']?></strong> equipos asignados</p><a class="button secondary" href="index.php?page=rooms&view=<?=$room['id']?>">Abrir inventario →</a></article>
<?php endforeach;?></div>
