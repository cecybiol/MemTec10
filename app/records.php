<?php
require_once __DIR__.'/equipment-views.php';
$roomFilter=max(0,(int)($_GET['room']??0));$eqFilter=max(0,(int)($_GET['equipment']??0));
$q=trim((string)($_GET['q']??''));$statusFilter=(string)($_GET['state']??'');
$perEquipment=$page!=='interfaces';$opts=$page==='diagnostics'?['Abierto','En proceso','Resuelto']:($page==='maintenance'?['Programado','En curso','Realizado','Anulado']:[]);
$where=[];$params=[];
if($roomFilter){$where[]='e.room_id=?';$params[]=$roomFilter;}
if($eqFilter){$where[]='e.id=?';$params[]=$eqFilter;}
if($q!==''){
 $field=match($page){'components'=>'description','software'=>'name','diagnostics'=>'program_name','maintenance'=>'description',default=>'hostname'};
 $where[]='(e.code LIKE ? OR e.location LIKE ? OR EXISTS(SELECT 1 FROM '.$page.' x WHERE x.equipment_id=e.id AND x.'.$field.' LIKE ?))';
 $params=array_merge($params,array_fill(0,3,'%'.$q.'%'));
}
if(in_array($statusFilter,$opts,true)){
 $condition=$page==='maintenance'?($statusFilter==='Anulado'?'x.cancelled=1':'x.cancelled=0 AND x.stage=?'):'x.status=?';
 $where[]='EXISTS(SELECT 1 FROM '.$page.' x WHERE x.equipment_id=e.id AND '.$condition.')';
 if($statusFilter!=='Anulado')$params[]=$statusFilter;
}
$whereSql=$where?' WHERE '.implode(' AND ',$where):'';
$from=$perEquipment?'equipment e':'interfaces t JOIN equipment e ON e.id=t.equipment_id';
$count=(int)query('SELECT COUNT(*) FROM '.$from.$whereSql,$params)->fetchColumn();
$pages=max(1,(int)ceil($count/20));$n=min($pages,max(1,(int)($_GET['p']??1)));$offset=($n-1)*20;
$rows=query('SELECT '.($perEquipment?'e.*':'t.*,e.code,e.location').' FROM '.$from.$whereSql.' ORDER BY e.location,e.code LIMIT 20 OFFSET '.$offset,$params)->fetchAll();
$byEq=[];$columns=[];
if($perEquipment&&$rows){
 $ids=array_column($rows,'id');$order=$page==='diagnostics'?'diagnosed_on DESC,id DESC':'id DESC';
 foreach(query('SELECT * FROM '.$page.' WHERE equipment_id IN('.implode(',',array_fill(0,count($ids),'?')).') ORDER BY '.$order,$ids) as $r)$byEq[$r['equipment_id']][]=$r;
}
if($page==='diagnostics'){
 // Las columnas son estables entre las páginas de los mismos filtros.
 $tools=query('SELECT d.program_name,d.tests,d.symptom FROM diagnostics d JOIN equipment e ON e.id=d.equipment_id'.$whereSql,$params)->fetchAll();
 $columns=diagnosticColumns($tools);
}elseif($page==='components')$columns=hardwareColumns();
elseif($page==='software')$columns=['S.O.','Oficina','Programación','Sistema','Navegación','Específicos'];
?>
<div class="toolbar"><form method="get" class="search record-filters"><input type="hidden" name="page" value="<?=e($page)?>">
<label>Buscar<input name="q" value="<?=e($q)?>" placeholder="Equipo o contenido"></label>
<label>Sala<select name="room"><option value="">Todas las salas</option><?php foreach(query('SELECT id,name FROM rooms ORDER BY name') as $r):?><option value="<?=$r['id']?>" <?=$roomFilter===(int)$r['id']?'selected':''?>><?=e($r['name'])?></option><?php endforeach;?></select></label>
<label>Equipo<select name="equipment"><option value="">Todos los equipos</option><?php foreach(query('SELECT id,code FROM equipment'.($roomFilter?' WHERE room_id=?':'').' ORDER BY code',$roomFilter?[$roomFilter]:[]) as $r):?><option value="<?=$r['id']?>" <?=$eqFilter===(int)$r['id']?'selected':''?>><?=e($r['code'])?></option><?php endforeach;?></select></label>
<?php if($opts):?><label>Estado<select name="state"><option value="">Todos</option><?php foreach($opts as $opt):?><option <?=$statusFilter===$opt?'selected':''?>><?=e($opt)?></option><?php endforeach;?></select></label><?php endif;?><button class="secondary">Filtrar</button></form>
<?php if(canEdit()):?><a class="button" href="index.php?page=<?=e($page)?>&edit=0<?=$eqFilter?'&equipment='.$eqFilter:''?><?=$page==='maintenance'?'&stage=Programado':''?>">+ <?=e($page==='diagnostics'?'Registrar prueba':($page==='maintenance'?'Registrar / programar':'Agregar'))?></a><?php endif;?></div>
<?php if($statusFilter!==''&&in_array($statusFilter,$opts,true)):?><p class="notice">Se muestran los equipos que tienen al menos un registro en estado <?=e($statusFilter)?>. Cada ficha conserva el resto de su historial.</p><?php endif;?>
<?php if($page==='maintenance'):?>
<div class="section-heading"><div><h2>Una ficha de mantenimiento por equipo</h2><p class="section-caption"><?=$count?> equipos · trabajos realizados y programados reunidos en la ficha de cada unidad.</p></div></div>
<div class="maintenance-grid"><?php foreach($rows as $r)renderMaintenanceCard($r,$byEq[$r['id']]??[]);?></div>
<?php else:?>
<section class="card section-table"><div class="section-heading"><div><h2><?=e($perEquipment?'Una fila por equipo':$title)?></h2><p class="section-caption"><?=$count?> <?=$perEquipment?'equipos':'registros'?> · <?=e($page==='diagnostics'?'Cada columna corresponde a una herramienta. Se muestra la última ejecución; la ficha conserva todos los resultados.':'Información resumida. Abrí la vista detallada para consultar especificaciones, historial y fuentes.')?></p></div></div>
<?php if($perEquipment):?>
<p class="matrix-hint">↔ Desplazá la tabla para ver todas las columnas. El equipo y el acceso al detalle permanecen visibles.</p>
<div class="table-wrap inventory-matrix <?=$page==='diagnostics'?'diagnostic-matrix':''?>" role="region" aria-label="<?=e($title)?> por equipo" tabindex="0"><table><thead><tr><th scope="col">Equipo / sala</th><?php foreach($columns as $column):?><th scope="col"><?=e($column)?></th><?php endforeach;?><th scope="col" class="matrix-action">Vista detallada</th></tr></thead><tbody>
<?php foreach($rows as $r):$url=equipmentSectionUrl((int)$r['id'],$page);?><tr class="equipment-summary" data-equipment-id="<?=$r['id']?>"><th scope="row"><a class="code-link" href="<?=e($url)?>"><?=e($r['code'])?></a><small class="cell-secondary"><?=e($r['location'])?></small><small class="cell-secondary"><?=e($r['type'])?></small></th>
<?php foreach($columns as $column):?><td><?php
 $items=[];
 foreach($byEq[$r['id']]??[] as $item){
  $group=$page==='components'?hwGroup($item['category']):($page==='software'?swGroup($item):diagnosticColumn($item));
  if($group!==$column||($page==='components'&&!empty($item['removed_on'])))continue;
  $items[]=$item;
 }
 if($page==='diagnostics')renderDiagnosticCell($items,(int)$r['id']);
 else{
  $values=array_values(array_unique(array_map(fn($item)=>$page==='components'?$item['description']:trim($item['name'].' '.$item['version']),$items)));
  if(!$values)echo '<span class="muted">Sin relevar</span>';
  foreach(array_slice($values,0,2) as $value)echo '<div class="matrix-item">'.e(summaryText($value,140)).'</div>';
  if(count($values)>2)echo '<a class="cell-history" href="'.e($url).'">+'.(count($values)-2).' más en la ficha</a>';
 }
?></td><?php endforeach;?><td class="matrix-action"><a class="button secondary small" href="<?=e($url)?>">Ver detalle →</a></td></tr><?php endforeach;?></tbody></table></div>
<?php else:renderRecordTable($page,$rows,true);endif;?></section>
<?php endif;if(!$rows):?><p class="notice">No hay equipos o registros para estos filtros.</p><?php endif;?>
<div class="pagination"><span>Página <?=$n?> de <?=$pages?> · <?=$count?> <?=$perEquipment?'equipos':'registros'?></span><div><?php foreach([-1=>'← Anterior',1=>'Siguiente →'] as $delta=>$label){$target=$n+$delta;if($target>=1&&$target<=$pages)echo '<a class="button secondary" href="index.php?'.e(http_build_query(['page'=>$page,'room'=>$roomFilter,'equipment'=>$eqFilter,'q'=>$q,'state'=>$statusFilter,'p'=>$target])).'">'.$label.'</a>';}?></div></div>
