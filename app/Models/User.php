<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Usuario del sistema. Se mapea a la tabla `usuario` de la base
 * `adopcion_mascotas`; el nombre y el correo viven en `persona`.
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    /** Siempre se carga la persona: de ahí salen el nombre y el correo. */
    protected $with = ['persona'];

    protected $fillable = [
        'id_persona',
        'nombre_usuario',
        'password',
        'estado',
        'ultimo_acceso',
    ];

    protected $hidden = ['contrasena'];

    protected function casts(): array
    {
        return [
            'fecha_creacion' => 'datetime',
            'ultimo_acceso' => 'datetime',
        ];
    }

    /* ---------- Autenticación ---------- */

    /** La contraseña está en la columna `contrasena`. */
    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    /** La tabla no tiene remember_token: "recordarme" queda deshabilitado. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /** Permite usar ->password y fill(['password' => ...]) sobre `contrasena`. */
    protected function password(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['contrasena'] ?? null,
            set: fn (string $value) => ['contrasena' => $value],
        );
    }

    /* ---------- Datos que vienen de persona ---------- */

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->persona?->nombre_completo ?? $this->nombre_usuario);
    }

    protected function email(): Attribute
    {
        return Attribute::get(fn () => $this->persona?->correo_electronico);
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $parte) => Str::upper(Str::substr($parte, 0, 1)))
            ->implode('');
    }

    /* ---------- Relaciones y roles ---------- */

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'id_usuario', 'id_rol');
    }

    public function tieneRol(string ...$nombres): bool
    {
        return $this->roles->pluck('nombre')->intersect($nombres)->isNotEmpty();
    }

    /** Personal de la fundación: gestiona la plataforma desde el panel. */
    public function esPersonal(): bool
    {
        return $this->tieneRol('Administrador', 'Fundación', 'Rescatista', 'Veterinario');
    }

    /** Página a la que llega al iniciar sesión: el personal, a su panel; quien adopta, al catálogo. */
    public function rutaInicio(): string
    {
        return $this->esPersonal()
            ? route('dashboard', absolute: false)
            : route('catalogo', absolute: false);
    }

    public function esAdoptante(): bool
    {
        return $this->tieneRol('Adoptante');
    }

    public function esAdministrador(): bool
    {
        return $this->tieneRol('Administrador');
    }

    public function estaActivo(): bool
    {
        return $this->estado === 'Activo';
    }
}
