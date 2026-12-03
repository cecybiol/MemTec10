# Verificación

## Comprobaciones automáticas

Antes de usar datos reales, ejecutá en una instalación de prueba:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
node --check public/assets/app.js
php tests/unit.php
```

La prueba HTTP requiere Python 3, una base **de pruebas** inicializada y un administrador creado. Deja equipos y usuarios QA en esa base. No se debe ejecutar sobre producción.

Para una prueba local de desarrollo, con PHP y MariaDB disponibles:

```bash
php -S 127.0.0.1:8080 -t public
```

En otra terminal, leé la clave sin incorporarla al historial del shell:

```bash
read -r -p 'Usuario administrador de pruebas: ' TEST_ADMIN_USER
read -r -s -p 'Contraseña: ' TEST_ADMIN_PASSWORD
export TEST_ADMIN_USER TEST_ADMIN_PASSWORD
python3 tests/http_smoke.py http://127.0.0.1:8080
unset TEST_ADMIN_USER TEST_ADMIN_PASSWORD
```

Comprueba acceso anónimo, inicio y cierre de sesión, secciones, CSRF, guardado relacional, duplicados, escape HTML, diagnóstico, anulación con conservación del historial, edición simultánea, roles y CSV. No sustituye la prueba sobre Apache/FPM y clientes reales.

## Prueba manual en la escuela

| Prueba | Resultado esperado |
|---|---|
| Acceder desde otra computadora por nombre local | Muestra el ingreso con logo y estilos |
| Usuario consulta intenta registrar datos | El servidor rechaza la acción |
| Usuario técnico intenta administrar cuentas | El servidor rechaza la acción |
| Registrar notebook, 2 memorias, 2 sistemas y 2 interfaces | Todos aparecen en su ficha |
| Cerrar navegador e ingresar desde otra computadora | Datos compartidos conservados |
| Dar de baja equipo con historial | Historial disponible, sin borrado |
| Editar un equipo desde dos sesiones | Segundo guardado de versión antigua rechazado |
| Diagnóstico sin resolución al marcar Resuelto | Solicita completar resolución |
| Registrar mantenimiento con fecha próxima | Aparece en agenda al entrar en próximos siete días |
| Anular mantenimiento sin motivo | Rechazado |
| Abrir procedimiento y buscar por una palabra | Contenido legible y encontrado |
| Abrir un programa desde Descargas | NAS entrega archivo correcto y con permisos esperados |
| Comparar SHA-256 del recurso NAS | Coincide con el valor publicado |
| Imprimir ficha / guardar PDF | Ficha legible sin menús de navegación |
| Acceder desde celular | Navegación y formularios utilizables |
| Acceder a /app/config.php desde web | No se sirve; DocumentRoot solo public/ |
| Reiniciar el servidor | Servicios activos y datos conservados |
| Restaurar respaldo en otra base | Tablas y registros recuperados |

Las pruebas de NAS, DNS local, HTTPS, Apache y reinicio deben realizarse en la infraestructura de la escuela.
# Verificación de las vistas por equipo

En una instalación de pruebas, con las variables `TEST_ADMIN_USER` y `TEST_ADMIN_PASSWORD` definidas, ejecutá:

```bash
python3 tests/http_views.py http://127.0.0.1:8080
```

Crea registros QA para verificar una fila por equipo, componentes retirados en el detalle, columnas por herramienta, historial de resultados repetidos, columnas estables entre páginas y fichas de mantenimiento con trabajos realizados y programados. No ejecutar en la base de producción. Complementa las pruebas generales siguientes.

