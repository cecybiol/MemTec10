# Actualización: una fila por equipo y fichas de mantenimiento

## Si ya aplicaste la actualización anterior de fichas

Esta revisión cambia las vistas y conserva las tablas y relaciones existentes. **No requiere importar otro SQL.**

1. Guardá una copia de la carpeta actual del sistema.
2. Copiá el contenido de `et10-equipos/` del ZIP sobre tu instalación actual, reemplazando los archivos. Conservá **app/config.php**: contiene tu conexión y no se incluye en el paquete.
3. Recargá la página. El CSS y JavaScript tienen una versión nueva para que el navegador actualice su copia. También podés usar **Ctrl+F5**.

No borres la base ni vuelvas a importar el relevamiento. No importes `database/schema.sql` sobre una base existente.

## Si el sistema avisa «Falta actualizar la base de datos»

Este aviso indica que todavía no se aplicó la actualización anterior de fichas. Exportá una copia de la base desde phpMyAdmin y luego seleccioná **et10_equipos → Importar → ACTUALIZAR_FICHAS.sql**. Ese SQL está en la raíz del ZIP y es el mismo que `database/updates/02_fichas_tablas.sql`. Usá uno solo y recargá la página. Debe terminar con **ACTUALIZACION DE FICHAS COMPLETADA**.

No se crean nuevos equipos ni se repite la importación. El SQL existente agrega los campos de pruebas y programación del mantenimiento; conserva los identificadores y relaciones. No hace falta ejecutarlo nuevamente si ya lo aplicaste.

## Cómo se ve ahora

### Hardware

Una fila por equipo, con las columnas:

| Equipo / sala | CPU | Memoria RAM | Placa madre | Almacenamiento secundario | Tarjetas de expansión | Periféricos | Vista detallada |
| --- | --- | --- | --- | --- | --- | --- | --- |

Cada celda resume los componentes actuales. Si hay varios, muestra hasta dos y el acceso a los restantes. Los componentes retirados, los números de serie, fechas, especificaciones completas, fuentes y otros componentes se consultan en **Ver detalle**. «Sin relevar» indica que no hay información cargada; no significa que el componente no exista.

Se reconoce la categoría anterior «Video» como tarjeta de expansión y se conservan los nombres de categorías anteriores al visualizar y editar. No se deducen modelos o capacidades que no figuren en la fuente.

### Software

Una fila por equipo, con columnas para S.O., oficina, programación, sistema, navegación y específicos. El detalle reúne los programas con versión, licencia, instalación y observaciones.

### Diagnósticos

Una fila por equipo. MemTest86, CrystalDiskInfo y sensors tienen su columna de referencia; se agregan columnas para las demás herramientas registradas, incluidas herramientas propias. Si no hay una ejecución, se muestra **Sin prueba registrada**: no se inventan resultados.

Cada celda muestra el **último resultado por fecha**, su evaluación y la cantidad de ejecuciones. Las repeticiones de una misma herramienta permanecen dentro de la misma celda y su historial se consulta en **Ver detalle**. Si no se registró un valor medido, la celda identifica el texto como conclusión registrada. Los nombres MemTest86/memtest y sensors/lm-sensors se agrupan para no duplicar columnas.

Las columnas son las mismas al avanzar de página manteniendo los filtros. La ficha detallada muestra todas las ejecuciones con sus fechas, programas, mediciones, estado y evidencia.

### Mantenimiento

Una ficha por equipo, incluso si todavía no tiene trabajos. La tarjeta muestra las cantidades, el último mantenimiento realizado y el próximo programado. **Ver ficha de mantenimiento** abre únicamente el mantenimiento de esa unidad, dividido en:

- Programados y en curso: fechas, tareas y acceso para actualizar/completar.
- Historial de realizados: fecha real, tipo, trabajo, resultado y responsable.
- Registros anulados: conservados en un bloque desplegable.

Desde la ficha se puede **Programar mantenimiento** o **Registrar realizado**. Un trabajo programado no recibe una fecha realizada automáticamente. Los tipos siguen siendo preventivo, correctivo y de mejora. Los trabajos realizados conservan su historial y no se sobrescriben.

## Filtros y detalle

Las secciones permiten filtrar por sala y equipo y buscar contenido. El filtro de estado selecciona equipos con al menos un registro en ese estado; cada ficha sigue reuniendo todo el historial de su equipo.

En las matrices, los encabezados, el equipo y el acceso al detalle permanecen visibles al desplazarse. La vista detallada abre la sección elegida, con pestañas para ir a otros datos o a la ficha completa. Los textos originales y las fuentes quedan disponibles dentro del detalle.

Se conservan los enlaces al NAS y a las descargas del servidor escolar.

## Comprobaciones realizadas

Se probó sobre una base aislada con los 63 equipos y 322 registros relacionados importados. Se verificaron las cantidades, la migración anterior repetible, una fila por equipo, columnas de hardware, componentes retirados, resultados repetidos por fecha, herramientas nuevas, columnas estables al paginar y equipos sin pruebas.

Se comprobó una sola ficha de mantenimiento por equipo, la separación entre programados y realizados, la próxima tarea por fecha, el alta y cierre, permisos, protección del historial y ediciones simultáneas. También se ejecutaron las pruebas de navegación, seguridad y sintaxis PHP. La instalación local de la escuela no fue modificada.

## PHP de XAMPP

Desde la carpeta del proyecto, si utilizás el servidor de desarrollo:

```bash
/opt/lampp/bin/php -S 127.0.0.1:8080 -t public
```

Abrí `http://127.0.0.1:8080/`. También sirve la configuración de Apache existente que publica `public/`.
