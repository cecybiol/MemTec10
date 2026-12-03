<?php
// Copiar a config.php. Este archivo queda FUERA del DocumentRoot.
return [
 // Opcional: socket local de MariaDB. Si está definido, tiene prioridad sobre host/puerto.
 // 'db_socket' => '/run/mysqld/mysqld.sock',
 'db_host' => '127.0.0.1', 'db_port' => 3306,
 'db_name' => 'et10_equipos', 'db_user' => 'et10_app', 'db_pass' => 'CAMBIAR',
 'timezone' => 'America/Argentina/San_Luis',
 'session_secure' => false, // true cuando el sitio use HTTPS
 'session_timeout' => 1800,
 // URL HTTP/HTTPS del NAS. Vacío: catálogo visible, descargas deshabilitadas.
 'nas_base_url' => 'http://tallers.esc10sl.edu.ar/descargas/',
 'nas_management_url' => 'http://tallers.esc10sl.edu.ar/gestion-nas/',
];
