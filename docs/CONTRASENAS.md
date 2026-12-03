# Contraseñas por equipo y por sala

Aplicá los cambios de la rama en la instalación de MemTec. Para una base existente, importá `database/updates/03_contrasenas.sql` en phpMyAdmin. Las instalaciones nuevas incluyen la tabla en `database/schema.sql`.

Usá HTTPS en toda la aplicación y activá `'session_secure' => true` en `app/config.php`. PHP necesita la extensión sodium. En Ubuntu con Apache/PHP bajo el grupo www-data, creá la clave una sola vez:

```bash
sudo install -d -o root -g www-data -m 0750 /etc/memtec
sudo php -r 'umask(0077); $key=random_bytes(32); $f=fopen("/etc/memtec/credentials.key","xb"); if (!$f || fwrite($f,$key)!==32) exit(1); fclose($f);'
sudo chgrp www-data /etc/memtec/credentials.key
sudo chmod 0640 /etc/memtec/credentials.key
```

Guardá una copia protegida de esa clave por separado del respaldo SQL. La restauración requiere la clave original.

Ingresá como administrador. En **Contraseñas**, seleccioná una sala o un equipo y cargá una cuenta de prueba. Repetí el mismo destino y usuario para actualizarla. Desde la ficha de un equipo, abrí **Contraseñas** para ver sus cuentas propias y las compartidas por su sala actual. Comprobá que otro equipo de la misma sala vea solo las compartidas y las suyas. El botón **Mostrar contraseña** registra la consulta en Actividad. Verificá con un perfil técnico que la ruta directa devuelva acceso denegado.
