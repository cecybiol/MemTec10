<?php
requireRole(canEdit()); if(in_array($page,['users','guides','downloads'],true)) requireRole(admin());
$id=(int)$_GET['edit']; $row=[]; $eq=(int)($_GET['equipment']??0);
if ($id) { $row=query('SELECT * FROM '.$page.' WHERE id=?',[$id])->fetch(); if(!$row){ echo '<div class="notice error">Registro inexistente.</div>';return;} if($page==='diagnostics'||($page==='maintenance'&&($row['stage']==='Realizado'||$row['cancelled']))){echo '<div class="notice">El historial no se sobrescribe.</div>';return;} $eq=(int)($row['equipment_id']??0); }
if ($page==='equipment' && !$id) $row['room_id']=(int)($_GET['room']??0);
if($_SERVER['REQUEST_METHOD']==='POST' && $error) $row=array_merge($row,$_POST);
if($page==='maintenance'&&!$id&&$_SERVER['REQUEST_METHOD']!=='POST'&&in_array($_GET['stage']??'', ['Realizado','Programado'],true))$row['stage']=$_GET['stage'];
if($page==='components'&&isset($row['category'])){$group=hwGroup($row['category']);if($group!=='Otros componentes')$row['category']=$group;}
if (!$id && in_array($page,['maintenance','diagnostics'],true)) { $dateKey=$page==='maintenance'?'performed_on':'diagnosed_on'; if($page!=='maintenance'||($row['stage']??'Realizado')==='Realizado')$row[$dateKey]??=date('Y-m-d'); }
$back=$eq?'index.php?page=equipment&view='.$eq.'&section='.$page.'#'.$page:'index.php?page='.$page;
?>
<a class="back" href="<?=e($back)?>">← Volver</a><section class="card"><h2><?=$id?'Editar':'Registrar'?> <?=e($catalog[$page]['singular'])?></h2><p class="muted">Los campos con * son obligatorios.</p><form method="post" class="edit-form" <?=$page==='maintenance'?'data-maintenance-form':''?>><?=csrf()?><input type="hidden" name="action" value="save"><input type="hidden" name="entity" value="<?=e($page)?>"><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="version" value="<?=e($row['version']??1)?>">
<?php if(in_array($page,$childTables,true)): ?><label class="wide">Equipo *<select name="equipment_id" required><?php foreach(query('SELECT id,code,location FROM equipment ORDER BY code') as $a) echo '<option value="'.$a['id'].'" '.($a['id']==$eq?'selected':'').'>'.e($a['code'].' · '.$a['location']).'</option>'; ?></select></label><?php endif;
foreach($catalog[$page]['fields'] as $key=>$f): $v=$key==='password'?'':($row[$key]??''); $required=$f[2]??false; if($page==='maintenance' && in_array($key,['performed_on','result'],true)) $required=($row['stage']??'Realizado')==='Realizado'; ?>
<label class="<?=$f[1]==='textarea'?'wide':''?>" data-field="<?=e($key)?>"><?=e($f[0])?><?=$required?' *':''?>
<?php if($f[1]==='room'): ?><select name="room_id" required><option value="">Seleccionar sala / espacio</option><?php foreach(query('SELECT id,name FROM rooms ORDER BY name') as $room): ?><option value="<?=$room['id']?>" <?=(string)$v===(string)$room['id']?'selected':''?>><?=e($room['name'])?></option><?php endforeach;?></select><small>Creá primero la sala desde Salas y espacios.</small>
<?php elseif(is_array($f[1])): ?><select name="<?=e($key)?>" <?=$required?'required':''?>><?php foreach($f[1] as $opt) echo '<option value="'.e($opt).'" '.((string)$v===(string)$opt?'selected':'').'>'.e($key==='active'?($opt==='1'?'Sí':'No'):$opt).'</option>';?></select>
<?php elseif($f[1]==='textarea'): ?><textarea name="<?=e($key)?>" rows="<?=$key==='body'?14:4?>" maxlength="50000" <?=$required?'required':''?>><?=e($v)?></textarea>
<?php else: ?><input name="<?=e($key)?>" type="<?=e($f[1])?>" value="<?=e($v)?>" <?=$f[1]==='number'?'min="0" step="0.01"':''?> <?=$f[1]==='password'?'autocomplete="new-password" minlength="12" maxlength="72"':'maxlength="500"'?> <?=$required?'required':''?>><?php endif; ?></label>
<?php endforeach;?><div class="wide form-actions"><button>Guardar registro</button><a class="button secondary" href="<?=e($back)?>">Cancelar</a></div></form></section>
