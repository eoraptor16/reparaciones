# Modelo de datos de la mesa de ayuda

La base organiza la atención alrededor de `incidencias` (tickets) y conserva el origen de cada dato importante.

## Entidades

- **Cuentas y roles:** se conservan las tablas `administradores`, `departamentos` y `tecnicos_soporte`, que corresponden a los tipos de cuenta que utiliza actualmente el inicio de sesión. `roles_sistema` mantiene el catálogo común de roles (`admin`, `departamento`, `tecnico` y `sistema`). Los campos de autor/rol en mensajes, asignaciones e historiales se conservan como instantáneas para que la auditoría siga siendo legible aunque una cuenta cambie o se desactive.
- **Equipo de soporte:** `tecnicos_soporte` conserva las cuentas de los integrantes de Informática y su estado activo.
- **Tickets:** `incidencias` conserva asunto, descripción, urgencia, impacto, prioridad, estado, fechas y área solicitante. `categoria_id` relaciona cada ticket con `categorias_ticket`; `tipo_incidencia` se mantiene por compatibilidad con las vistas y los datos anteriores.
- **Asignaciones:** `asignaciones_incidencia` guarda cada asignación y su retiro, quién asignó y cuándo. Las reasignaciones no sobrescriben el historial previo.
- **Conversación y adjuntos:** `mensajes_ticket` conserva comentarios, respuestas, solicitudes de información y notas internas con autor y visibilidad. `adjuntos_tickets` mantiene el nombre, ubicación, tipo, tamaño, autor y fecha.
- **Evolución y acciones:** `historial_estados_incidencia` mantiene el registro especializado de transiciones. `historial_acciones_ticket` consolida una línea de tiempo legible que incluye creación, cambios de estado, asignaciones, mensajes, adjuntos, prioridad, repuestos y seguimientos.

## Conservación y migración

La migración `2026-12-04-000008_ModeloMesaAyuda` agrega los catálogos de roles y categorías, crea la referencia de categoría en los tickets y conserva la columna de texto anterior. Copia al historial unificado los eventos que ya tienen fecha y autor: estados, asignaciones, mensajes y adjuntos. También conserva repuestos y seguimientos; cuando el sistema antiguo no guardó quién realizó esos registros, la línea de tiempo lo indica como `No registrado` / `legacy`, sin inventar autoría. Los tickets existentes quedan vinculados a categorías usando su valor actual.

Las migraciones anteriores mantienen los datos de tickets y traducen los estados antiguos (`pendiente`, `en_proceso`, `finalizada`) al flujo nuevo. Los archivos adjuntos conservan su ruta actual; la migración no los mueve ni elimina. El catálogo no elimina categorías antiguas que ya aparezcan en los tickets.

Para una base existente, aplicar las migraciones pendientes con `php spark migrate`. Para una instalación desde cero, importar `app/Database/municipalidad_incidencias_db.sql` y luego aplicar las migraciones restantes. Antes de migrar una base con información importante, hacer una copia de seguridad.
