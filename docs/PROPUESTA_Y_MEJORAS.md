# Propuesta funcional y mejoras

## Objetivo

Centralizar el relevamiento y la historia técnica de computadoras de escritorio y notebooks de la escuela. Cada equipo tiene un código único y una ficha que permite continuar el trabajo entre alumnos, docentes y cursos.

## Secciones implementadas

| Sección | Información / acciones |
|---|---|
| Panel | Cantidades de equipos, operativos, diagnósticos pendientes y mantenimientos vencidos o próximos |
| Equipos | Código, tipo, marca, modelo, serie, ubicación, responsable, estado, compra, garantía y notas |
| Hardware | Varios componentes por equipo: CPU, placa, RAM, discos, fuente, pantalla, batería y periféricos; serie, instalación y retiro |
| Software | Programa, versión, categoría, licencia, instalación y observaciones; se admiten varios sistemas operativos |
| Redes | Varias interfaces por equipo: MAC, IP, DHCP/estática, máscara, gateway, DNS, hostname, VLAN y puerto |
| Diagnósticos | Síntoma, pruebas medibles, conclusión, prioridad, estado, resolución y autor del cierre |
| Mantenimientos | Fecha, autor, HW/SW/mixto, preventivo/correctivo, trabajo, resultado, repuestos, costo y próxima fecha |
| Ayuda | Procedimientos en texto plano, buscables y editables por administrador |
| Descargas | Programa, versión, plataforma, licencia, ruta NAS y SHA-256 opcional |
| Informes | Estados, ubicación, costos, equipos con más intervenciones, CSV e impresión PDF |
| Administración | Usuarios, roles, deshabilitación y actividad |

## Perfiles

| Acción | Administrador | Técnico | Consulta |
|---|---|---|---|
| Consultar fichas, guías, descargas e informes | Sí | Sí | Sí |
| Exportar inventario | Sí | Sí | Sí |
| Registrar / editar equipos, HW, SW y redes | Sí | Sí | No |
| Agregar mantenimientos y diagnósticos | Sí | Sí | No |
| Resolver diagnósticos | Sí | Sí | No |
| Anular un mantenimiento con motivo | Sí | No | No |
| Gestionar guías, programas y cuentas | Sí | No | No |
| Consultar auditoría | Sí | No | No |

Para prácticas con aprobación docente, una versión futura puede incorporar un perfil alumno con borradores y validación del docente. La versión actual asigna autoría, pero no implementa ese circuito de aprobación.

## Decisiones de funcionamiento

- Baja lógica de equipos: conserva las intervenciones previas. Código y serie única, cuando se informa, evitan duplicados.
- No se borran ni sobrescriben mantenimientos. El administrador puede anular un registro incorrecto indicando motivo y crear otro.
- No se sobrescriben diagnósticos. Se registra el caso y luego su resolución. Un caso nuevo se carga por separado.
- Resolver un diagnóstico no cambia por sí solo el estado del equipo; el técnico verifica la operatividad y actualiza su ficha.
- Una pieza reemplazada se marca con fecha de retiro; se agrega otra fila para el nuevo componente.
- La fecha próxima es una agenda, no una orden de trabajo con asignación. El panel toma el último mantenimiento válido por equipo y área, ordenado por fecha realizada e ID. Si ese registro no tiene próxima fecha, no genera recordatorio para esa área. HW, SW y Mixto se consideran áreas separadas.
- MAC única para evitar duplicación de interfaces. Una IP dinámica puede repetirse históricamente y no tiene restricción de unicidad. Las alertas de IP estática duplicada quedan como mejora.
- Los cambios de hardware/software/red se registran en auditoría; para conservar la historia física de una pieza, usá su fecha de retiro y un nuevo registro.
- Fichas con control de versión: si dos usuarios editan al mismo tiempo un equipo, se rechaza el segundo guardado hasta recargar.
- No se almacenan contraseñas de sistemas operativos, Wi-Fi, cuentas del NAS ni claves de licencias en las fichas.
- Todo el contenido del sitio se sirve localmente. El catálogo NAS requiere acceso de red a su servicio web.

## Mejoras propuestas para próximas etapas

| Prioridad | Mejora | Beneficio |
|---|---|---|
| Alta | Etiquetas QR con enlace estable a cada ficha | Abrir el equipo desde el celular sin buscar el código |
| Alta | Orden de trabajo con responsable, vencimiento y estado | Distribuir tareas entre grupos y medir plazos |
| Alta | Perfil alumno y aprobación docente | Revisar registros antes de incorporarlos definitivamente |
| Alta | Respaldo programado y restauración comprobada | Recuperar la información ante falla del disco |
| Alta | HTTPS interno | Cifrar sesiones y credenciales |
| Media | Adjuntos protegidos: fotos y resultados SMART / MemTest | Respaldar diagnósticos con evidencia |
| Media | Importación CSV con validación previa y vista de duplicados | Agilizar el relevamiento inicial |
| Media | Stock de repuestos vinculado a cada intervención | Descontar insumos y planificar compras |
| Media | Historial de movimientos, préstamos y responsables | Saber dónde estuvo cada notebook y quién la retiró |
| Media | Estados de instalación / desinstalación de software | Mantener una historia explícita de versiones retiradas |
| Media | Detección de IP estática duplicada por segmento | Prevenir conflictos de red |
| Media | Alertas de garantía, batería, discos y mantenimiento por sector | Priorizar equipos con riesgo o cobertura vigente |
| Media | Descarga autenticada desde almacenamiento protegido | Aplicar permisos por usuario también a los archivos |
| Baja | Agente de relevamiento local con aprobación y firma | Automatizar inventario sin ejecutar comandos desde la web |
| Baja | Indicadores de fallas repetidas y costo de reparación | Fundamentar renovación del parque informático |

Estas mejoras no están incluidas como funciones terminadas en esta entrega. El respaldo y HTTPS se documentan para que el administrador pueda configurarlos en la infraestructura real.

## Organización del trabajo con alumnos

1. Relevamiento: acuerdan códigos y completan cinco equipos piloto.
2. Hardware y software: registran componentes y versiones, verificando datos medidos.
3. Redes: documentan interfaces y conectividad sin modificar direcciones sin autorización.
4. Mantenimiento: crean diagnóstico, realizan intervención supervisada y registran pruebas finales.
5. Documentación y NAS: revisan procedimientos, licencias, nombres de archivos y hashes.
6. Validación: otro grupo verifica la ficha y reproduce las pruebas registradas.
