<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Solicitud
 */
class SolicitudResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $esPersonal = $request->user()?->can('gestionar', $this->resource) ?? false;

        return [
            'id' => $this->id_solicitud,
            'estado' => $this->estado,
            'motivo' => $this->motivo,
            'observaciones' => $this->observaciones,
            'fecha' => $this->fecha_solicitud?->toIso8601String(),
            'mascota' => $this->whenLoaded('publicacion', fn () => [
                'id' => $this->publicacion?->id_publicacion,
                'nombre' => $this->publicacion?->mascota?->nombre,
                'especie' => $this->publicacion?->mascota?->especie,
                'foto' => $this->publicacion?->foto_url,
            ]),
            // Los datos de contacto del adoptante solo los ve el personal.
            'adoptante' => $this->when($esPersonal && $this->relationLoaded('adoptante'), fn () => [
                'id' => $this->adoptante?->id_persona,
                'nombre' => $this->adoptante?->nombre_completo,
                'correo' => $this->adoptante?->correo_electronico,
                'telefono' => $this->adoptante?->telefono,
            ]),
            'proceso' => $this->whenLoaded('proceso', fn () => $this->proceso ? [
                'estado' => $this->proceso->estado,
                'fecha_inicio' => $this->proceso->fecha_inicio?->toDateString(),
                'fecha_finalizacion' => $this->proceso->fecha_finalizacion?->toDateString(),
                'visita_domiciliaria' => (bool) $this->proceso->visita_domiciliaria,
            ] : null),
        ];
    }
}
