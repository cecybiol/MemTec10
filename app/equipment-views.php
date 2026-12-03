<?php
// Resúmenes por unidad; el historial completo se consulta en su ficha.
function hardwareColumns():array {
 return ['CPU','Memoria RAM','Placa madre','Almacenamiento secundario','Tarjetas de expansión','Periféricos'];
}
function equipmentSectionUrl(int $id,string $section):string {
 return 'index.php?page=equipment&view='.$id.'&section='.rawurlencode($section).'#'.$section;
}
function summaryText(?string $text,int $limit=125):string {
 return mb_strimwidth(trim(preg_replace('/\s+/u',' ',cleanText($text))),0,$limit,'…');
}
function diagnosticColumn(array $row):string {
 $name=trim(testProgram($row));
 $key=mb_strtolower(preg_replace('/[^\pL\pN]/u','',$name));
 return match($key){
  'memtest','memtest86','memtest86plus'=>'MemTest86',
  'crystaldiskinfo'=>'CrystalDiskInfo','crystaldiskmark'=>'CrystalDiskMark',
  'sensors','lmsensors'=>'sensors','stressng'=>'stress-ng',
  'smartctl','smart'=>'smartctl','fio'=>'fio','ncdu'=>'ncdu',
  'pidstat'=>'pidstat','iostat'=>'iostat','sysbench'=>'sysbench',
  default=>$name?:'Inspección / sin programa'
 };
}
function diagnosticColumns(array $rows):array {
 $columns=['MemTest86','CrystalDiskInfo','sensors'];$extra=[];
 foreach($rows as $r){$column=diagnosticColumn($r);if(!in_array($column,$columns,true))$extra[$column]=true;}
 $extra=array_keys($extra);natcasesort($extra);
 return array_merge($columns,array_values($extra));
}
function renderDiagnosticCell(array $tests,int $equipmentId):void {
 if(!$tests){echo '<span class="muted">Sin prueba registrada</span>';return;}
 $last=$tests[0];$measured=trim(cleanText($last['measured_result']??''));
 $result=$measured!==''?$measured:trim(cleanText($last['conclusion']??''));
 echo '<strong class="test-result">'.e($result!==''?summaryText($result,140):'Resultado no informado').'</strong>';
 if($measured===''&&$result!=='')echo '<small class="cell-secondary">Conclusión registrada</small>';
 echo '<small class="cell-secondary">'.e(shortDate($last['diagnosed_on'])).' · '.e($last['test_outcome']??'Pendiente').'</small>';
 echo '<a class="cell-history" href="'.e(equipmentSectionUrl($equipmentId,'diagnostics')).'">'.count($tests).' '.(count($tests)===1?'ejecución · ver detalle':'ejecuciones · ver historial').'</a>';
}
function maintenanceGroups(array $rows):array {
 $groups=['scheduled'=>[],'completed'=>[],'cancelled'=>[]];
 foreach($rows as $r)$groups[$r['cancelled']?'cancelled':($r['stage']==='Realizado'?'completed':'scheduled')][]=$r;
 usort($groups['scheduled'],fn($a,$b)=>strcmp($a['scheduled_on']??'9999-12-31',$b['scheduled_on']??'9999-12-31')?:$a['id']<=>$b['id']);
 usort($groups['completed'],fn($a,$b)=>strcmp($b['performed_on']??'',$a['performed_on']??'')?:$b['id']<=>$a['id']);
 return $groups;
}
function renderMaintenanceCard(array $eq,array $rows):void {
 $g=maintenanceGroups($rows);$done=$g['completed'][0]??null;$next=$g['scheduled'][0]??null;
 $url=equipmentSectionUrl((int)$eq['id'],'maintenance');
 echo '<article class="card maintenance-device" data-equipment-id="'.(int)$eq['id'].'"><div class="maintenance-card-heading"><div><span class="eyebrow">'.e($eq['location']).'</span><h2><a href="'.e($url).'">'.e($eq['code']).'</a></h2><p class="muted">'.e(trim($eq['type'].' · '.$eq['brand'].' '.$eq['model'])).'</p></div><span class="badge">'.e($eq['status']).'</span></div>';
 echo '<div class="maintenance-counts"><span><strong>'.count($g['completed']).'</strong> realizados</span><span><strong>'.count($g['scheduled']).'</strong> programados / en curso</span></div>';
 echo '<dl class="maintenance-preview"><div><dt>Último realizado</dt><dd>';
 if($done)echo '<strong>'.e(shortDate($done['performed_on'])).' · '.e($done['kind']).'</strong><span>'.e(summaryText($done['description'],105)).'</span>';
 else echo '<span class="muted">Sin mantenimientos realizados</span>';
 echo '</dd></div><div><dt>Próximo programado</dt><dd>';
 if($next){echo '<strong>'.e(shortDate($next['scheduled_on'])).' · '.e($next['stage']).'</strong><span>'.e(summaryText($next['description'],105)).'</span>';if($next['scheduled_on']&&$next['scheduled_on']<date('Y-m-d'))echo '<span class="overdue">Fecha programada vencida</span>';}
 else echo '<span class="muted">Sin trabajos programados</span>';
 echo '</dd></div></dl><div class="maintenance-card-actions"><a class="button secondary" href="'.e($url).'">Ver ficha de mantenimiento →</a>';
 if(canEdit())echo '<a href="index.php?page=maintenance&edit=0&equipment='.(int)$eq['id'].'&stage=Programado">+ Programar</a>';
 echo '</div></article>';
}
