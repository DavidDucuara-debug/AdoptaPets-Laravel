<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Formato del catálogo público. Es el contrato que consume la app móvil:
 * NO cambiar nombres ni tipos de campo. El "id" es el de la publicación.
 *
 * @mixin \App\Models\Publicacion
 */
class PetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mascota = $this->mascota;

        return [
            'id' => $this->id_publicacion,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'foto' => $this->foto_url,
            'nombre' => $mascota->nombre,
            'especie' => $mascota->especie,
            'raza' => $mascota->raza,
            'sexo' => $mascota->sexo,
            'tamano' => $mascota->tamano,
            'esterilizado' => (bool) $mascota->esterilizado,
            'edad' => $mascota->edad_texto,
        ];
    }
}
