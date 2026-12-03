# Validación de la entrega

Fecha: 29/10/2026.

Entorno de pruebas separado: PHP CLI 8.3.6, PDO MySQL, mbstring y MariaDB 10.11.14. El esquema se creó desde SQL; se cargó un administrador de prueba, siete procedimientos y tres equipos ficticios.

Resultado: comprobación de sintaxis de todos los archivos PHP sin errores; JavaScript validado con `node --check`; prueba de rutas NAS y escape HTML correcta; prueba HTTP de integración completada.

Casos verificados:

- Las páginas protegidas muestran ingreso al usuario anónimo.
- Inicio y cierre de sesión.
- Todas las secciones responden sin errores PHP.
- Escritura sin token CSRF rechazada.
- Equipo, hardware, software, interfaz, diagnóstico y mantenimiento guardados en MariaDB.
- Código/serie duplicados rechazados.
- Texto con etiquetas HTML escapado al mostrarlo.
- Resolución del diagnóstico y anulación del mantenimiento con conservación del registro original.
- Rechazo de guardado sobre una versión antigua de la ficha.
- Técnico sin acceso a usuarios y auditoría; consulta sin permiso de escritura.
- Rutas de descarga con intentos de subir directorios rechazadas.
- Exportación CSV.

Se revisó visualmente en navegador el HTML renderizado del ingreso y del panel con el logo institucional y los estilos locales. Los flujos funcionales se verificaron mediante solicitudes HTTP contra el servidor PHP y MariaDB.

No se verificaron en la infraestructura real: conexión y archivos del NAS, DNS escolar, Apache/FPM, HTTPS, permisos de carpetas, reinicio del servidor ni restauración de respaldos. La matriz de pruebas manuales indica cómo comprobarlos antes de habilitar el uso general.

Los registros y credenciales de prueba no están incluidos en el ZIP. El proyecto se entrega con configuración de ejemplo; cada instalación crea su administrador por terminal.


## Salas y espacios — 12/11/2026

Verificado con PHP 8.3 y MariaDB en base de pruebas aislada:
- Sintaxis de todos los PHP.
- Inicio/cierre de sesión, CSRF y permisos de admin, técnico y consulta.
- Registro de salas y equipos, código/serie únicos y escape HTML.
- Registro de componentes, software, redes, diagnósticos y mantenimientos.
- Traslado entre salas conservando el historial; filtro por sala y tipo.
- Cambio de nombre de sala sincronizado con las fichas.
- Rechazo de sala inexistente y control de versiones concurrentes.
- Migración del esquema anterior: ubicaciones existentes, vacías y con espacios; repetición sin duplicar salas; aceptación de TV y restricción de clave foránea.
- CSV y navegación de todas las secciones.

Estas pruebas no equivalen a instalación en el servidor escolar.
