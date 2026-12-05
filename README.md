# ADOPTAPETS

Plataforma web de **adopción responsable de mascotas**. Las personas conocen a las mascotas disponibles, crean una cuenta y envían una
solicitud; el equipo de la fundación la revisa, acompaña el proceso (entrevista y visita al hogar) y registra la adopción.
Incluye una **API REST** que consume una **aplicación móvil en Flutter**.

> Proyecto académico — módulos de autenticación, CRUD, API REST, reportes, integración y control de versiones.

## Qué puede hacer cada persona

| Quién | Qué hace |
|---|---|
| **Visitante** | Ve la portada, el catálogo con filtros y la ficha de cada mascota; se registra o inicia sesión |
| **Adoptante** | Envía solicitudes de adopción, las edita o cancela mientras están en revisión y sigue su estado |
| **Rescatista / Veterinario** | Consulta (y el rescatista registra y edita) las mascotas |
| **Fundación / Administrador** | Gestiona mascotas y publicaciones con foto, aprueba o rechaza solicitudes, da seguimiento al proceso, finaliza adopciones y descarga reportes en PDF y Excel |

Detalle completo en [docs/ROLES_Y_PERMISOS.md](docs/ROLES_Y_PERMISOS.md).

## Tecnologías

- **Laravel 12** con **Livewire 4** y **Volt** (interfaz reactiva), **Flux UI** y **Tailwind CSS 4**
- **MySQL** (con triggers y procedimientos almacenados), **Laravel Sanctum** (tokens de la API)
- **dompdf** (reportes en PDF) y un generador propio de `.xlsx` (reportes en Excel)
- **PHPUnit**: 164 pruebas automáticas · **GitHub Actions** para ejecutarlas
- **Flutter** (aplicación móvil, en su propia carpeta/repositorio)

## Requisitos

- PHP **8.2 o superior** con las extensiones `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `curl` y `dom` (probado con PHP 8.5)
- Composer 2, Node.js 20+ y npm
- MySQL 8 o MariaDB 10.4+ (por ejemplo, el de XAMPP)

## Instalación

Los comandos están pensados para Windows con XAMPP (PowerShell); en Linux o macOS son los mismos cambiando las rutas.

```powershell
# 1. Descargar el proyecto
git clone https://github.com/DavidDucuara-debug/AdoptaPets-Laravel.git
cd AdoptaPets-Laravel

# 2. Dependencias
composer install
npm install
npm run build

# 3. Configuración
copy .env.example .env
php artisan key:generate
```

**4. Crear la base de datos.** Con MySQL iniciado, importa el archivo `database/sql/adopcion_mascotas.sql`
(crea la base `adopcion_mascotas` con sus tablas, datos de ejemplo, triggers y procedimientos):

- **phpMyAdmin:** pestaña *Importar* → elegir el archivo → *Continuar*. **o**
- **Consola:** `& "C:\xampp\mysql\bin\mysql.exe" -u root -e "source C:/ruta/al/proyecto/database/sql/adopcion_mascotas.sql"`

```powershell
# 5. Tablas propias de Laravel (recuperación de contraseña y tokens de la API)
php artisan migrate

# 6. Datos de demostración
php artisan usuarios:reiniciar-claves     # deja a todos los usuarios con la clave Adopta123
php artisan db:seed --class=MascotasDemoSeeder   # agrega 5 mascotas al catálogo
php artisan storage:link                  # permite ver las fotos subidas

# 7. Ejecutar (dos terminales)
php artisan serve
npm run dev
```

Abre **http://127.0.0.1:8000**.

> En Windows no uses `composer run dev`: incluye herramientas que no funcionan allí. Usa los dos comandos de arriba.
> Si cambias el usuario o la contraseña de MySQL, ajústalos en `DB_USERNAME` y `DB_PASSWORD` del archivo `.env`.

## Usuarios de prueba

Todos con la contraseña **`Adopta123`** (la deja el comando `usuarios:reiniciar-claves`).

| Rol | Correo | Entra a |
|---|---|---|
| Administrador | `sofia.lopez@mail.com` | Panel de gestión |
| Veterinario | `carlos.ramirez@mail.com` | Panel (solo consulta de mascotas) |
| Rescatista | `maria.gomez@mail.com` | Panel (crea y edita mascotas) |
| Adoptante | `andres.munoz@mail.com` | Catálogo |
| Cuenta inactiva | `diego.herrera@mail.com` | **No puede entrar** (a propósito) |

También puedes crear una cuenta nueva desde **Registrarse**: queda como adoptante.
Los correos de recuperación de contraseña no se envían: se escriben en `storage/logs/laravel.log`.

## Estructura del proyecto

```
app/
  Actions/Auth/        RegistrarAdoptante (registro compartido por la web y la API)
  Auth/                Proveedor de autenticación por correo, solo cuentas activas
  Http/Controllers/    API REST (Api/) y exportación de reportes
  Http/Resources/      Formato JSON de la API
  Models/              Eloquent: User (tabla usuario), Persona, Mascota, Publicacion, Solicitud, ...
  Policies/            Permisos por rol (mascotas y solicitudes)
  Services/            MascotaService, SolicitudService, ReporteService (lógica de negocio compartida)
  Support/             XlsxWriter (genera archivos Excel sin librerías)
database/
  sql/                 adopcion_mascotas.sql  (esquema, datos, triggers y procedimientos)
  seeders/             MascotasDemoSeeder
resources/views/
  livewire/            Pantallas (Volt): publico/, auth/, mascotas/, solicitudes/, reportes/, settings/
  components/          Layouts y piezas reutilizables
routes/                web.php · api.php · auth.php
tests/                 Feature/ (web y API) · Unit/
docs/                  Documentación (ver abajo)
postman/               Colección de pruebas de la API
```

**Arquitectura.** La lógica de negocio vive en `app/Services`, y tanto las pantallas Livewire como los controladores de la API la usan.
Así una regla (por ejemplo, "no se puede eliminar una mascota con solicitudes") se escribe una sola vez y se cumple igual desde la web
y desde la app móvil. Las reglas críticas de adopción también están protegidas en la propia base de datos con triggers.

## API REST

17 rutas bajo `/api`, con GET, POST, PUT y DELETE y códigos HTTP correctos (200, 201, 204, 401, 403, 404, 409, 422).
Documentación en [docs/API.md](docs/API.md) y colección de Postman en [`postman/AdoptaPets.postman_collection.json`](postman/AdoptaPets.postman_collection.json)
(28 peticiones con pruebas automáticas).

## Pruebas automáticas

Las pruebas usan una **copia** de la base (`adopcion_mascotas_test`); nunca tocan la base real, y se aborta si la conexión no termina en `_test`.

```powershell
# Crear la copia (una sola vez)
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "DROP DATABASE IF EXISTS adopcion_mascotas_test; CREATE DATABASE adopcion_mascotas_test CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
$dump = "$env:TEMP\adopcion_dump.sql"
& "C:\xampp\mysql\bin\mysqldump.exe" -u root --routines --triggers --result-file=$dump adopcion_mascotas
$origen = $dump -replace '\\','/'
& "C:\xampp\mysql\bin\mysql.exe" -u root adopcion_mascotas_test -e "source $origen"

# Ejecutar
php artisan test
```

Resultado esperado: **164 passed**. Cubren autenticación, mascotas, solicitudes (incluido el flujo completo de adopción y los triggers),
API, reportes, sitio público y unidades.

## Aplicación móvil (Flutter)

La app consume la API anterior (catálogo, registro, inicio de sesión y envío de solicitudes).

- **Emulador de Android:** funciona sin cambios, apunta a `http://10.0.2.2:8000/api`.
- **Navegador:** `flutter run -d chrome --dart-define=API_URL=http://127.0.0.1:8000/api`
- **Celular real:** `php artisan serve --host=0.0.0.0` y `--dart-define=API_URL=http://IP_DEL_PC:8000/api`

## Cumplimiento de la rúbrica

| # | Indicador | Dónde está |
|---|---|---|
| 1 | Autenticación con credenciales y sesiones seguras | `routes/auth.php`, `app/Auth`, `resources/views/livewire/auth`, `tests/Feature/Auth` |
| 2 | CRUD completo | Mascotas (`livewire/mascotas`) y Solicitudes (`livewire/solicitudes`) |
| 3 | API REST (GET, POST, PUT, DELETE) | `routes/api.php`, `app/Http/Controllers/Api`, [docs/API.md](docs/API.md), Postman |
| 4 | Integración frontend, backend, base de datos y servicios | Servicios compartidos, triggers, API consumida por la app móvil |
| 5 | Reportes tabulares y exportables | `/reportes` (pantalla, PDF y Excel) |
| 6 | Componente móvil integrado a PHP | Aplicación Flutter que consume la API |
| 7 | Control de versiones | Historial de commits de este repositorio |

Ver también [docs/REQUERIMIENTOS.md](docs/REQUERIMIENTOS.md), que enlaza cada requerimiento con su pantalla y su prueba.

## Documentación

- [Requerimientos y trazabilidad](docs/REQUERIMIENTOS.md)
- [Base de datos y diagrama entidad-relación](docs/BASE_DE_DATOS.md)
- [Roles y permisos](docs/ROLES_Y_PERMISOS.md)
- [API REST](docs/API.md)
- [Guía de demostración](docs/GUIA_DEMOSTRACION.md)

## Seguridad

Contraseñas con bcrypt · protección CSRF · bloqueo tras 5 intentos fallidos · cuentas inactivas sin acceso · permisos aplicados en el servidor ·
tokens de la API revocados al cerrar sesión o desactivar la cuenta · validación de todos los datos de entrada · el archivo `.env` no se versiona.
Para publicar el sistema se debe poner `APP_DEBUG=false` y usar HTTPS.

## Equipo

David Ducuara - Developer team
Sofia Rincón - Developer team
Cristian Rayo - Scrum master / Developer team
