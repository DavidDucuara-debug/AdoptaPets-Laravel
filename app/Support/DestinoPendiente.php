<?php

namespace App\Support;

use App\Models\Publicacion;

class DestinoPendiente
{
    /**
     * Si la persona llegó al login pulsando "Solicitar adopción", devuelve un aviso
     * (con el nombre de la mascota cuando se conoce); si no, una cadena vacía.
     */
    public static function mensaje(): string
    {
        $destino = (string) session('url.intended');

        if (! str_contains($destino, 'solicitudes/crear')) {
            return '';
        }

        parse_str((string) parse_url($destino, PHP_URL_QUERY), $consulta);

        $idPublicacion = (int) ($consulta['publicacion'] ?? 0);
        $nombre = $idPublicacion
            ? Publicacion::with('mascota')->find($idPublicacion)?->mascota?->nombre
            : null;

        return $nombre
            ? "Inicia sesión o crea una cuenta para solicitar la adopción de {$nombre}."
            : 'Inicia sesión o crea una cuenta para solicitar una adopción.';
    }
}
