<?php
require_once __DIR__.'/equipment-views.php';
$focus=(string)($_GET['section']??'');
if(!in_array($focus,['components','software','diagnostics','maintenance','interfaces','general'],true))$focus='';
$id=(int)$_GET['view'];$eq=query('SELECT * FROM equipment WHERE id=?',[$id])->fetch();
if(!$eq){http_response_code(404);echo '<div class="notice error">Equipo inexistente.</div>';return;}
$recordsByTable=[];
foreach($childTables as $table){
 $auth=in_array($table,['maintenance','diagnostics'],true);
 $recordsByTable[$table]=query('SELECT t.*'.($auth?',u.name author':'').' FROM '.$table.' t'.($auth?' LEFT JOIN users u ON u.id=t.user_id':'').' WHERE t.equipment_id=? ORDER BY '.($table==='diagnostics'?'t.diagnosed_on DESC,':($table==='maintenance'?'COALESCE(t.performed_on,t.scheduled_on) DESC,':'')).'t.id DESC',[$id])->fetchAll();
}
?>
<?php if(admin()): ?><a class="button" href="index.php?page=credentials&amp;equipment=<?= (int)$id ?>">Contraseñas</a><?php endif; ?>
<a class="back" href="index.php?page=<?=e($focus&&$focus!=='general'?$focus:'equipment')?>&room=<?=(int)$eq['room_id']?>">← <?=e($focus&&$focus!=='general'?'Volver a '.$catalog[$focus]['title']:'Equipos de '.$eq['location'])?></a>
<section class="equipment-header card"><div class="device-icon" aria-hidden="true">▣</div><div><div class="eyebrow"><?=e($eq['location'])?> · <?=e($eq['type'])?></div><h2 class="device-title"><?=e($eq['code'])?></h2><p><?=e(trim($eq['brand'].' '.$eq['model'])?:'Marca y modelo por relevar')?> · Serie: <?=e($eq['serial']?:'Sin registrar')?></p><span class="badge <?=$eq['status']==='Operativo'?'success':''?>"><?=e($eq['status'])?></span></div><div class="detail-actions"><?php if(canEdit()):?><a class="button" href="index.php?page=equipment&edit=<?=$id?>">Editar equipo</a><?php endif;?><button class="secondary" data-print>Imprimir ficha</button></div></section>
<nav class="tabs" aria-label="Secciones de la ficha"><?php foreach(['components'=>'Componentes HW','software'=>'Software','diagnostics'=>'Pruebas y resultados','maintenance'=>'Mantenimiento','interfaces'=>'Redes','general'=>'Información y fuentes'] as $key=>$label):?><a href="<?=e(equipmentSectionUrl($id,$key))?>" <?=$focus===$key?'aria-current="page"':''?>><?=e($label)?></a><?php endforeach;?><a href="index.php?page=equipment&view=<?=$id?>" <?=$focus===''?'aria-current="page"':''?>>Ficha completa</a></nav>
<?php foreach(['components','software','diagnostics','maintenance','interfaces'] as $table):
 if($focus!==''&&$focus!==$table)continue;
 $rows=$recordsByTable[$table];
 if($table==='components'){
  $display=[];
  foreach(array_merge(hardwareColumns(),['Otros componentes']) as $group){
   $part=array_values(array_filter($rows,fn($r)=>hwGroup($r['category'])===$group));
   foreach($part as $r)$display[]=$r;
   if(!$part&&$group!=='Otros componentes')$display[]=['id'=>0,'equipment_id'=>$id,'category'=>$group,'description'=>'Sin relevar','serial'=>'','installed_on'=>null,'removed_on'=>null,'notes'=>''];
  }
 }elseif($table==='software'){
  $display=[];
  foreach(['S.O.','Oficina','Programación','Sistema','Navegación','Específicos'] as $group){
   $part=array_values(array_filter($rows,fn($r)=>swGroup($r)===$group));
   foreach($part as $r)$display[]=$r;
   if(!$part)$display[]=['id'=>0,'equipment_id'=>$id,'name'=>'Sin relevar','version'=>'','category'=>$group==='S.O.'?'Sistema operativo':$group,'license'=>'','installed_on'=>null,'notes'=>''];
  }
 }else $display=$rows;
 $heading=['components'=>'Componentes de hardware','software'=>'Software instalado','diagnostics'=>'Pruebas realizadas y resultados','maintenance'=>'Mantenimientos del equipo','interfaces'=>'Conectividad y red'][$table];
?>
<section class="card section-table" id="<?=e($table)?>"><div class="section-heading"><div><h2><?=e($heading)?></h2><p class="section-caption"><?=count($rows)?> registros vinculados a <?=e($eq['code'])?></p></div><?php if(canEdit()):?><a class="button secondary small" href="index.php?page=<?=e($table)?>&edit=0&equipment=<?=$id?>">+ <?=e($table==='diagnostics'?'Registrar prueba':($table==='maintenance'?'Registrar / programar':'Agregar registro'))?></a><?php endif;?></div>
<?php if($table==='maintenance'):
 $groups=maintenanceGroups($rows);
?>
<div class="maintenance-sheet-summary"><span><strong><?=count($groups['completed'])?></strong> realizados</span><span><strong><?=count($groups['scheduled'])?></strong> programados / en curso</span><?php if(canEdit()):?><a class="button secondary small" href="index.php?page=maintenance&edit=0&equipment=<?=$id?>&stage=Realizado">Registrar realizado</a><a class="button small" href="index.php?page=maintenance&edit=0&equipment=<?=$id?>&stage=Programado">Programar mantenimiento</a><?php endif;?></div>
<h3 class="sheet-heading">Programados y en curso</h3>
<?php renderRecordTable($table,$groups['scheduled']);?>
<h3 class="sheet-heading">Historial de mantenimientos realizados</h3>
<?php renderRecordTable($table,$groups['completed']);if($groups['cancelled']):?>
<details class="cancelled-history"><summary>Registros anulados (<?=count($groups['cancelled'])?>)</summary><?php renderRecordTable($table,$groups['cancelled']);?></details>
<?php endif;else:renderRecordTable($table,$display);endif;renderPending($eq,$table);?>
</section>
<?php endforeach;?>
<?php if($focus===''||$focus==='general'):?>
<section class="card" id="general"><h2>Información y documentación</h2><dl class="facts"><?php foreach(['location'=>'Sala / espacio','responsible'=>'Responsable','acquired_on'=>'Adquisición','warranty_until'=>'Garantía hasta','created_at'=>'Registro inicial','updated_at'=>'Última actualización'] as $key=>$label) echo '<div><dt>'.e($label).'</dt><dd>'.e($eq[$key]?:'Sin registrar').'</dd></div>';?></dl>
<?php if($eq['notes']):?><details><summary>Ver observaciones originales, pendientes y fuentes</summary><div class="original-notes"><?=readableText($eq['notes'])?></div></details><?php endif;?>
<div class="resource-links"><a class="button secondary" href="<?=e(externalResource('nas_management_url'))?>" target="_blank" rel="noopener">Gestión del NAS ↗</a><a class="button secondary" href="<?=e(externalResource('nas_base_url'))?>" target="_blank" rel="noopener">Descargas del servidor ↗</a></div></section>
<?php endif;?>
