<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcesoAdopcion extends Model
{
    public const EN_CURSO = 'En curso';

    public const FINALIZADO = 'Finalizado';

    public const CANCELADO = 'Cancelado';

    protected $table = 'proceso_adopcion';

    protected $primaryKey = 'id_proceso';

    public $timestamps = false;

    protected $fillable = [
        'fecha_inicio',
        'fecha_finalizacion',
        'estado',
        'id_resultado_entrevista',
        'visita_domiciliaria',
        'observaciones',
        'id_solicitud',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_finalizacion' => 'date',
            'visita_domiciliaria' => 'boolean',
        ];
    }

    public function estaEnCurso(): bool
    {
        return $this->estado === self::EN_CURSO;
    }
}
