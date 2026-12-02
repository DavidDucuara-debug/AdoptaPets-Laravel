<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Solicitud extends Model
{
    public const EN_REVISION = 'En revisión';

    public const APROBADA = 'Aprobada';

    public const RECHAZADA = 'Rechazada';

    public const CANCELADA = 'Cancelada';

    public const ESTADOS = [self::EN_REVISION, self::APROBADA, self::RECHAZADA, self::CANCELADA];

    protected $table = 'solicitud_adopcion';

    protected $primaryKey = 'id_solicitud';

    public $timestamps = false;

    protected $fillable = [
        'estado',
        'motivo',
        'observaciones',
        'id_adoptante',
        'id_publicacion',
    ];

    protected function casts(): array
    {
        return ['fecha_solicitud' => 'datetime'];
    }

    public function publicacion(): BelongsTo
    {
        return $this->belongsTo(Publicacion::class, 'id_publicacion', 'id_publicacion');
    }

    public function adoptante(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_adoptante', 'id_persona');
    }

    public function proceso(): HasOne
    {
        return $this->hasOne(ProcesoAdopcion::class, 'id_solicitud', 'id_solicitud');
    }

    public function estaEnRevision(): bool
    {
        return $this->estado === self::EN_REVISION;
    }
}
