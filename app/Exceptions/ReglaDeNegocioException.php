<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/**
 * Se lanza cuando una operación incumple una regla del negocio (mascota no disponible,
 * solicitud duplicada, registro con historial…). La web la captura y muestra el mensaje;
 * la API la convierte en una respuesta JSON con el código HTTP indicado.
 */
class ReglaDeNegocioException extends RuntimeException
{
    public function __construct(string $mensaje, public int $estado = 409)
    {
        parent::__construct($mensaje);
    }

    public function render(Request $request)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $this->getMessage()], $this->estado);
        }

        return null;
    }
}
