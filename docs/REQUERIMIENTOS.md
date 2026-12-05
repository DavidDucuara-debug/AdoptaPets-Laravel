# Requerimientos y trazabilidad

Cada requerimiento indica dónde se cumple y qué prueba automática lo verifica. Las pruebas están en `tests/`.

## Requerimientos funcionales

| Código | Requerimiento | Dónde se cumple | Prueba |
|---|---|---|---|
| RF-01 | Una persona puede registrarse como adoptante (nombre, apellido, correo, celular y contraseña segura) | `/register` · `RegistrarAdoptante` | `Auth/RegistrationTest` · `Api/AuthApiTest` |
| RF-02 | Iniciar sesión con correo y contraseña; las cuentas inactivas no entran y se bloquean 5 intentos fallidos | `/login` · `UsuarioUserProvider` | `Auth/AuthenticationTest` |
| RF-03 | Cada persona llega a la página adecuada según su rol (el personal al panel, el adoptante al catálogo) | `User::rutaInicio()` | `Auth/AuthenticationTest` |
| RF-04 | Recuperar la contraseña con un enlace temporal | `/forgot-password` | `Auth/PasswordResetTest` |
| RF-05 | Editar los datos personales y cambiar la contraseña | `/settings/*` | `Settings/*` · `Api/AuthApiTest` |
| RF-06 | Consultar sin iniciar sesión el catálogo de mascotas disponibles, con filtro por especie y búsqueda | `/mascotas-disponibles` | `SitioPublicoTest` · `Api/CatalogoApiTest` |
| RF-07 | Ver la ficha de una mascota disponible; las adoptadas o en proceso no se muestran | `/mascotas-disponibles/{id}` | `SitioPublicoTest` |
| RF-08 | Registrar, consultar, editar y eliminar mascotas, con su publicación y foto | `/mascotas` · `MascotaService` | `MascotasTest` · `Api/MascotasAdminApiTest` |
| RF-09 | El estado de la publicación sigue al de la mascota | `Mascota::ESTADO_PUBLICACION` | `MascotasTest` |
| RF-10 | No se elimina una mascota con solicitudes o historial clínico | `MascotaService::eliminar` | `MascotasTest` · `Api/MascotasAdminApiTest` |
| RF-11 | Enviar una solicitud de adopción a una mascota disponible, sin duplicados | `/solicitudes/crear` · `SolicitudService` | `SolicitudesTest` · `Api/SolicitudesApiTest` |
| RF-12 | El adoptante consulta, edita (en revisión) y cancela sus solicitudes; no ve las de otras personas | `/solicitudes` | `SolicitudesTest` · `Api/SolicitudesApiTest` |
| RF-13 | El personal aprueba o rechaza solicitudes; al aprobar se reserva la mascota y se rechazan las demás solicitudes para ella | `/solicitudes/{id}` | `SolicitudesTest` |
| RF-14 | Dar seguimiento al proceso (visita domiciliaria y entrevista), finalizar la adopción o cancelar el proceso | `/solicitudes/{id}` | `SolicitudesTest` |
| RF-15 | Al finalizar, la mascota queda adoptada y su publicación cerrada (lo hace la base de datos) | Trigger `trg_finalizar_adopcion` | `SolicitudesTest` |
| RF-16 | No se aceptan solicitudes sobre mascotas no disponibles, ni desde la aplicación ni directamente en la base | Trigger `trg_validar_mascota_disponible` | `SolicitudesTest` |
| RF-17 | Reportes de adopciones por mes, mascotas por estado y especie, y solicitudes, con filtros | `/reportes` · `ReporteService` | `ReportesTest` |
| RF-18 | Exportar los reportes a PDF y Excel | `ReporteController` · `XlsxWriter` | `ReportesTest` · `Unit/XlsxWriterTest` |
| RF-19 | Permisos por rol (administrador, fundación, rescatista, veterinario y adoptante) | `app/Policies` | todas las pruebas de acceso |
| RF-20 | API REST con GET, POST, PUT y DELETE para catálogo, solicitudes, perfil y gestión de mascotas | `routes/api.php` | `tests/Feature/Api` |
| RF-21 | La aplicación móvil consume el catálogo, el registro, el login y las solicitudes de la API | App Flutter | `Api/CatalogoApiTest` (conserva el contrato) |

## Requerimientos no funcionales

| Código | Requerimiento | Cómo se cumple |
|---|---|---|
| RNF-01 | Seguridad de credenciales | bcrypt, cuentas inactivas sin acceso, bloqueo por intentos, tokens revocables |
| RNF-02 | Integridad de los datos | Llaves foráneas, triggers y procedimiento almacenado en MySQL |
| RNF-03 | Consistencia entre canales | Web y API comparten servicios, políticas y reglas |
| RNF-04 | Usabilidad | Interfaz en español, adaptable a pantallas pequeñas, mensajes claros y confirmaciones antes de eliminar |
| RNF-05 | Mantenibilidad | Servicios y componentes reutilizables, estructura estándar de Laravel |
| RNF-06 | Calidad verificable | 164 pruebas automáticas sobre una base aislada y ejecución en GitHub Actions |
| RNF-07 | Instalación reproducible | `database/sql/adopcion_mascotas.sql`, `.env.example` y el README paso a paso |
