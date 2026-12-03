<?php
requireRole(admin());
$title = 'Contraseñas';
$notice = '';
$revealed = null;
$selected = (int)($_GET['equipment'] ?? 0);
$room = (int)($_GET['room'] ?? 0);
$ready = false;
try {
    if (strtolower($_SERVER['HTTPS'] ?? '') !== 'on' && ($_SERVER['HTTPS'] ?? '') !== '1') {
        throw new InvalidArgumentException('Abrí MemTec por HTTPS para gestionar contraseñas.');
    }
    if (empty($config['session_secure'])) {
        throw new InvalidArgumentException('Activá session_secure en app/config.php.');
    }
    $file = '/etc/memtec/credentials.key';
    $key = is_readable($file) ? file_get_contents($file) : false;
    if (!function_exists('sodium_crypto_secretbox') || !is_string($key) || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new InvalidArgumentException('Configurá la clave del servidor y la extensión sodium según docs/CONTRASENAS.md.');
    }
    if (!query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='equipment_credentials'")->fetchColumn()) {
        throw new InvalidArgumentException('Importá database/updates/03_contrasenas.sql en la base de MemTec.');
    }
    $ready = true;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkCsrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'credential_save') {
            $target = (string)($_POST['target'] ?? '');
            if (!preg_match('/^(room|equipment):([1-9][0-9]*)$/D', $target, $match)) {
                throw new InvalidArgumentException('Elegí una sala o un equipo.');
            }
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            if ($username === '' || mb_strlen($username) > 120 || $password === '' || strlen($password) > 4096) {
                throw new InvalidArgumentException('Ingresá un usuario de hasta 120 caracteres y una contraseña de hasta 4096 bytes.');
            }
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $encrypted = $nonce.sodium_crypto_secretbox($password, $nonce, $key);
            $equipmentId = $match[1] === 'equipment' ? (int)$match[2] : null;
            $roomId = $match[1] === 'room' ? (int)$match[2] : null;
            db()->beginTransaction();
            query('INSERT INTO equipment_credentials(equipment_id,room_id,username,secret) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE secret=VALUES(secret), id=LAST_INSERT_ID(id)', [$equipmentId,$roomId,$username,$encrypted]);
            audit('guardar','equipment_credentials',(int)db()->lastInsertId());
            db()->commit();
            flash('Contraseña guardada.');
            go('index.php?page=credentials&'.$match[1].'='.(int)$match[2]);
        }
        if ($action !== 'credential_reveal') throw new InvalidArgumentException('Acción inválida.');
        $id = (int)($_POST['id'] ?? 0);
        $cipher = query('SELECT secret FROM equipment_credentials WHERE id=?', [$id])->fetchColumn();
        if (!$cipher || strlen($cipher) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) throw new InvalidArgumentException('Registro inválido.');
        $length = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $plain = sodium_crypto_secretbox_open(substr($cipher,$length), substr($cipher,0,$length), $key);
        if ($plain === false) throw new InvalidArgumentException('Verificá la clave de cifrado del servidor.');
        audit('consultar','equipment_credentials',$id);
        $revealed = $id;
    }
} catch (InvalidArgumentException $ex) {
    $notice = $ex->getMessage();
} catch (PDOException $ex) {
    if (db()->inTransaction()) db()->rollBack();
    $notice = 'La operación no se pudo completar. Verificá el destino y la base de datos.';
}
require __DIR__.'/layout-top.php';
if ($notice !== '') echo '<p class="notice error">'.e($notice).'</p>';
if (!$ready) { require __DIR__.'/layout-bottom.php'; return; }
if (isset($_SESSION['flash'])) { echo '<p class="notice">'.e($_SESSION['flash']).'</p>'; unset($_SESSION['flash']); }
$rooms = query('SELECT id,name FROM rooms ORDER BY name')->fetchAll();
$equipment = query('SELECT id,code FROM equipment ORDER BY code')->fetchAll();
$sql = 'SELECT c.id,c.username,e.code,r.name FROM equipment_credentials c LEFT JOIN equipment e ON e.id=c.equipment_id LEFT JOIN rooms r ON r.id=c.room_id';
$params = [];
if ($selected) {
    $sql .= ' WHERE c.equipment_id=? OR c.room_id=(SELECT room_id FROM equipment WHERE id=?)';
    $params = [$selected,$selected];
} elseif ($room) {
    $sql .= ' WHERE c.room_id=? OR e.room_id=?';
    $params = [$room,$room];
}
?>
<section class="card"><h2>Asignar o actualizar una cuenta</h2>
<form method="post"><?=csrf()?><input type="hidden" name="action" value="credential_save">
<label>Sala o equipo<select name="target" required><option value="">Elegí el destino</option>
<optgroup label="Salas"><?php foreach ($rooms as $r): ?><option value="room:<?=(int)$r['id']?>" <?=$room==(int)$r['id']?'selected':''?>><?=e($r['name'])?></option><?php endforeach; ?></optgroup>
<optgroup label="Equipos"><?php foreach ($equipment as $eq): ?><option value="equipment:<?=(int)$eq['id']?>" <?=$selected==(int)$eq['id']?'selected':''?>><?=e($eq['code'])?></option><?php endforeach; ?></optgroup>
</select></label><label>Usuario<input name="username" maxlength="120" autocomplete="off" required></label>
<label>Contraseña<input type="password" name="password" autocomplete="new-password" required></label>
<p>Si el usuario ya existe en ese destino, se actualizará su contraseña.</p><button>Guardar contraseña</button></form></section>
<section class="card"><h2>Cuentas asignadas</h2>
<?php if ($selected || $room): ?><p><a href="index.php?page=credentials">Ver todas las cuentas</a></p><?php endif; ?>
<table><thead><tr><th>Asignación</th><th>Usuario</th><th>Contraseña</th></tr></thead><tbody>
<?php $rows = query($sql.' ORDER BY r.name,e.code,c.username',$params)->fetchAll(); foreach ($rows as $row): ?>
<tr><td><?=e($row['code'] !== null ? 'Equipo · '.$row['code'] : 'Sala · '.$row['name'])?></td><td><?=e($row['username'])?></td><td>
<?php if ($revealed === (int)$row['id']): ?><code><?=e($plain)?></code> <a href="?page=credentials&amp;equipment=<?=$selected?>&amp;room=<?=$room?>">Ocultar</a>
<?php else: ?><form method="post"><?=csrf()?><input type="hidden" name="action" value="credential_reveal"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button>Mostrar contraseña</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="3">Sin cuentas asignadas.</td></tr><?php endif; ?>
</tbody></table></section>
<?php require __DIR__.'/layout-bottom.php';
