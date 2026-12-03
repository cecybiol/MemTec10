<?php
$isChild=in_array($page,$childTables,true);
$columns=[
 'equipment'=>['code'=>'Código','type'=>'Tipo','brand'=>'Marca','model'=>'Modelo','location'=>'Ubicación','status'=>'Estado'],
 'components'=>['code'=>'Equipo','category'=>'Componente','description'=>'Descripción','serial'=>'Serie','removed_on'=>'Retirado'],
 'software'=>['code'=>'Equipo','name'=>'Programa','version'=>'Versión','category'=>'Categoría','license'=>'Licencia'],
 'interfaces'=>['code'=>'Equipo','name'=>'Interfaz','hostname'=>'Host','ip'=>'IP','mac'=>'MAC','allocation'=>'Asignación'],
 'maintenance'=>['code'=>'Equipo','performed_on'=>'Fecha','scope'=>'Área','kind'=>'Tipo','description'=>'Trabajo','next_due'=>'Próxima fecha','cancelled'=>'Anulado'],
 'diagnostics'=>['code'=>'Equipo','diagnosed_on'=>'Fecha','symptom'=>'Síntoma','priority'=>'Prioridad','status'=>'Estado'],
 'users'=>['name'=>'Nombre','username'=>'Usuario','role'=>'Perfil','active'=>'Habilitado'],
 'audit'=>['created_at'=>'Fecha','actor'=>'Usuario','action'=>'Acción','entity'=>'Sección','entity_id'=>'Registro','detail'=>'Detalle'],
 'guides'=>['title'=>'Título','category'=>'Categoría','body'=>'Contenido'],
 'downloads'=>['name'=>'Nombre','category'=>'Categoría','os'=>'Sistema','description'=>'Descripción']
][$page];
$q=trim((string)($_GET['q']??'')); $filter=(string)($_GET['status']??'');
$from=$page.' t';$select='t.*';
if($isChild) { $from.=' JOIN equipment e ON e.id=t.equipment_id';$select.=',e.code'; }
if($page==='audit') { $from.=' LEFT JOIN users u ON u.id=t.user_id';$select.=',u.name actor'; }
$searchCols=array_keys($columns);$searchCols=array_map(fn($k)=>$k==='code'&&$isChild?'e.code':($k==='actor'?'u.name':'t.'.$k),$searchCols);
$where=[];$params=[];
$roomFilter=max(0,(int)($_GET['room']??0)); $typeFilter=(string)($_GET['type']??'');
if($page==='equipment' && $roomFilter) { $where[]='t.room_id=?';$params[]=$roomFilter; }
if($page==='equipment' && in_array($typeFilter,$catalog['equipment']['fields']['type'][1],true)) { $where[]='t.type=?';$params[]=$typeFilter; }

if($q!=='') { $where[]='('.implode(' OR ',array_map(fn($k)=>$k.' LIKE ?',$searchCols)).')';foreach($searchCols as $_) $params[]='%'.$q.'%'; }
if($filter && $page==='equipment' && in_array($filter,$catalog['equipment']['fields']['status'][1],true)) {$where[]='t.status=?';$params[]=$filter;}
$whereSql=$where?' WHERE '.implode(' AND ',$where):'';
$count=(int)query('SELECT COUNT(*) FROM '.$from.$whereSql,$params)->fetchColumn();
$n=max(1,(int)($_GET['p']??1));$pages=max(1,(int)ceil($count/20));$n=min($n,$pages);$offset=($n-1)*20;
$rows=query('SELECT '.$select.' FROM '.$from.$whereSql.' ORDER BY t.id DESC LIMIT 20 OFFSET '.$offset,$params)->fetchAll();
$canAdd=canEdit() && $page!=='audit' && (!in_array($page,['users','guides','downloads'],true)||admin());
?>
<div class="toolbar"><form method="get" class="search"><input type="hidden" name="page" value="<?=e($page)?>"><label class="sr-only" for="search">Buscar en <?=e($title)?></label><input id="search" name="q" placeholder="Buscar en <?=e(mb_strtolower($title))?>…" value="<?=e($q)?>"><?php if($page==='equipment'):?><label class="sr-only" for="room">Sala / espacio</label><select id="room" name="room"><option value="">Todas las salas</option><?php foreach(query('SELECT id,name FROM rooms ORDER BY name') as $room) echo '<option value="'.$room['id'].'" '.($roomFilter===$room['id']?'selected':'').'>'.e($room['name']).'</option>';?></select><label class="sr-only" for="type">Tipo</label><select id="type" name="type"><option value="">Todos los tipos</option><?php foreach($catalog['equipment']['fields']['type'][1] as $type) echo '<option '.($typeFilter===$type?'selected':'').'>'.e($type).'</option>';?></select><label class="sr-only" for="status">Estado</label><select id="status" name="status"><option value="">Todos los estados</option><?php foreach($catalog['equipment']['fields']['status'][1] as $s) echo '<option '.($filter===$s?'selected':'').'>'.e($s).'</option>';?></select><?php endif;?><button class="secondary">Buscar</button></form><?php if($canAdd):?><a class="button" href="index.php?page=<?=e($page)?>&edit=0<?=$page==='equipment'?'&room='.$roomFilter:''?>">+ Registrar <?=e($catalog[$page]['singular'])?></a><?php endif;?></div>
<?php if($page==='downloads') echo '<div class="resource-links"><a class="button" target="_blank" rel="noopener" href="'.e(externalResource('nas_base_url')).'">Abrir carpeta de descargas ↗</a><a class="button secondary" target="_blank" rel="noopener" href="'.e(externalResource('nas_management_url')).'">Gestión del NAS ↗</a></div>';
if($page==='guides') echo '<p class="muted">Documentación compartida del taller. Los administradores pueden incorporar y actualizar procedimientos.</p>';
if(in_array($page,['guides','downloads'],true)): ?>
<div class="guide-grid"><?php foreach($rows as $r):?><article class="card"><span class="eyebrow"><?=e($r['category'])?></span><h2><?=e($r['title']??$r['name'])?></h2><?php if($page==='guides'):?><details><summary>Leer procedimiento</summary><div class="procedure"><?=nl2br(e($r['body']))?></div></details><small class="muted">Actualizado: <?=e($r['updated_at'])?></small><?php else:?><p><?=e($r['description'])?></p><p class="mono"><?=e($r['version'])?> · <?=e($r['os'])?></p><p class="muted">Licencia: <?=e($r['license']?:'Por verificar')?></p><?php $url=nasUrl($r['relative_path']);if($url):?><a class="button secondary" href="<?=e($url)?>" target="_blank" rel="noopener">Abrir en NAS ↗</a><?php else:?><span class="badge">Conexión pendiente</span><?php endif; if($r['sha256']):?><details><summary>Ver SHA-256</summary><code class="hash"><?=e($r['sha256'])?></code></details><?php endif;endif; if(admin()):?><p><a href="index.php?page=<?=e($page)?>&edit=<?=$r['id']?>">Editar recurso →</a></p><?php endif;?></article><?php endforeach;?></div>
<?php else:?>
<section class="card table-card"><div class="section-heading"><h2><?=e($title)?></h2><span class="muted mono"><?=$count?> REGISTROS</span></div><div class="table-wrap"><table><thead><tr><?php foreach($columns as $label) echo '<th>'.e($label).'</th>';?><th>Acciones</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><?php foreach($columns as $key=>$label):$value=$r[$key]??'';if(in_array($key,['active','cancelled'],true))$value=$value?'Sí':'No';?><td><?php if(in_array($key,['status','priority'],true)):?><span class="badge <?=$value==='Operativo'||$value==='Resuelto'?'success':($value==='Crítica'||$value==='Fuera de servicio'?'danger':'')?>"><?=e($value)?></span><?php elseif($key==='code'):?><a class="code-link" href="index.php?page=equipment&view=<?=$isChild?$r['equipment_id']:$r['id']?>"><?=e($value)?></a><?php else:?><?=e(mb_strimwidth((string)$value,0,95,'…'))?><?php endif;?></td><?php endforeach;?><td class="row-actions"><?php if($page==='equipment' || $isChild):?><a href="index.php?page=equipment&view=<?=$isChild?$r['equipment_id']:$r['id']?>">Ficha ↗</a><?php endif;if($canAdd && !in_array($page,['maintenance','diagnostics'],true)):?><a href="index.php?page=<?=e($page)?>&edit=<?=$r['id']?>">Editar</a><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section>
<?php endif;if(!$rows):?><div class="empty card"><h2>No hay registros para mostrar</h2><p><?=$q?'Probá otra búsqueda o quitá los filtros.':'Comenzá registrando '.e($catalog[$page]['singular']??'una actividad').'.'?></p></div><?php endif;?>
<div class="pagination"><span><?=$count?> registros · Página <?=$n?> de <?=$pages?></span><div><?php foreach([-1=>'← Anterior',1=>'Siguiente →'] as $delta=>$label){$target=$n+$delta;if($target>=1 && $target<=$pages) echo '<a class="button secondary" href="index.php?'.e(http_build_query(['page'=>$page,'q'=>$q,'status'=>$filter,'room'=>$roomFilter,'type'=>$typeFilter,'p'=>$target])).'">'.$label.'</a>'; }?></div></div>
