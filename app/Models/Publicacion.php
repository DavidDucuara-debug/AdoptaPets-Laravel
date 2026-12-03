<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Publicacion extends Model
{
    protected $table = 'publicacion';

    protected $primaryKey = 'id_publicacion';

    public $timestamps = false;

    protected $fillable = [
        'titulo',
        'descripcion',
        'estado',
        'fotografia_principal',
        'id_mascota',
    ];

    protected function casts(): array
    {
        return ['fecha_publicacion' => 'datetime'];
    }

    /** URL de la foto: acepta rutas subidas (storage) y URLs externas. */
    public function getFotoUrlAttribute(): ?string
    {
        $ruta = $this->fotografia_principal;

        if (! $ruta) {
            return null;
        }

        return str_starts_with($ruta, 'http') ? $ruta : asset('storage/'.$ruta);
    }

    /** Publicaciones activas cuya mascota sigue disponible: el catálogo público. */
    public function scopeDisponibles(Builder $consulta): Builder
    {
        return $consulta->where('estado', 'Activa')
            ->whereHas('mascota', fn ($m) => $m->where('estado', 'Disponible'));
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }
}
