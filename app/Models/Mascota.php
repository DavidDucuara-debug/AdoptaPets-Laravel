<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mascota extends Model
{
    public const ESPECIES = ['Perro', 'Gato', 'Otro'];

    public const SEXOS = ['Macho', 'Hembra'];

    public const TAMANOS = ['Pequeño', 'Mediano', 'Grande'];

    public const ESTADOS_SALUD = ['Bueno', 'Regular', 'Delicado'];

    public const ESTADOS = ['Disponible', 'En proceso', 'Adoptado'];

    /** Estado de la publicación que corresponde a cada estado de la mascota. */
    public const ESTADO_PUBLICACION = [
        'Disponible' => 'Activa',
        'En proceso' => 'En proceso',
        'Adoptado' => 'Cerrada',
    ];

    protected $table = 'mascota';

    protected $primaryKey = 'id_mascota';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'especie',
        'raza',
        'edad',
        'sexo',
        'fecha_nacimiento',
        'tamano',
        'color',
        'peso',
        'estado_salud',
        'esterilizado',
        'fecha_rescate',
        'estado',
        'id_rescatista',
        'id_fundacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'fecha_rescate' => 'date',
            'esterilizado' => 'boolean',
            'edad' => 'integer',
        ];
    }

    public function publicacion(): HasOne
    {
        return $this->hasOne(Publicacion::class, 'id_mascota', 'id_mascota');
    }

    public function rescatista(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_rescatista', 'id_persona');
    }

    public function fundacion(): BelongsTo
    {
        return $this->belongsTo(Fundacion::class, 'id_fundacion', 'id_fundacion');
    }

    /** URL de la foto principal: acepta rutas subidas (storage) y URLs externas. */
    public function getFotoUrlAttribute(): ?string
    {
        $ruta = $this->publicacion?->fotografia_principal;

        if (! $ruta) {
            return null;
        }

        return str_starts_with($ruta, 'http') ? $ruta : asset('storage/'.$ruta);
    }

    public function getOrigenAttribute(): string
    {
        return $this->fundacion?->nombre
            ?? $this->rescatista?->nombre_completo
            ?? 'Sin origen registrado';
    }

    /** Edad calculada desde la fecha de nacimiento ("8 meses", "4 años"); mismo criterio que usa la app móvil. */
    public function getEdadTextoAttribute(): string
    {
        if (! $this->fecha_nacimiento) {
            return $this->edad ? $this->edad.($this->edad == 1 ? ' año' : ' años') : 'N/D';
        }

        $meses = abs((int) $this->fecha_nacimiento->diffInMonths(now()));

        if ($meses < 12) {
            return $meses.($meses == 1 ? ' mes' : ' meses');
        }

        $anios = intdiv($meses, 12);

        return $anios.($anios == 1 ? ' año' : ' años');
    }
}
