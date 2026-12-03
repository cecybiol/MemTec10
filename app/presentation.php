<?php
// Clasificación de presentación. Los textos originales permanecen en la base.
function hwGroup(string $category):string {
 return match($category){'Procesador','CPU'=>'CPU','Placa madre','Motherboard'=>'Placa madre','Memoria RAM'=>'Memoria RAM','Almacenamiento','Memoria secundaria','Almacenamiento secundario'=>'Almacenamiento secundario','Video','Tarjeta de expansión','Tarjetas de expansión'=>'Tarjetas de expansión','Periférico','Periféricos'=>'Periféricos',default=>'Otros componentes'};
}
function swGroup(array $row):string {
 $name=mb_strtolower($row['name']??'');$c=$row['category']??'';
 if($c==='Sistema operativo')return 'S.O.';
 if(in_array($c,['Oficina','Ofimática'],true))return 'Oficina';
 if(in_array($c,['Programación','Desarrollo'],true))return 'Programación';
 if($c==='Navegación'||preg_match('/firefox|fifrefox|chrome|chome|chromee|chromium|edge|opera|brave/iu',$name))return 'Navegación';
 if(in_array($c,['Sistema','Controlador','Seguridad'],true)||preg_match('/ncdu|smartctl|memtest|stress-ng|sysstat|iostat|pidstat|sysbench|rescuezilla|clonezilla|\bfio\b/iu',$name))return 'Sistema';
 return 'Específicos';
}
function shortDate(?string $date):string {return $date?date('d/m/Y',strtotime($date)):'Sin fecha';}
function cleanText(?string $text):string {
 $text=(string)$text;
 foreach(["\nFuentes:","\nFuentes\n","\nFuentes:"] as $marker)$text=explode($marker,$text,2)[0];
 return trim($text);
}
function readableText(?string $text):string {
 $pieces=preg_split('~(https?://[^\s<>]+)~u',(string)$text,-1,PREG_SPLIT_DELIM_CAPTURE);
 $html='';foreach($pieces as $i=>$piece){
  if($i%2){$url=rtrim($piece,').,;');$html.='<a href="'.e($url).'" target="_blank" rel="noopener noreferrer">Abrir fuente ↗</a>'.e(substr($piece,strlen($url)));}
  else $html.=nl2br(e($piece));
 }return $html;
}
function sourceDetails(array $row,array $fields):void {
 if(!array_filter(array_keys($fields),fn($k)=>($row[$k]??'')!=='' && ($row[$k]??null)!==null))return;
 echo '<details class="source-details"><summary>Detalle completo y fuentes</summary><dl class="record-detail">';
 foreach($fields as $key=>$label)if(($row[$key]??'')!=='')echo '<div><dt>'.e($label).'</dt><dd>'.readableText($row[$key]).'</dd></div>';
 echo '</dl></details>';
}
function testProgram(array $row):string {
 if(trim($row['program_name']??''))return $row['program_name'];
 $text=($row['tests']??'').' '.($row['symptom']??'');
 foreach(['CrystalDiskInfo','CrystalDiskMark','MemTest86','sensors','smartctl','stress-ng','pidstat','iostat','ncdu','sysbench','fio'] as $p)if(preg_match('~(?<![\\pL\\pN])'.preg_quote($p,'~').'(?![\\pL\\pN])~iu',$text))return $p;
 return 'Inspección / sin programa';
}
function pendingRecords(array $equipment,string $table):array {
 static $exists;
 $exists??=(bool)query("SHOW TABLES LIKE 'et10_carga_revision'")->fetch();
 if(!$exists)return [];
 $rows=query("SELECT * FROM et10_carga_revision WHERE codigo_equipo=? AND tipo=? AND estado_revision='Pendiente' ORDER BY id",[$equipment['code'],$table])->fetchAll();
 foreach($rows as &$row){$row['fields']=json_decode($row['datos_originales'],true)?:[];$row['source_list']=json_decode($row['fuentes'],true)?:[];}return $rows;
}
function externalResource(string $key):string {
 global $config;
 $default=$key==='nas_management_url'?'http://tallers.esc10sl.edu.ar/gestion-nas/':'http://tallers.esc10sl.edu.ar/descargas/';
 $url=trim($config[$key]??'')?:$default;
 return filter_var($url,FILTER_VALIDATE_URL)&&in_array(parse_url($url,PHP_URL_SCHEME),['http','https'],true)?$url:$default;
}
function recordActions(string $table,array $r,int $equipmentId):void {
 if(!canEdit() || (int)($r['id']??0)<1)return;
 if(in_array($table,['components','software','interfaces'],true)||($table==='maintenance'&&($r['stage']??'Realizado')!=='Realizado'&&!$r['cancelled']))echo '<a class="button secondary small" href="index.php?page='.e($table).'&edit='.(int)$r['id'].'">'.($table==='maintenance'?'Actualizar / completar':'Editar').'</a>';
 if($table==='diagnostics'&&$r['status']!=='Resuelto'){
  echo '<details><summary>Resolver caso</summary><form method="post">'.csrf().'<input type="hidden" name="action" value="close"><input type="hidden" name="id" value="'.(int)$r['id'].'"><label>Resolución<textarea name="resolution" required maxlength="50000"></textarea></label><button>Guardar resolución</button></form></details>';
 }
 if($table==='maintenance'&&admin()&&!$r['cancelled']){
  echo '<details><summary>Anular</summary><form method="post" data-confirm="¿Anular este registro? Se conserva en el historial.">'.csrf().'<input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="'.(int)$r['id'].'"><label>Motivo<input name="reason" required maxlength="255"></label><button class="danger-button">Anular</button></form></details>';
 }
}
function renderRecordTable(string $table,array $rows,bool $showEquipment=false):void {
 if(!$rows){echo '<p class="muted empty-inline">Todavía no hay registros en esta sección.</p>';return;}
 $heads=match($table){
  'components'=>['Componente','Especificación','Serie','Instalación / retiro','Detalle / acciones'],
  'software'=>['Categoría','Programa','Versión','Licencia / instalación','Detalle / acciones'],
  'interfaces'=>['Interfaz','Hostname','IP / MAC','Asignación','Detalle / acciones'],
  'diagnostics'=>['Fecha','Área / tipo','Programa / prueba','Resultado','Estado','Detalle / acciones'],
  'maintenance'=>['Fecha programada','Fecha realizada','Tipo / tarea','Trabajo y resultado','Estado / próxima fecha','Detalle / acciones']};
 echo '<div class="table-wrap linked-table"><table><thead><tr>';if($showEquipment)echo '<th>Equipo / sala</th>';
 foreach($heads as $h)echo '<th>'.e($h).'</th>';echo '</tr></thead><tbody>';
 foreach($rows as $r){$eid=(int)($r['equipment_id']??0);echo '<tr id="'.e($table).'-'.(int)$r['id'].'"'.(!empty($r['cancelled'])?' class="cancelled"':'').'>';
  if($showEquipment)echo '<td><a class="code-link" href="index.php?page=equipment&view='.$eid.'#'.$table.'">'.e($r['code']).'</a><small class="cell-secondary">'.e($r['location']??'').'</small></td>';
  if($table==='components'){
   echo '<td><strong>'.e(hwGroup($r['category'])).'</strong><small class="cell-secondary">'.e($r['category']).'</small></td><td>'.e($r['description']).'</td><td>'.e($r['serial']?:'—').'</td><td>'.e($r['installed_on']?shortDate($r['installed_on']):'Sin fecha de instalación').($r['removed_on']?'<small class="cell-secondary">Retirado: '.e(shortDate($r['removed_on'])).'</small>':'').'</td><td>';
   sourceDetails($r,['notes'=>'Observaciones']);
  }elseif($table==='software'){
   echo '<td><span class="badge">'.e(swGroup($r)).'</span></td><td>'.e($r['name']).'</td><td>'.e($r['version']?:'No informada').'</td><td>'.e($r['license']?:'Licencia no informada').'<small class="cell-secondary">'.e($r['installed_on']?shortDate($r['installed_on']):'Fecha de instalación no informada').'</small></td><td>';
   sourceDetails($r,['notes'=>'Observaciones']);
  }elseif($table==='interfaces'){
   echo '<td>'.e($r['name']).'</td><td>'.e($r['hostname']?:'—').'</td><td>'.e($r['ip']?:'IP no informada').'<small class="cell-secondary mono">'.e($r['mac']?:'MAC no informada').'</small></td><td>'.e($r['allocation']).'</td><td>';
   sourceDetails($r,['mask'=>'Máscara','gateway'=>'Puerta de enlace','dns'=>'DNS','switch_port'=>'Puerto','notes'=>'Observaciones']);
  }elseif($table==='diagnostics'){
   $result=cleanText($r['measured_result']??'')?:cleanText($r['conclusion']);
   echo '<td>'.e(shortDate($r['diagnosed_on'])).'</td><td>'.e($r['area']??'Mixto').'<small class="cell-secondary">'.e($r['test_type']??'Diagnóstico').'</small></td><td><strong>'.e(testProgram($r)).'</strong><small class="cell-secondary">'.e(mb_strimwidth(cleanText($r['symptom']),0,110,'…')).'</small></td><td><div class="result-text">'.nl2br(e(mb_strimwidth($result,0,420,'…'))).'</div><small class="cell-secondary">'.e('Validación: '.($r['test_outcome']??'Pendiente')).'</small></td><td><span class="badge">'.e($r['status']).'</span></td><td>';
   sourceDetails($r,['tests'=>'Prueba y evidencia','measured_result'=>'Resultado medido','conclusion'=>'Conclusión original','resolution'=>'Resolución','author'=>'Registrado por']);
  }else{
   $stage=$r['cancelled']?'Anulado':($r['stage']??'Realizado');
   echo '<td>'.e(shortDate($r['scheduled_on']??null)).'</td><td>'.e(shortDate($r['performed_on'])).'</td><td><strong>'.e($r['kind']).'</strong><small class="cell-secondary">'.e($r['action_type']??'Otro').' · '.e($r['scope']).'</small></td><td><div class="result-text">'.nl2br(e(mb_strimwidth(cleanText($r['description']),0,180,'…'))).'</div><small class="cell-secondary">'.e(mb_strimwidth(cleanText($r['result']),0,150,'…')).'</small></td><td><span class="badge '.($stage==='Realizado'?'success':'').'">'.e($stage).'</span>'.($r['next_due']?'<small class="cell-secondary">Próximo: '.e(shortDate($r['next_due'])).'</small>':'').'</td><td>';
   sourceDetails($r,['description'=>'Trabajo completo','result'=>'Resultado','parts'=>'Repuestos','cost'=>'Costo ARS','author'=>'Registrado por','cancellation_reason'=>'Motivo de anulación']);
  }
  recordActions($table,$r,$eid);echo '</td></tr>';
 }echo '</tbody></table></div>';
}
function renderPending(array $equipment,string $table):void {
 global $catalog;
 $rows=pendingRecords($equipment,$table);if(!$rows)return;
 echo '<details class="pending-block"><summary>'.count($rows).' registros importados para verificar</summary><p class="muted">Conservan los datos declarados por alumnos. Falta confirmar la fecha, identidad o configuración indicada.</p><div class="table-wrap"><table><thead><tr><th>Programa / registro</th><th>Datos declarados</th><th>Por confirmar</th><th>Fuente</th></tr></thead><tbody>';
 foreach($rows as $r){$f=$r['fields'];echo '<tr><td>'.e($table==='diagnostics'?testProgram($f):($f['name']??$f['category']??'Registro')).'</td><td><details><summary>Ver datos originales</summary><dl class="record-detail">';foreach($f as $k=>$v)if($v!==null&&$v!=='')echo '<div><dt>'.e($catalog[$table]['fields'][$k][0]??$k).'</dt><dd>'.readableText((string)$v).'</dd></div>';echo '</dl></details></td><td>'.e($r['motivo']).'</td><td>';foreach($r['source_list'] as $src)if(filter_var($src['url']??'',FILTER_VALIDATE_URL)&&in_array(parse_url($src['url'],PHP_URL_SCHEME),['http','https'],true))echo '<a href="'.e($src['url']).'" target="_blank" rel="noopener">Abrir trabajo ↗</a><br>';echo '</td></tr>';}
 echo '</tbody></table></div></details>';
}
