<?php
require __DIR__.'/../app/bootstrap.php';
require __DIR__.'/../app/catalog.php';
require __DIR__.'/../app/presentation.php';
$page=(string)($_GET['page']??'dashboard');
$error='';
if ($page==='credentials' && ($_POST['action']??'')!=='logout') {
 require __DIR__.'/../app/credentials.php';
 exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
 checkCsrf();
 $action=(string)($_POST['action']??'');
 try {
  if ($action==='login') {
   $login=substr(trim((string)($_POST['username']??'')),0,80); $ip=$_SERVER['REMOTE_ADDR']??'';
   $count=query('SELECT COUNT(*) FROM login_attempts WHERE attempted_at > DATE_SUB(NOW(),INTERVAL 15 MINUTE) AND (username=? OR ip=?)',[$login,$ip])->fetchColumn();
   if ($count>=8) throw new InvalidArgumentException('Demasiados intentos. Esperá 15 minutos y volvé a intentar.');
   $u=query('SELECT * FROM users WHERE username=? AND active=1',[$login])->fetch();
   $valid=password_verify((string)($_POST['password']??''),$u['password_hash']??'$2y$10$123456789012345678901uuQ8pNcQkjuRfBYtYw3Hbx3fnGfWzXOYu');
   if (!$u || !$valid) {
    query('INSERT INTO login_attempts(username,ip) VALUES(?,?)',[$login,$ip]);
    throw new InvalidArgumentException('Usuario o contraseña incorrectos.');
   }
   session_regenerate_id(true); $_SESSION=['uid'=>(int)$u['id'],'last_seen'=>time()];
   query('DELETE FROM login_attempts WHERE username=?',[$login]); audit('ingreso','users',(int)$u['id']); go('index.php');
  }
  requireRole(user()!==null);
  if ($action==='logout') { audit('salida','users',(int)user()['id']); $_SESSION=[]; session_destroy(); go('index.php'); }
  if ($action==='password') {
   $current=query('SELECT password_hash FROM users WHERE id=?',[user()['id']])->fetchColumn();
   if (!password_verify((string)($_POST['current']??''),$current)) throw new InvalidArgumentException('La contraseña actual no coincide.');
   $next=(string)($_POST['new']??''); if (strlen($next)<12 || strlen($next)>72) throw new InvalidArgumentException('La contraseña debe tener entre 12 y 72 bytes.');
   query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($next,PASSWORD_DEFAULT),user()['id']]);
   session_regenerate_id(true); audit('contraseña','users',(int)user()['id']); flash('Contraseña actualizada.'); go('index.php?page=account');
  }
  requireRole(canEdit());
  if ($action==='save') {
   $table=(string)($_POST['entity']??''); if (!isset($catalog[$table])) throw new InvalidArgumentException('Sección inválida.');
   if (in_array($table,['users','guides','downloads'],true)) requireRole(admin());
   $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT) ?: 0;
   if ($id && $table==='diagnostics') throw new InvalidArgumentException('El historial no se sobrescribe. Registrá una nueva intervención.');
   $data=[];
   foreach ($catalog[$table]['fields'] as $key=>$f) {
    $value=trim((string)($_POST[$key]??''));
    if (($f[2]??false) && $value==='') throw new InvalidArgumentException('Completá: '.$f[0]);
    if (is_array($f[1]) && !in_array($value,$f[1],true)) throw new InvalidArgumentException('Valor inválido: '.$f[0]);
    if ($f[1]==='date' && $value!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value) || !checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4)))) throw new InvalidArgumentException('Fecha inválida: '.$f[0]);
    if ($f[1]==='textarea' && strlen($value)>50000) throw new InvalidArgumentException('Texto demasiado extenso: '.$f[0]);
    if (!is_array($f[1]) && !in_array($f[1],['textarea','date','password'],true) && strlen($value)>500) throw new InvalidArgumentException('Campo demasiado extenso: '.$f[0]);
    if ($key==='password') {
     if ($value!=='' || !$id) { if (strlen($value)<12 || strlen($value)>72) throw new InvalidArgumentException('La contraseña debe tener entre 12 y 72 bytes.'); $data['password_hash']=password_hash($value,PASSWORD_DEFAULT); } continue;
    }
    $data[$key]=$value==='' && ($f[1]==='date' || in_array($key,['mac','ip'],true) || ($table==='equipment' && $key==='serial')) ? null : $value;
   }
   if ($table==='users' && !preg_match('/^[a-zA-Z0-9._-]{3,80}$/',$data['username'])) throw new InvalidArgumentException('El usuario admite entre 3 y 80 letras, números, puntos, guiones y guiones bajos.');
   if ($table==='maintenance') {
    if ($data['cost']==='') $data['cost']='0';
    if (!is_numeric($data['cost']) || $data['cost']<0 || $data['cost']>9999999999.99) throw new InvalidArgumentException('Costo inválido.');
    if ($data['stage']==='Realizado') {
     if (!$data['performed_on'] || !$data['result']) throw new InvalidArgumentException('Para un mantenimiento realizado, indicá fecha real y resultado.');
     if ($data['performed_on']>date('Y-m-d')) throw new InvalidArgumentException('El mantenimiento realizado no puede tener fecha futura.');
    } else {
     if (!$data['scheduled_on']) throw new InvalidArgumentException('Indicá la fecha programada.');
     $data['performed_on']=null;
    }
    if ($data['next_due'] && $data['performed_on'] && $data['next_due']<$data['performed_on']) throw new InvalidArgumentException('La próxima fecha debe ser posterior al trabajo.');
   }
   if ($table==='components' && $data['removed_on'] && $data['installed_on'] && $data['removed_on']<$data['installed_on']) throw new InvalidArgumentException('El retiro debe ser posterior a la instalación.');
   if ($table==='diagnostics') {
    if (mb_strlen($data['program_name'])>120) throw new InvalidArgumentException('El programa admite hasta 120 caracteres.');
    if ($data['diagnosed_on']>date('Y-m-d')) throw new InvalidArgumentException('El diagnóstico no puede tener fecha futura.');
    if ($data['status']==='Resuelto') { if (!$data['resolution']) throw new InvalidArgumentException('Indicá la resolución.'); $data['closed_by']=user()['id']; $data['closed_at']=date('Y-m-d H:i:s'); }
   }
   if ($table==='interfaces') {
    if ($data['mac']) { $data['mac']=strtoupper(str_replace('-',':',$data['mac'])); if (!preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',$data['mac'])) throw new InvalidArgumentException('MAC inválida. Ejemplo: AA:BB:CC:DD:EE:FF'); }
    foreach(['ip','gateway'] as $k) if ($data[$k] && !filter_var($data[$k],FILTER_VALIDATE_IP)) throw new InvalidArgumentException('Dirección IP inválida en '.$k);
    if ($data['allocation']==='Estática' && !$data['ip']) throw new InvalidArgumentException('Ingresá la IP estática.');
   }
   if ($table==='downloads') {
    $p=$data['relative_path'];
    if ($p==='' || str_starts_with($p,'/') || str_contains($p,'\\') || preg_match('/[\x00-\x1f\x7f?#%:]/',$p) || array_intersect(explode('/',$p),['','..','.'])) throw new InvalidArgumentException('Usá una ruta relativa sin .., barras iniciales, URLs ni caracteres especiales.');
    if ($data['sha256'] && !preg_match('/^[a-fA-F0-9]{64}$/',$data['sha256'])) throw new InvalidArgumentException('SHA-256 inválido.');
   }
   if ($table==='rooms' && (mb_strlen($data['name'])>120 || mb_strlen($data['responsible'])>120)) throw new InvalidArgumentException('Nombre y responsable admiten hasta 120 caracteres.');
   $equipmentId=0;
   if (in_array($table,$childTables,true)) { $equipmentId=(int)($_POST['equipment_id']??0); if (!query('SELECT id FROM equipment WHERE id=?',[$equipmentId])->fetch()) throw new InvalidArgumentException('Equipo inexistente.'); if (!$id) $data['equipment_id']=$equipmentId; }
   if (!$id && in_array($table,['maintenance','diagnostics','guides'],true)) $data['user_id']=user()['id'];
   db()->beginTransaction();
   if ($table==='equipment') {
    $roomId=filter_var($data['room_id'],FILTER_VALIDATE_INT);
    $room=$roomId ? query('SELECT id,name FROM rooms WHERE id=? LOCK IN SHARE MODE',[$roomId])->fetch() : false;
    if (!$room) throw new InvalidArgumentException('Seleccioná una sala o espacio existente.');
    $data['room_id']=(int)$room['id']; $data['location']=$room['name'];
   }
   $before=$id ? (query('SELECT * FROM '.$table.' WHERE id=?'.($table==='maintenance'?' FOR UPDATE':''),[$id])->fetch() ?: []) : [];
   if ($id && $table==='maintenance' && (!$before || $before['stage']==='Realizado' || $before['cancelled'])) throw new InvalidArgumentException('Un mantenimiento realizado o anulado se conserva en el historial. Registrá una nueva intervención.');
   if ($id && $equipmentId && (int)($before['equipment_id']??0)!==$equipmentId) throw new InvalidArgumentException('El registro no pertenece al equipo seleccionado.');
   if ($table==='users') {
    // Serializar cambios de roles para impedir la eliminación simultánea del último administrador.
    $admins=query("SELECT id FROM users WHERE role='admin' AND active=1 FOR UPDATE")->fetchAll();
    if ($id && ((int)$data['active']===0 || $data['role']!=='admin') && in_array($id,array_column($admins,'id')) && count($admins)<=1) throw new InvalidArgumentException('Debe quedar un administrador activo.');
    if ($id==user()['id'] && ((int)$data['active']===0 || $data['role']!=='admin')) throw new InvalidArgumentException('No podés quitarte el acceso de administrador.');
   }
   if ($id && !$before) throw new InvalidArgumentException('Registro inexistente.');
   if ($table==='rooms' && $id) {
    query('UPDATE equipment SET location=?,version=version+1 WHERE room_id=?',[$data['name'],$id]);
   }
   if ($id) {
    $params=array_values($data); $params[]=$id;
    $sql='UPDATE '.$table.' SET '.implode(',',array_map(fn($k)=>$k.'=?',array_keys($data)));
    if (in_array($table,['equipment','maintenance'],true)) { $sql.=',version=version+1'; }
    $sql.=' WHERE id=?';
    if ($equipmentId) { $sql.=' AND equipment_id=?'; $params[]=$equipmentId; }
    if (in_array($table,['equipment','maintenance'],true)) { $sql.=' AND version=?'; $params[]=(int)($_POST['version']??0); }
    $n=query($sql,$params)->rowCount();
    if (!$n && in_array($table,['equipment','maintenance'],true)) throw new InvalidArgumentException('Otro usuario modificó esta ficha. Recargá el formulario para no sobrescribir sus cambios.');
    if (!$n && !query('SELECT id FROM '.$table.' WHERE id=?',[$id])->fetch()) throw new InvalidArgumentException('Registro inexistente.');
   } else {
    query('INSERT INTO '.$table.' ('.implode(',',array_keys($data)).') VALUES('.implode(',',array_fill(0,count($data),'?')).')',array_values($data)); $id=(int)db()->lastInsertId();
   }
   if ($table==='users') { $auditDetail=implode(', ',array_diff(array_keys($data),['password_hash'])); }
   else { $auditDetail=json_encode(['antes'=>$before,'despues'=>$data],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); }
   audit('guardar',$table,$id,$auditDetail); db()->commit();
   flash('Registro guardado.');
   go($equipmentId ? 'index.php?page=equipment&view='.$equipmentId.'&section='.$table.'#'.$table : ($table==='equipment' ? 'index.php?page=equipment&view='.$id : 'index.php?page='.$table));
  }
  if ($action==='close') {
   $id=(int)($_POST['id']??0); $resolution=trim((string)($_POST['resolution']??''));
   if (!$resolution || strlen($resolution)>50000) throw new InvalidArgumentException('Indicá una resolución de hasta 50.000 caracteres.');
   db()->beginTransaction();
   $d=query('SELECT * FROM diagnostics WHERE id=? FOR UPDATE',[$id])->fetch(); if (!$d || $d['status']==='Resuelto') throw new InvalidArgumentException('Diagnóstico inexistente o ya resuelto.');
   query("UPDATE diagnostics SET status='Resuelto',resolution=?,closed_by=?,closed_at=NOW() WHERE id=?",[$resolution,user()['id'],$id]); audit('resolver','diagnostics',$id,$resolution); db()->commit(); flash('Diagnóstico resuelto. El estado del equipo se actualiza desde su ficha.'); go('index.php?page=equipment&view='.$d['equipment_id'].'&section=diagnostics#diagnostics');
  }
  if ($action==='cancel') {
   requireRole(admin()); $reason=trim((string)($_POST['reason']??'')); if (!$reason || strlen($reason)>255) throw new InvalidArgumentException('Indicá el motivo de anulación (hasta 255 caracteres).');
   $id=(int)($_POST['id']??0); db()->beginTransaction();
   $m=query('SELECT * FROM maintenance WHERE id=? AND cancelled=0 FOR UPDATE',[$id])->fetch(); if (!$m) throw new InvalidArgumentException('Registro inexistente o ya anulado.');
   query('UPDATE maintenance SET cancelled=1,cancellation_reason=? WHERE id=?',[$reason,$id]); audit('anular','maintenance',$id,$reason); db()->commit(); flash('Mantenimiento anulado; se conserva en el historial.'); go('index.php?page=equipment&view='.$m['equipment_id'].'&section=maintenance#maintenance');
  }
  throw new InvalidArgumentException('Acción desconocida.');
 } catch (InvalidArgumentException $ex) { if (db()->inTransaction()) db()->rollBack(); $error=$ex->getMessage(); }
 catch (PDOException $ex) { if (db()->inTransaction()) db()->rollBack(); error_log((string)$ex); $error=$ex->getCode()==='23000' ? 'Ya existe un código, serie, MAC o usuario con ese valor, o la relación no es válida.' : 'No se pudo guardar. Revisá los datos y consultá el registro del servidor.'; }
}
if (!user()) { require __DIR__.'/../app/login.php'; exit; }
$allowed=array_merge(['dashboard','account','reports','audit'],array_keys($catalog));
if (!in_array($page,$allowed,true)) { http_response_code(404); exit('Página inexistente.'); }
if (in_array($page,['users','audit'],true)) requireRole(admin());
if ($page==='reports' && isset($_GET['csv'])) {
 audit('exportar','equipment',null); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="equipos-et10.csv"');
 $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
 fputcsv($out,['Código','Tipo','Marca','Modelo','Serie','Ubicación','Responsable','Estado','Garantía'], ';');
 foreach(query('SELECT code,type,brand,model,serial,location,responsible,status,warranty_until FROM equipment ORDER BY code') as $row) {
  $cells=array_map(fn($v)=>preg_match('/^[\s]*[=+@-]/u',(string)$v) ? "'".$v : $v,array_values($row)); fputcsv($out,$cells,';');
 } fclose($out); exit;
}
$schemaReady=!array_diff(['program_name','area','test_type','measured_result','test_outcome'],array_column(query('SHOW COLUMNS FROM diagnostics')->fetchAll(),'Field')) && !array_diff(['stage','scheduled_on','action_type','version'],array_column(query('SHOW COLUMNS FROM maintenance')->fetchAll(),'Field'));
if (!$schemaReady) {
 $title='Actualizar fichas'; require __DIR__.'/../app/layout-top.php';
 echo '<section class="card"><h2>Falta actualizar la base de datos</h2><p>Importá <strong>database/updates/02_fichas_tablas.sql</strong> en phpMyAdmin y recargá esta página. Los datos existentes se conservan.</p></section>';
 require __DIR__.'/../app/layout-bottom.php'; exit;
}
$title=$catalog[$page]['title']??['dashboard'=>'Panel general','account'=>'Mi cuenta','reports'=>'Informes','audit'=>'Registro de actividad'][$page];
require __DIR__.'/../app/layout-top.php';
if ($error) echo '<div class="notice error" role="alert">'.e($error).'</div>';
if (isset($_SESSION['flash'])) { echo '<div class="notice" role="status">'.e($_SESSION['flash']).'</div>'; unset($_SESSION['flash']); }
if (isset($_GET['edit']) && isset($catalog[$page])) require __DIR__.'/../app/form.php';
elseif ($page==='equipment' && isset($_GET['view'])) require __DIR__.'/../app/detail.php';
elseif ($page==='rooms') require __DIR__.'/../app/rooms.php';
elseif ($page==='dashboard') require __DIR__.'/../app/dashboard.php';
elseif ($page==='account') { ?>
<section class="card narrow"><h2>Cambiar contraseña</h2><p>Usá una contraseña personal de al menos 12 caracteres.</p><form method="post"><?=csrf()?><input type="hidden" name="action" value="password"><label>Contraseña actual<input type="password" name="current" autocomplete="current-password" required></label><label>Nueva contraseña<input type="password" name="new" autocomplete="new-password" minlength="12" maxlength="72" required></label><button>Actualizar contraseña</button></form></section>
<?php } elseif ($page==='reports') require __DIR__.'/../app/reports.php';
elseif(in_array($page,$childTables,true)) require __DIR__.'/../app/records.php';
else require __DIR__.'/../app/list.php';
require __DIR__.'/../app/layout-bottom.php';
