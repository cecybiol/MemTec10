## Actualización — Una fila por equipo y fichas de mantenimiento

Si ya aplicaste la actualización de fichas anterior, **solo reemplazá los archivos**, conservando `app/config.php`. Esta revisión de las vistas no necesita cambios adicionales de SQL. Leé [Actualizar fichas](docs/ACTUALIZACION_FICHAS.md).

- Hardware: una fila por equipo; CPU, RAM, placa madre, almacenamiento secundario, tarjetas de expansión y periféricos en columnas.
- Software: una fila por equipo y columnas por categoría.
- Diagnósticos: una fila por equipo; una columna por herramienta con su último resultado y acceso a todas las ejecuciones.
- Mantenimiento: una ficha por equipo con los trabajos realizados y los programados, separados dentro del detalle.
- Las vistas detalladas abren directamente la sección elegida. Las tablas mantienen visibles el equipo, los encabezados y el acceso al detalle al desplazarse.

## Actualización anterior — Fichas por equipo, pruebas y mantenimiento

La actualización anterior agregó campos de pruebas y programación de mantenimiento. Si el sistema avisa que faltan esos campos, seguí [Actualizar fichas](docs/ACTUALIZACION_FICHAS.md) e importá únicamente `ACTUALIZAR_FICHAS.sql`. No repitas la carga de datos ni importes el esquema completo.

Hardware y software se organizan en tablas por equipo y categoría. Las pruebas tienen programa, área y resultado. El mantenimiento permite programar acciones preventivas, correctivas y de mejora y registrar su realización. Incluye accesos al NAS y las descargas del servidor escolar.

## Actualización del 12/11/2026 — Salas y espacios

Para actualizar una instalación existente, seguir **docs/ACTUALIZACION_SALAS.md** e importar **database/migrate_rooms.sql** antes de usar el código nuevo. Conservar app/config.php del servidor. No volver a importar schema.sql en una base con datos.

Incluye salas/espacios, inventario por sala, más tipos de equipo, traslado desde la ficha y filtros combinados. Se conserva el historial de cada unidad.

# ET10 Equipos

Sistema local de inventario y mantenimiento para la Escuela Técnica N.º 10 “Martín Miguel de Güemes”, San Luis.

**PHP + MariaDB/MySQL + HTML + CSS + JavaScript**, sin frameworks, CDN ni servicios externos. Los datos se guardan en la base relacional del servidor; el navegador no almacena el inventario.

## Incluye

- Inicio de sesión, cambio de contraseña y perfiles administrador, técnico y consulta.
- Inventario de escritorios y notebooks, búsqueda, filtros, paginación de 20 registros y baja lógica.
- Varios componentes, programas e interfaces de red por computadora.
- Historial de mantenimiento HW/SW, repuestos, costos, responsable y próxima fecha.
- Diagnósticos con síntomas, pruebas, conclusión, prioridad y resolución.
- Agenda de mantenimientos vencidos o próximos siete días en el panel.
- Procedimientos editables y siete guías iniciales opcionales.
- Catálogo de programas con rutas al NAS, licencia, plataforma, versión y hash opcional.
- Informes, exportación CSV, impresión de ficha e informes como PDF desde el navegador.
- Registro de actividad; protección CSRF, consultas preparadas y contraseñas con hash.
- Escudo institucional extraído de un documento provisto por la docente; tipografía Consolas con alternativas locales.

## Empezar

1. Leé [Instalación](docs/INSTALACION.md).
2. Configurá `app/config.php` fuera de la carpeta pública.
3. Creá el esquema y tu administrador con `bin/manage.php`.
4. Configurá Apache para servir **solo `public/`**.
5. Ejecutá las verificaciones de [Pruebas](docs/PRUEBAS.md).

**El paquete no está instalado en el servidor de la escuela.** No incluye credenciales, datos reales de equipos ni programas del NAS. La demo es opcional y debe cargarse en una base de pruebas separada.

[Diseño, estructura de datos y mejoras](docs/PROPUESTA_Y_MEJORAS.md) · [Modelo de datos](docs/MODELO.md)
