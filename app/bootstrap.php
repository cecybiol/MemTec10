<?php
declare(strict_types=1);
if (!is_file(__DIR__.'/config.php')) {
 http_response_code(503); exit('Falta la configuración. Seguí docs/INSTALACION.md antes de ingresar.');
}
$config = require __DIR__.'/config.php';
date_default_timezone_set($config['timezone']);
function db(): PDO {
 global $config; static $pdo;
 if (!$pdo) {
  $transport=!empty($config['db_socket'])?'unix_socket='.$config['db_socket']:'host='.$config['db_host'].';port='.$config['db_port'];
  $pdo = new PDO('mysql:'.$transport.';dbname='.$config['db_name'].';charset=utf8mb4', $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
 }
 return $pdo;
}
function query(string $sql, array $params=[]): PDOStatement { $s=db()->prepare($sql); $s->execute($params); return $s; }
function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function audit(string $action,string $entity,?int $id,string $detail=''): void {
 query('INSERT INTO audit(user_id,action,entity,entity_id,detail) VALUES(?,?,?,?,?)',[$_SESSION['uid']??null,$action,$entity,$id,$detail]);
}
function go(string $url): void { header('Location: '.$url); exit; }
function token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf(): string { return '<input type="hidden" name="csrf" value="'.e(token()).'">'; }
function checkCsrf(): void { if (!hash_equals(token(),(string)($_POST['csrf']??''))) { http_response_code(403); exit('Sesión de formulario no válida. Recargá la página.'); } }
function user(): ?array {
 static $u=false;
 if ($u===false) $u=isset($_SESSION['uid']) ? (query('SELECT id,name,username,role FROM users WHERE id=? AND active=1',[$_SESSION['uid']])->fetch() ?: null) : null;
 return $u;
}
function canEdit(): bool { return user() && in_array(user()['role'],['admin','tecnico'],true); }
function admin(): bool { return user() && user()['role']==='admin'; }
function requireRole(bool $allowed): void { if (!$allowed) { http_response_code(403); exit('Tu perfil no permite esta acción.'); } }
function flash(string $message): void { $_SESSION['flash']=$message; }
function nasUrl(string $path): ?string {
 global $config; $base=rtrim($config['nas_base_url']?:'http://tallers.esc10sl.edu.ar/descargas/','/');
 if (!$base || !filter_var($base,FILTER_VALIDATE_URL) || !in_array(parse_url($base,PHP_URL_SCHEME),['http','https'],true)) return null;
 if ($path==='' || str_contains($path,'\\') || preg_match('/[\x00-\x1f\x7f?#%:]/',$path) || str_starts_with($path,'/')) return null;
 $parts=explode('/',$path); foreach($parts as $p) if ($p==='' || $p==='.' || $p==='..') return null;
 return $base.'/'.implode('/',array_map('rawurlencode',$parts));
}
if (PHP_SAPI!=='cli') {
 set_exception_handler(function(Throwable $ex): void { error_log((string)$ex); http_response_code(503); echo 'El servicio no está disponible. Consultá al administrador y revisá el registro del servidor.'; });
 ini_set('session.use_strict_mode','1');
 session_name('ET10_SESSION'); session_set_cookie_params(['httponly'=>true,'secure'=>$config['session_secure'],'samesite'=>'Lax','path'=>'/']); session_start();
 header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: same-origin');
 header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
 if (isset($_SESSION['last_seen']) && time()-$_SESSION['last_seen']>$config['session_timeout']) { $_SESSION=[]; session_regenerate_id(true); flash('La sesión venció por inactividad. Ingresá nuevamente.'); }
 $_SESSION['last_seen']=time();
}
