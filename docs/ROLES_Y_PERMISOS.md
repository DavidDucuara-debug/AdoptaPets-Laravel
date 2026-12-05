# Roles y permisos

Los roles están en la tabla `rol` y se asignan en `usuario_rol`. Las reglas se aplican en el servidor con *policies* de Laravel
(`app/Policies`) y con la regla `ver-reportes` (`AppServiceProvider`); ocultar un botón en pantalla nunca es la única protección.

| Capacidad | Visitante | Adoptante | Veterinario | Rescatista | Fundación | Administrador |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| Ver portada, catálogo y ficha de mascotas | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| Registrarse e iniciar sesión | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| Enviar solicitud de adopción | — | ✔ | — | — | ✔ (en nombre de un adoptante) | ✔ (en nombre de un adoptante) |
| Ver, editar y cancelar **sus** solicitudes | — | ✔ | — | — | — | — |
| Ver **todas** las solicitudes | — | — | — | — | ✔ | ✔ |
| Aprobar, rechazar y dar seguimiento al proceso | — | — | — | — | ✔ | ✔ |
| Eliminar solicitudes (sin proceso) | — | — | — | — | — | ✔ |
| Consultar el módulo de mascotas | — | — | ✔ | ✔ | ✔ | ✔ |
| Crear y editar mascotas | — | — | — | ✔ | ✔ | ✔ |
| Eliminar mascotas (sin solicitudes ni historial) | — | — | — | — | ✔ | ✔ |
| Reportes (pantalla, PDF y Excel) | — | — | — | — | ✔ | ✔ |
| API: catálogo público, login y registro | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| API: `/admin/mascotas` (gestión) | — | — | consulta | crea y edita | completo | completo |

## Dónde llega cada persona al iniciar sesión

- **Personal** (Administrador, Fundación, Rescatista, Veterinario): al **panel** (`/dashboard`).
- **Adoptante**: al **catálogo** (`/mascotas-disponibles`), o al formulario de solicitud si venía de pulsar "Solicitar adopción".

## Reglas adicionales de seguridad

- Un adoptante nunca ve los datos de contacto de otras personas, ni por la web ni por la API.
- Una cuenta `Inactivo` no puede iniciar sesión, y si se desactiva con la sesión abierta, esta deja de ser válida.
- Los tokens de la API pertenecen a la cuenta y dejan de valer al cerrar sesión o al desactivar la cuenta.
- Las contraseñas se guardan con bcrypt; el inicio de sesión se bloquea tras 5 intentos fallidos; la API limita las peticiones (10 por minuto en login y registro).
