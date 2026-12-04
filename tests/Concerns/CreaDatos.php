<?php

namespace Tests\Concerns;

use App\Models\Mascota;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\SolicitudService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Crea usuarios, mascotas y solicitudes directamente en la base de pruebas,
 * para que cada prueba sea independiente de los datos de ejemplo.
 */
trait CreaDatos
{
    /** Contraseña de todos los usuarios de prueba. */
    protected const CLAVE = 'Clave1234';

    /** @param  string  $rol  Administrador, Adoptante, Veterinario, Rescatista o Fundación */
    protected function crearUsuario(string $rol = 'Adoptante', string $estado = 'Activo', array $persona = []): User
    {
        $idPersona = DB::table('persona')->insertGetId(array_merge([
            'nombre' => 'Prueba',
            'apellido' => 'Automática',
            'correo_electronico' => 'prueba.'.Str::lower(Str::random(12)).'@correo.test',
            'telefono' => '3001234567',
        ], $persona));

        if ($rol === 'Adoptante') {
            DB::table('adoptante')->insert(['id_persona' => $idPersona]);
        }

        $idUsuario = DB::table('usuario')->insertGetId([
            'id_persona' => $idPersona,
            'nombre_usuario' => 'u'.Str::lower(Str::random(12)),
            'contrasena' => Hash::make(self::CLAVE),
            'estado' => $estado,
        ]);

        DB::table('usuario_rol')->insert([
            'id_usuario' => $idUsuario,
            'id_rol' => DB::table('rol')->where('nombre', $rol)->value('id_rol'),
        ]);

        return User::findOrFail($idUsuario);
    }

    /** Crea una mascota con su publicación; el estado de la publicación sigue al de la mascota. */
    protected function crearPublicacion(string $estado = 'Disponible', array $mascota = []): Publicacion
    {
        $datos = array_merge([
            'nombre' => 'Mascota'.Str::random(6),
            'especie' => 'Perro',
            'raza' => 'Criollo',
            'edad' => 2,
            'sexo' => 'Macho',
            'fecha_nacimiento' => now()->subYears(2)->toDateString(),
            'tamano' => 'Mediano',
            'color' => 'Café',
            'peso' => 10,
            'estado_salud' => 'Bueno',
            'esterilizado' => 1,
            'fecha_rescate' => now()->subMonths(3)->toDateString(),
            'estado' => $estado,
            'id_fundacion' => DB::table('fundacion')->value('id_fundacion'),
        ], $mascota);

        $idMascota = DB::table('mascota')->insertGetId($datos);

        $idPublicacion = DB::table('publicacion')->insertGetId([
            // El catálogo muestra el título de la publicación, no el nombre; por eso es único.
            'titulo' => 'Publicación de '.$datos['nombre'],
            'descripcion' => 'Descripción de prueba.',
            'fecha_publicacion' => now(),
            'estado' => Mascota::ESTADO_PUBLICACION[$estado],
            'id_mascota' => $idMascota,
        ]);

        return Publicacion::with('mascota')->findOrFail($idPublicacion);
    }

    /** Registra una solicitud igual que lo hacen la web y la API (procedimiento de la base). */
    protected function crearSolicitud(User $adoptante, Publicacion $publicacion, string $motivo = 'Compañía familiar'): Solicitud
    {
        return app(SolicitudService::class)->crear(
            (int) $adoptante->id_persona,
            (int) $publicacion->id_publicacion,
            $motivo,
            null
        );
    }

    protected function idResultado(string $nombre): int
    {
        return (int) DB::table('resultado_entrevista')->where('nombre', $nombre)->value('id_resultado_entrevista');
    }
}
