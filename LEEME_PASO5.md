# Paso 5 — CRUD de Mascotas

## 1. Copiar
Descomprime sobre `C:\xampp\htdocs\adoptapets` y acepta reemplazar
(`routes/web.php` y `lang/es/validation.php` se actualizan).

## 2. Enlace público para las fotos (una sola vez)
```bash
php artisan storage:link
php artisan optimize:clear
```

## 3. Probar
Con `sofia.lopez@mail.com` / `Adopta123` (Administrador):
1. El menú lateral muestra **Mascotas**.
2. Listado: busca "lu", filtra por Gato, por estado, por sexo; el botón "Limpiar filtros" aparece si no hay resultados.
3. **Nueva mascota**: registra una (con foto JPG/PNG de menos de 2 MB). Debe aparecer en el listado con su foto.
4. **Ver ficha** (ojo): muestra datos, origen y publicación.
5. **Editar**: cambia el estado a "En proceso" y guarda; en la ficha, la publicación pasa a "En proceso".
6. Valida errores: deja el nombre vacío, o ni rescatista ni fundación, o una fecha futura.
7. **Eliminar** la mascota nueva: pide confirmación y la borra.
8. Intenta eliminar a **Firulais**: debe negarse (tiene solicitudes de adopción).

Permisos:
- `carlos.ramirez@mail.com` (Veterinario): ve el listado y la ficha, sin botones de crear/editar/eliminar; entrar a `/mascotas/crear` da 403.
- `andres.munoz@mail.com` (Adoptante): no ve "Mascotas" en el menú; `/mascotas` da 403.
- Rescatista (`maria.gomez@mail.com`): crea y edita, pero no ve el botón de eliminar.

## 4. Commit
```bash
git add -A
git commit -m "feat(mascotas): CRUD de mascotas con publicación, foto y permisos por rol"
git push
```
