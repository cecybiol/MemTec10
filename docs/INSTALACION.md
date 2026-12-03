# Instalación en el servidor escolar

## 1. Preparar el entorno

Requiere PHP 8.1 o superior, extensiones PDO MySQL y mbstring, MariaDB 10.6 o superior (o MySQL 8), Apache y un navegador actualizado. Los ejemplos usan Ubuntu Server 22.04 con PHP 8.1; si tu versión es distinta, adaptá el socket FPM.

```bash
sudo apt update
sudo apt install php8.1-fpm php8.1-cli php8.1-mysql php8.1-mbstring mariadb-server apache2 unzip
php -v
php -m
sudo systemctl enable --now mariadb php8.1-fpm apache2
```

No reinstales Apache ni alteres el VirtualHost de otros proyectos. Este sistema se instala en una carpeta y un sitio virtual propios. La carpeta del NAS conserva su configuración y permisos.

## 2. Copiar el proyecto

Descomprimí el ZIP. Copiá la carpeta `et10-equipos` a `/srv/et10-equipos`. Desde una PC con SSH también podés transferir el ZIP por SCP.

```bash
sudo mkdir -p /srv/et10-equipos
sudo cp -a et10-equipos/. /srv/et10-equipos/
sudo chown -R root:www-data /srv/et10-equipos
sudo find /srv/et10-equipos -type d -exec chmod 750 {} \;
sudo find /srv/et10-equipos -type f -exec chmod 640 {} \;
```

El servidor web solo necesita lectura del código. No uses permisos 777 ni lo hagas propietario del proyecto.

## 3. Crear la base y las cuentas de base de datos

Entrá con `sudo mariadb`. Elegí dos contraseñas nuevas y sustituí los marcadores del SQL. No copies literalmente los marcadores como contraseñas.

```sql
CREATE DATABASE et10_equipos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'et10_setup'@'127.0.0.1' IDENTIFIED BY 'REEMPLAZAR_CLAVE_SETUP';
GRANT ALL PRIVILEGES ON et10_equipos.* TO 'et10_setup'@'127.0.0.1';
CREATE USER 'et10_app'@'127.0.0.1' IDENTIFIED BY 'REEMPLAZAR_CLAVE_APP';
GRANT SELECT, INSERT, UPDATE, DELETE ON et10_equipos.* TO 'et10_app'@'127.0.0.1';
```

MariaDB puede seguir escuchando solo en `127.0.0.1`. Las computadoras de los alumnos acceden a PHP por navegador, sin conectarse directamente al motor SQL.

## 4. Configurar e inicializar

```bash
cd /srv/et10-equipos
sudo cp app/config.example.php app/config.php
sudo nano app/config.php
```

Primero indicá `db_user=et10_setup` y su contraseña. Comprobá `db_host`, `db_name` y `db_port`. Luego:

```bash
sudo php bin/manage.php install
sudo php bin/manage.php admin
sudo php bin/manage.php guides
```

El administrador se crea mediante preguntas por terminal. No existe usuario ni contraseña predeterminados. `install` requiere una base vacía; no es un sistema de migraciones para bases existentes. Ante una instalación interrumpida, usá otra base vacía o revisá las tablas con el administrador antes de repetir.

Volvé a editar `app/config.php` para usar **et10_app** y su contraseña de aplicación. Después, desde `sudo mariadb`:

```sql
DROP USER 'et10_setup'@'127.0.0.1';
```

El usuario de ejecución no necesita CREATE, ALTER ni DROP. Conservá el archivo de configuración fuera del alcance público, con permisos root:www-data y modo 640.

## 5. Configurar Apache

Copiá `deploy/apache.conf.example` a `/etc/apache2/sites-available/equipos.conf`. Ajustá el rango de red, el nombre local y la ruta del proyecto. El ejemplo usa **192.168.1.0/24**, que debe reemplazarse por la red real de la escuela.

```bash
sudo a2enmod proxy_fcgi setenvif
sudo a2ensite equipos.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
```

Comprobá que `/run/php/php8.1-fpm.sock` exista. El `DocumentRoot` debe apuntar exclusivamente a `/srv/et10-equipos/public`, nunca a la raíz del proyecto. No hace falta mod_rewrite ni .htaccess.

En el DNS local agregá `equipos.intra.test` con la IP del servidor. Para una prueba en un cliente podés agregar esa correspondencia a su archivo hosts. Ejemplo a adaptar:

```text
192.168.1.10 equipos.intra.test
```

Entrá a `http://equipos.intra.test`, iniciá sesión y creá usuarios desde Usuarios. Activá `display_errors=Off` y `log_errors=On` en la configuración FPM usada por este sitio. Un fallo del motor SQL debe investigarse en el registro de Apache/FPM.

Con HTTP, las credenciales viajan sin cifrar. Para protegerlas dentro de la red, incorporá HTTPS con un certificado confiable para los clientes y cambiá `session_secure` a `true`. Mientras se use HTTP debe permanecer `false`, de lo contrario el navegador no enviará la cookie de sesión.

## 6. Conectar las descargas al NAS

El sistema guarda metadatos; los binarios permanecen en el NAS. Un enlace SMB como `smb://...` no es una URL de descarga web apropiada para este catálogo.

1. Montá o identificá en el servidor una carpeta de programas del NAS con acceso de lectura.
2. Si el NAS ya tiene servicio HTTP/HTTPS, usá esa URL. Si no, el ejemplo `deploy/nas-alias.conf.example` permite servir una carpeta mediante Apache. Adaptá ruta y rango de red y ejecutá `apache2ctl configtest` antes de recargar.
3. En `app/config.php`, configurá por ejemplo `nas_base_url => 'http://nas.intra.test/programas'`, sustituyendo el nombre real.
4. En Descargas, registrá la ruta relativa, por ejemplo `diagnostico/memtest.iso`. El archivo debe existir en el NAS con ese nombre. No cargues la URL completa en ese campo.
5. Desde otra PC, comprobá la URL final. Verificá permisos, licencia y hash del archivo.

**Control de acceso:** la sesión del sistema protege el catálogo, pero los enlaces llevan al servicio del NAS. El NAS o Apache debe aplicar su propio control de acceso. El ejemplo de Alias autoriza a la subred indicada, no a cada usuario PHP. Si los archivos también deben requerir sesión individual, la siguiente mejora es un endpoint de descarga autenticado con almacenamiento fuera del DocumentRoot; no publiques directamente el Alias para ese caso.

El sistema no comprueba automáticamente existencia ni hash remoto, no sube archivos al NAS y no trae instaladores incluidos. Un NAS temporalmente caído no impide usar el inventario.

## 7. Cargar datos reales

- Comenzá con cinco equipos y validá con los alumnos el formato del código, las ubicaciones y los procedimientos.
- Creá cuentas personales; evitá cuentas técnicas compartidas para conservar responsables de intervenciones.
- `php bin/manage.php demo` carga tres equipos **ficticios** solo si el inventario está vacío. Usalo en una base de pruebas separada. No hay un botón de borrado masivo.
- Para recuperar una contraseña con acceso administrativo al servidor: `sudo php bin/manage.php reset-password`.

## 8. Copias de seguridad y continuidad

Respaldá el motor SQL y `app/config.php`; los binarios del NAS requieren su propia política. Para no dejar claves en comandos, configurá un archivo `/root/.my-et10.cnf` de modo 600 con una cuenta de respaldo autorizada y sección `[client]`. Ejemplo de copia:

```bash
sudo install -d -m 700 /root/respaldo-et10
sudo sh -c 'umask 077; mariadb-dump --defaults-extra-file=/root/.my-et10.cnf --single-transaction --no-tablespaces et10_equipos | gzip > /root/respaldo-et10/et10-$(date +%F).sql.gz'
```

La cuenta de respaldo requiere permisos adecuados para leer el esquema y datos. Verificá el código de salida de `mariadb-dump`; para automatizar usá un script con `set -o pipefail` en Bash y rotación. Copiá el respaldo a otro disco y probá su restauración en una base diferente. El comando de ejemplo no crea una automatización.

Después de reiniciar el servidor, verificá Apache, FPM, MariaDB, resolución DNS y disponibilidad del montaje NAS. No cambies las ACL del almacenamiento compartido sin coordinar con el grupo NAS.
