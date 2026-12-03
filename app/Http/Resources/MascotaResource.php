<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mascota completa para el personal. El "id" es el de la mascota.
 *
 * @mixin \App\Models\Mascota
 */
class MascotaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_mascota,
            'nombre' => $this->nombre,
            'especie' => $this->especie,
            'raza' => $this->raza,
            'sexo' => $this->sexo,
            'edad' => $this->edad,
            'edad_texto' => $this->edad_texto,
            'fecha_nacimiento' => $this->fecha_nacimiento?->toDateString(),
            'tamano' => $this->tamano,
            'color' => $this->color,
            'peso' => $this->peso,
            'estado_salud' => $this->estado_salud,
            'esterilizado' => (bool) $this->esterilizado,
            'fecha_rescate' => $this->fecha_rescate?->toDateString(),
            'estado' => $this->estado,
            'id_rescatista' => $this->id_rescatista,
            'id_fundacion' => $this->id_fundacion,
            'publicacion' => $this->whenLoaded('publicacion', fn () => $this->publicacion ? [
                'id' => $this->publicacion->id_publicacion,
                'titulo' => $this->publicacion->titulo,
                'descripcion' => $this->publicacion->descripcion,
                'estado' => $this->publicacion->estado,
                'foto' => $this->publicacion->foto_url,
            ] : null),
        ];
    }
}
