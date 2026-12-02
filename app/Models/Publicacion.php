<?php

namespace App\Models;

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

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }
}
