<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
function prompt(string $label): string { echo $label.': '; $v=fgets(STDIN); if($v===false) exit("Entrada incompleta.\n"); return trim($v); }
function secret(): string {
 $tty=function_exists('stream_isatty') && stream_isatty(STDIN);
 if($tty) system('stty -echo');
 try { $p=prompt('Contraseña (12 a 72 bytes)'); } finally { if($tty) {system('stty echo');echo "\n";} }
 if(strlen($p)<12 || strlen($p)>72) exit("Longitud de contraseña inválida.\n");
 return $p;
}
$command=$argv[1]??'help';
try {
 switch($command) {
 case 'install':
  if(query("SHOW TABLES LIKE 'users'")->fetch()) exit("La base ya contiene tablas. No se modificó el esquema.\n");
  db()->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
  echo "Esquema creado. Ahora ejecutá: php bin/manage.php admin\n";break;
 case 'admin':
  $name=prompt('Nombre y apellido'); $username=prompt('Usuario administrador');
  if(!$name || strlen($name)>120 || !preg_match('/^[A-Za-z0-9._-]{3,80}$/',$username)) exit("Nombre o usuario inválido.\n");
  $hash=password_hash(secret(),PASSWORD_DEFAULT);
  query("INSERT INTO users(name,username,password_hash,role) VALUES(?,?,?,'admin')",[$name,$username,$hash]);
  audit('crear admin CLI','users',(int)db()->lastInsertId(),$username); echo "Administrador creado. No hay contraseñas predeterminadas.\n";break;
 case 'reset-password':
  $username=prompt('Usuario');$id=query('SELECT id FROM users WHERE username=?',[$username])->fetchColumn();
  if(!$id) exit("Usuario inexistente.\n"); $hash=password_hash(secret(),PASSWORD_DEFAULT);
  query('UPDATE users SET password_hash=? WHERE id=?',[$hash,$id]);audit('restablecer contraseña CLI','users',(int)$id);echo "Contraseña actualizada.\n";break;
 case 'guides':
  $uid=query("SELECT id FROM users WHERE role='admin' AND active=1 ORDER BY id LIMIT 1")->fetchColumn();if(!$uid)exit("Creá primero un administrador.\n");
  $guides=require __DIR__.'/../database/guides.php';$n=0;
  foreach($guides as $g) if(!query('SELECT id FROM guides WHERE title=?',[$g[0]])->fetch()) {query('INSERT INTO guides(title,category,body,user_id) VALUES(?,?,?,?)',[$g[0],$g[1],$g[2],$uid]);$n++;}
  echo "$n procedimientos incorporados.\n";break;
 case 'demo':
  if((int)query('SELECT COUNT(*) FROM equipment')->fetchColumn()) exit("La demo solo se carga con inventario vacío.\n");
  $uid=query("SELECT id FROM users WHERE role='admin' AND active=1 ORDER BY id LIMIT 1")->fetchColumn();if(!$uid) exit("Creá primero un administrador.\n");
  db()->beginTransaction();
  foreach([
   ['DEMO-PC-001','Escritorio','Genérica','Equipo de laboratorio','Laboratorio 1','Operativo'],
   ['DEMO-NB-002','Notebook','Noblex','SF20GM7','Taller de informática','En diagnóstico'],
   ['DEMO-PC-003','Escritorio','Genérica','Equipo de biblioteca','Biblioteca','En reparación']
  ] as $r) {
   query("INSERT INTO rooms(name,description,responsible) VALUES(?,'Sala de demostración','') ON DUPLICATE KEY UPDATE name=VALUES(name)",[$r[4]]);
   $roomId=query('SELECT id FROM rooms WHERE name=?',[$r[4]])->fetchColumn();
   query('INSERT INTO equipment(code,type,brand,model,location,status,notes) VALUES(?,?,?,?,?,?,?)',array_merge($r,['EJEMPLO FICTICIO. No corresponde al relevamiento real de la escuela.']));$id=(int)db()->lastInsertId(); query('UPDATE equipment SET room_id=? WHERE id=?',[$roomId,$id]);
   query("INSERT INTO components(equipment_id,category,description,notes) VALUES(?,'Memoria RAM','4 GB DDR3','Dato ficticio para demostración')",[$id]);
   query("INSERT INTO software(equipment_id,name,version,category,license,notes) VALUES(?,'Lubuntu','24.04','Sistema operativo','Software libre','Dato ficticio')",[$id]);
   if($r[5]!=='Operativo') query("INSERT INTO diagnostics(equipment_id,user_id,diagnosed_on,symptom,tests,conclusion,priority,resolution) VALUES(?,?,CURDATE(),'Inicio lento e inestable (ejemplo)','Prueba pendiente','Relevar almacenamiento y memoria','Media','')",[$id,$uid]);
  }
  audit('demo','equipment',null,'3 registros ficticios');db()->commit();echo "Demo cargada: tres equipos ficticios. Usar una BD separada para pruebas.\n";break;
 default:echo "Comandos: install | admin | reset-password | guides | demo\n";
 }
} catch(Throwable $ex) {try {if(db()->inTransaction())db()->rollBack();} catch(Throwable $ignored) {}fwrite(STDERR,"No se completó: ".$ex->getMessage()."\n");exit(1);}
