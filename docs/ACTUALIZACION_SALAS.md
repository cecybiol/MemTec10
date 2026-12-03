# Actualización: salas y espacios

1. Hacer copia de seguridad de la base et10_equipos y del código actual.
2. En phpMyAdmin, seleccionar et10_equipos e importar database/migrate_rooms.sql. Es para MariaDB 10.6 o posterior y puede repetirse. NO importar schema.sql en una base existente.
3. Reemplazar los archivos del proyecto por los del ZIP, conservando app/config.php del servidor. El ZIP no incluye credenciales.
4. Ingresar a Salas y espacios. Cada ubicación anterior se recupera como sala; las ubicaciones vacías quedan en Sin asignar.
5. Abrir una sala y usar Registrar equipo en esta sala. Elegir tipo, código único, marca, modelo, serie y estado.
6. Para trasladar un equipo, editar su ficha y seleccionar otra sala. Conserva ID, componentes, diagnósticos y mantenimientos. La actividad guarda los valores anteriores y nuevos.
7. Cambiar el nombre de una sala actualiza la ubicación de sus equipos. No se eliminan salas ni equipos desde esta actualización.

Tipos: Escritorio (PC), Notebook, Impresora, Proyector, TV, Monitor, Teclado, Mouse, Parlantes, Periférico, Servidor, Router, Switch y Otro. Cada unidad tiene su propia ficha y código; no se usan cantidades agrupadas.
Los perfiles admin y tecnico registran salas y equipos; consulta solo visualiza.
El listado permite combinar sala, tipo, estado y búsqueda, y mantiene los filtros al paginar.
Para instalaciones nuevas usar el procedimiento original con schema.sql; no ejecutar la migración antes de instalar.
