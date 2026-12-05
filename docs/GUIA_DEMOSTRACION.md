# Guía de demostración (≈ 15 minutos)

Antes de empezar: MySQL iniciado, `php artisan serve` y `npm run dev` corriendo, el navegador en una ventana de incógnito y Postman abierto.
Contraseña de todas las cuentas: `Adopta123`.

## 1. Sitio público (2 min)
1. `http://127.0.0.1:8000`: portada con la mascota destacada y las cifras reales.
2. **Ver perfiles**: filtra por Perros y Gatos y busca por nombre.
3. Abre una mascota: ficha con sus datos.

## 2. Registro y primera solicitud (3 min)
1. En la ficha, **Solicitar adopción** sin sesión → el login explica por qué (muestra el nombre de la mascota).
2. **Registrarse** con una cuenta nueva → llega directo al formulario de solicitud con la mascota elegida y un mensaje de bienvenida.
3. Envía la solicitud → queda *En revisión*. Muestra el menú de la persona (Mis solicitudes, Mi perfil).

## 3. Gestión como administrador (5 min) — `sofia.lopez@mail.com`
1. Panel con cifras reales y solicitudes recientes.
2. **Mascotas**: crea una con foto, edítala, intenta eliminar una con solicitudes (se niega con un mensaje).
3. **Solicitudes**: abre la solicitud nueva → **Aprobar**. La mascota pasa a *En proceso* y desaparece del catálogo público.
4. Registra la visita, marca la entrevista como *Aprobado* y **Finalizar adopción**. La mascota queda *Adoptado*:
   ese cambio lo hace el trigger de la base de datos, no el código.

## 4. Reportes (1 min)
**Reportes** → filtra por fechas → descarga el PDF y el Excel.

## 5. API y aplicación móvil (3 min)
1. Postman: ejecuta los logins y recorre las carpetas; señala los códigos 201, 204, 409 y 403.
2. La app móvil: catálogo, filtro, registro, inicio de sesión y envío de una solicitud; la solicitud aparece en la web.

## 6. Calidad y control de versiones (1 min)
1. `php artisan test` → **164 passed**.
2. Historial de commits en GitHub y pestaña *Actions*.

## Puntos que conviene explicar
- **Una sola lógica para web y móvil:** los servicios en `app/Services` los usan las pantallas y la API.
- **Reglas dentro de la base de datos:** aunque alguien se salte la aplicación, el trigger impide solicitar una mascota no disponible.
- **Seguridad:** permisos en el servidor, bloqueo por intentos, tokens que dejan de valer si se desactiva la cuenta.
- **Las pruebas no tocan los datos reales:** usan una copia y se abortan si detectan la base real.

## Si algo falla durante la demostración
- Página sin estilos → ejecuta `npm run dev` (o `npm run build`).
- Error de conexión → inicia MySQL en XAMPP.
- Fotos que no cargan → `php artisan storage:link`.
- Datos desordenados → vuelve a importar `database/sql/adopcion_mascotas.sql` y repite `usuarios:reiniciar-claves` y el seeder.
