# Base de datos y recorrido de una solicitud

El navegador solicita una página o envía un formulario a Apache. PHP valida la sesión, el permiso y los datos; consulta MariaDB mediante PDO y devuelve HTML. CSS presenta los datos y JavaScript mejora impresión y confirmaciones. El motor SQL guarda la información compartida, incluso después de reiniciar.

| Tabla | Relación |
|---|---|
| users | Autor de diagnósticos, mantenimientos, procedimientos y acciones |
| equipment | Entidad principal: código único y datos de la computadora |
| components | Muchos componentes pertenecen a un equipo |
| software | Muchos programas instalados pertenecen a un equipo |
| interfaces | Muchas interfaces pertenecen a un equipo |
| maintenance | Muchos mantenimientos pertenecen a un equipo y un autor |
| diagnostics | Muchos diagnósticos pertenecen a un equipo; autor y responsable de cierre |
| guides | Procedimientos compartidos asociados a un autor |
| downloads | Catálogo independiente; binarios alojados en el NAS |
| audit | Acciones por usuario; entidad, ID, detalle y fecha |
| login_attempts | Intentos fallidos para limitar ingresos repetidos |

Las claves foráneas impiden intervenciones sobre equipos inexistentes. No hay borrado en cascada del historial. Las contraseñas se guardan con `password_hash` y se comparan con `password_verify`.

## Archivos

- `public/index.php`: controlador de solicitudes y acciones.
- `app/bootstrap.php`: conexión SQL, sesión, permisos y funciones comunes.
- `app/catalog.php`: lista explícita de tablas y campos admitidos en formularios.
- `app/form.php`, `list.php`, `detail.php`: formularios, listados y ficha completa.
- `app/dashboard.php`, `reports.php`: consultas de indicadores.
- `public/assets/style.css`: identidad visual y adaptación a pantallas e impresión.
- `public/assets/app.js`: impresión, confirmación de anulación y prevención de doble clic.
- `database/schema.sql`: estructura de tablas.
- `database/guides.php`: contenido de los procedimientos iniciales.
- `bin/manage.php`: creación del esquema, administrador, recuperación de clave y demo opcional.

La bitácora no es un registro inalterable frente a un administrador del motor SQL: está protegida a nivel de aplicación. Si se requiere auditoría legal o resistencia a manipulación, hay que agregar almacenamiento externo y permisos específicos.
