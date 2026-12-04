# Roles y cuentas de acceso

La aplicación distingue tres perfiles:

| Perfil | Acceso principal |
| --- | --- |
| **Departamento solicitante** | Crea tickets y consulta o actualiza únicamente los tickets de su propio departamento. |
| **Técnico de soporte** | Ingresa al panel de tickets de Informática para revisar y atender solicitudes. No puede administrar cuentas del equipo. |
| **Administrador del sistema** | Tiene las funciones de soporte y, además, administra las cuentas de los técnicos. |

El sistema permite hasta diez cuentas técnicas activas. El administrador puede crear cuentas, editar nombre/usuario/correo, cambiar contraseñas y desactivarlas. Las contraseñas de técnicos se guardan con `password_hash` y se comprueban con `password_verify`.

## Cuentas de demostración

Después de ejecutar las migraciones, se pueden cargar diez perfiles ficticios con:

```powershell
php spark db:seed TecnicosSoporteSeeder
```

Los usuarios son `soporte01` a `soporte10`; sus contraseñas iniciales siguen el patrón `DemoSoporteNN!2026`, sustituyendo `NN` por los dos dígitos del usuario. Por ejemplo, `soporte01` usa `DemoSoporte01!2026`. Los nombres y credenciales son solo datos de demostración; se pueden modificar desde **Equipo de soporte** después de iniciar sesión como administrador.
