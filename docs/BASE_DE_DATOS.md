# Base de datos

Base `adopcion_mascotas` (MySQL, `utf8mb4`). Se crea importando [`database/sql/adopcion_mascotas.sql`](../database/sql/adopcion_mascotas.sql).
Contiene **19 tablas del dominio**, 3 funciones, 2 procedimientos almacenados y 2 triggers.

Laravel agrega solo 3 tablas propias mediante migraciones: `migrations`, `password_reset_tokens` y `personal_access_tokens` (tokens de la API).

## Diagrama entidad-relación

```mermaid
erDiagram
    persona ||--o| adoptante : "es"
    persona ||--o| veterinario : "es"
    persona ||--o| rescatista : "es"
    persona ||--o{ usuario : "tiene cuenta"
    especialidad ||--o{ veterinario : "tiene"
    usuario ||--o{ usuario_rol : "tiene"
    rol ||--o{ usuario_rol : "asigna"
    rol ||--o{ rol_permiso : "concede"
    permiso ||--o{ rol_permiso : "incluye"
    fundacion ||--o{ mascota : "acoge"
    rescatista ||--o{ mascota : "rescata"
    mascota ||--o{ publicacion : "se publica en"
    mascota ||--o{ registro_clinico : "tiene"
    motivo ||--o{ registro_clinico : "justifica"
    veterinario ||--o{ registro_clinico : "atiende"
    publicacion ||--o{ solicitud_adopcion : "recibe"
    adoptante ||--o{ solicitud_adopcion : "envía"
    solicitud_adopcion ||--o| proceso_adopcion : "origina"
    resultado_entrevista ||--o{ proceso_adopcion : "califica"
    proceso_adopcion ||--o{ historial_adopcion : "termina en"
    persona {
        int id_persona PK
        varchar nombre
        varchar apellido
        varchar correo_electronico
        varchar telefono
        varchar direccion
        varchar ciudad
    }
    adoptante {
        int id_persona PK, FK
        varchar ocupacion
        varchar tipo_vivienda
    }
    especialidad {
        int id_especialidad PK
        varchar nombre
    }
    veterinario {
        int id_persona PK, FK
        int id_especialidad FK
        varchar numero_tarjeta_profesional
    }
    rescatista {
        int id_persona PK, FK
        date fecha_ingreso
        varchar zona_cobertura
    }
    fundacion {
        int id_fundacion PK
        varchar nombre
        varchar nit
        varchar representante_legal
        varchar correo_electronico
        varchar telefono
        varchar direccion
        varchar ciudad
        varchar pagina_web
        varchar estado
    }
    mascota {
        int id_mascota PK
        varchar nombre
        varchar especie
        varchar raza
        int edad
        varchar sexo
        date fecha_nacimiento
        varchar tamano
        varchar color
        decimal peso
        varchar estado_salud
        tinyint esterilizado
        date fecha_rescate
        varchar estado
        int id_rescatista FK
        int id_fundacion FK
    }
    motivo {
        int id_motivo PK
        varchar nombre
    }
    permiso {
        int id_permiso PK
        varchar nombre
        varchar descripcion
        varchar modulo
    }
    rol {
        int id_rol PK
        varchar nombre
        varchar descripcion
    }
    rol_permiso {
        int id_rol PK, FK
        int id_permiso PK, FK
    }
    usuario {
        int id_usuario PK
        int id_persona FK
        varchar nombre_usuario
        varchar contrasena
        varchar estado
        datetime fecha_creacion
        datetime ultimo_acceso
    }
    usuario_rol {
        int id_usuario PK, FK
        int id_rol PK, FK
    }
    publicacion {
        int id_publicacion PK
        varchar titulo
        text descripcion
        datetime fecha_publicacion
        varchar estado
        varchar fotografia_principal
        int id_mascota FK
    }
    solicitud_adopcion {
        int id_solicitud PK
        datetime fecha_solicitud
        varchar estado
        varchar motivo
        text observaciones
        int id_adoptante FK
        int id_publicacion FK
    }
    resultado_entrevista {
        int id_resultado_entrevista PK
        varchar nombre
    }
    proceso_adopcion {
        int id_proceso PK
        date fecha_inicio
        date fecha_finalizacion
        varchar estado
        int id_resultado_entrevista FK
        tinyint visita_domiciliaria
        text observaciones
        int id_solicitud FK
    }
    historial_adopcion {
        int id_historial PK
        date fecha_adopcion
        varchar estado_final
        text observaciones
        int id_proceso FK
    }
    registro_clinico {
        int id_registro PK
        datetime fecha_atencion
        int id_motivo FK
        text diagnostico
        text tratamiento
        text medicamentos
        text observaciones
        int id_mascota FK
        int id_veterinario FK
    }
```

## Grupos de tablas

| Grupo | Tablas | Para qué sirven |
|---|---|---|
| Personas | `persona`, `adoptante`, `veterinario`, `rescatista`, `especialidad` | Datos personales y el tipo de persona (una persona puede tener un rol de dominio) |
| Cuentas y permisos | `usuario`, `rol`, `permiso`, `usuario_rol`, `rol_permiso` | Acceso al sistema. El inicio de sesión se hace con el correo de `persona`; la contraseña vive en `usuario.contrasena` |
| Mascotas | `fundacion`, `mascota`, `publicacion` | La mascota, su origen (rescatista o fundación) y su publicación (título, descripción, foto, estado) |
| Salud | `registro_clinico`, `motivo` | Historial clínico atendido por un veterinario |
| Adopción | `solicitud_adopcion`, `proceso_adopcion`, `resultado_entrevista`, `historial_adopcion` | Desde la solicitud hasta el cierre de la adopción |

## Estados

| Entidad | Estados |
|---|---|
| `mascota.estado` | `Disponible`, `En proceso`, `Adoptado` |
| `publicacion.estado` | `Activa` (mascota disponible), `En proceso`, `Cerrada` (adoptada). Sigue siempre al estado de la mascota |
| `solicitud_adopcion.estado` | `En revisión`, `Aprobada`, `Rechazada`, `Cancelada` |
| `proceso_adopcion.estado` | `En curso`, `Finalizado`, `Cancelado` |
| `usuario.estado` | `Activo` (puede entrar) o `Inactivo` (se le niega el acceso, y sus tokens de la API dejan de valer) |

## Lógica que vive en la base de datos

| Objeto | Tipo | Qué hace |
|---|---|---|
| `sp_registrar_solicitud_adopcion` | Procedimiento | Forma oficial de crear una solicitud; la deja `En revisión`. La aplicación (web y API) la invoca con `CALL` |
| `trg_validar_mascota_disponible` | Trigger `BEFORE INSERT` en `solicitud_adopcion` | Rechaza con `SQLSTATE 45000` ("la mascota no está disponible") cualquier solicitud sobre una mascota que no esté `Disponible`, aunque se intente saltar la aplicación |
| `trg_finalizar_adopcion` | Trigger `AFTER INSERT` en `historial_adopcion` | Al cerrar una adopción marca la mascota como `Adoptado` y la publicación como `Cerrada` |
| `fn_edad_mascota_meses` | Función | Edad de una mascota en meses |
| `fn_promedio_peso_por_especie` | Función | Peso promedio por especie |
| `sp_contar_solicitudes_por_adoptante` | Procedimiento | Cantidad de solicitudes de un adoptante |
| `calcular_promedio` | Función | Función auxiliar genérica; no la usa la aplicación |

Estos dos triggers están cubiertos por pruebas automáticas (`SolicitudesTest`): la prueba de finalizar una adopción verifica que el cambio de estado de la mascota lo hizo el trigger y no el código PHP.

## Integridad

- Las llaves foráneas impiden borrar registros con dependencias. `publicacion` se elimina en cascada con su mascota, pero `solicitud_adopcion` y `registro_clinico` no: por eso la aplicación se niega a eliminar una mascota que tenga solicitudes o historial clínico (responde con un mensaje claro o con HTTP 409 en la API).
- Una solicitud con proceso de adopción forma parte del historial y no se puede eliminar.
