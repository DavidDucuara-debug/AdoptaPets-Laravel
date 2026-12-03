# API REST de ADOPTAPETS

Base: `http://127.0.0.1:8000/api` · Formato: JSON · Autenticación: `Authorization: Bearer <token>` (Laravel Sanctum).
Enviar siempre `Accept: application/json`.

## Códigos HTTP

| Código | Cuándo |
|---|---|
| 200 | Consulta o actualización correcta |
| 201 | Recurso creado |
| 204 | Eliminación correcta (sin cuerpo) |
| 401 | Falta el token o no es válido |
| 403 | La cuenta no tiene permiso para esa acción |
| 404 | El recurso no existe o la mascota ya no está disponible |
| 409 | Conflicto con una regla del negocio (duplicado, estado no permitido, registro con historial) |
| 422 | Datos inválidos: `{"message": "...", "errors": {"campo": ["..."]}}` |
| 429 | Demasiadas peticiones |

## Endpoints

### Públicos
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/mascotas?especie=Perro\|Gato&limit=N` | Catálogo de mascotas disponibles → `{total, data:[…]}` |
| GET | `/mascotas/{id}` | Detalle (el `id` es el de la publicación) |
| POST | `/login` | `{correo, password}` → `{token, nombre}` |
| POST | `/registro` | `{nombre, correo, celular, password}` → 201 `{token, nombre}` |

### Con token
| Método | Ruta | Descripción |
|---|---|---|
| POST | `/logout` | Invalida el token actual |
| GET | `/perfil` | Datos del usuario y sus roles |
| PUT | `/perfil` | Actualiza nombre, apellido, correo, teléfono, dirección y ciudad |
| GET | `/solicitudes?estado=&per_page=` | Mis solicitudes (el personal ve todas) |
| POST | `/solicitudes` | `{id_publicacion, motivo, observaciones?}` → 201 `{ok, id}` |
| GET | `/solicitudes/{id}` | Detalle de una solicitud |
| PUT | `/solicitudes/{id}` | Edita `motivo` y `observaciones` (solo "En revisión") |
| DELETE | `/solicitudes/{id}` | El adoptante la cancela; el administrador la elimina (si no tiene proceso) → 204 |

### Gestión de mascotas (Administrador, Rescatista, Fundación; eliminar: Administrador y Fundación)
| Método | Ruta | Descripción |
|---|---|---|
| GET | `/admin/mascotas?q=&especie=&estado=&sexo=` | Listado paginado de todas las mascotas |
| GET | `/admin/mascotas/{id}` | Detalle (el `id` es el de la mascota) |
| POST | `/admin/mascotas` | Crea mascota y publicación (JSON o multipart con `foto`) → 201 |
| PUT | `/admin/mascotas/{id}` | Actualiza mascota y publicación |
| DELETE | `/admin/mascotas/{id}` | Elimina; 409 si tiene solicitudes o registros clínicos → 204 |

## Ejemplos

```bash
# Login
curl -X POST http://127.0.0.1:8000/api/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"correo":"andres.munoz@mail.com","password":"Adopta123"}'

# Crear una solicitud
curl -X POST http://127.0.0.1:8000/api/solicitudes -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN" -d '{"id_publicacion":7,"motivo":"Compañía familiar"}'
```

## Reglas de negocio reutilizadas
La web (Livewire) y la API usan las mismas clases: `App\Services\MascotaService`, `App\Services\SolicitudService`
y `App\Actions\Auth\RegistrarAdoptante`. Las solicitudes se registran con el procedimiento almacenado
`sp_registrar_solicitud_adopcion` y la base de datos valida la disponibilidad con el trigger
`trg_validar_mascota_disponible`.

## Pruebas
Importar `postman/AdoptaPets.postman_collection.json` en Postman y ejecutar las carpetas en orden.
