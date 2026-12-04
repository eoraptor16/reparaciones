# Acceso y protección básica

## Acceso por rol

- Las cuentas de departamentos solo consultan, comentan, reabren o cierran tickets asociados a su propio departamento. Las rutas de detalle y descarga vuelven a validar esa propiedad en el servidor.
- Administradores y técnicos pueden atender tickets. La administración de las cuentas técnicas y la asignación/reasignación quedan reservadas al rol admin; la acción de tomar un ticket está reservada al rol tecnico.
- Los adjuntos se entregan únicamente desde rutas autenticadas y se comprueba que el archivo resuelto permanezca dentro del directorio privado writable/uploads/tickets.
- Las áreas solo reciben mensajes públicos. Las notas internas se consultan desde las pantallas de soporte; los registros antiguos de seguimiento, que no guardan autor ni nivel de visibilidad, no se exponen al área.

## Credenciales y sesión

La migración 2026-12-04-000010_ProteccionCredenciales convierte las contraseñas existentes de administradores y departamentos a hashes compatibles con password_verify. Las cuentas técnicas ya usan hash. Aplicar todas las migraciones pendientes antes de iniciar sesión con las cuentas existentes. La migración no puede revertir las contraseñas a texto original.

Al autenticar, la sesión cambia de identificador; la regeneración elimina la sesión anterior. Las cookies quedan marcadas como HTTP only y SameSite Lax; Secure se activa en el entorno production, que debe publicarse sobre HTTPS.

## Formularios y contenido

La protección CSRF está activada globalmente para solicitudes POST y los formularios de la aplicación incluyen su token. Los mensajes, nombres y datos de adjuntos se escapan al mostrarse; el nombre descargado se reduce a un nombre de archivo simple.

Las notas internas no generan avisos al departamento. La consulta pública filtra explícitamente por visibilidad, además de limitar los tickets por propietario.
