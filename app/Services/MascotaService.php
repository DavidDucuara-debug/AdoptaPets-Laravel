<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocioException;
use App\Models\Mascota;
use App\Models\Publicacion;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Lógica de mascotas compartida por la web (Livewire) y la API REST.
 */
class MascotaService
{
    /** Reglas de validación comunes (la foto se valida aparte según el canal). */
    public static function reglas(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'especie' => ['required', 'in:'.implode(',', Mascota::ESPECIES)],
            'raza' => ['nullable', 'string', 'max:100'],
            'sexo' => ['required', 'in:'.implode(',', Mascota::SEXOS)],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'edad' => ['nullable', 'integer', 'min:0', 'max:40'],
            'tamano' => ['required', 'in:'.implode(',', Mascota::TAMANOS)],
            'color' => ['nullable', 'string', 'max:50'],
            'peso' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'estado_salud' => ['required', 'in:'.implode(',', Mascota::ESTADOS_SALUD)],
            'esterilizado' => ['boolean'],
            'fecha_rescate' => ['nullable', 'date', 'before_or_equal:today'],
            'estado' => ['required', 'in:'.implode(',', Mascota::ESTADOS)],
            'id_rescatista' => ['nullable', 'exists:rescatista,id_persona'],
            'id_fundacion' => ['nullable', 'exists:fundacion,id_fundacion'],
            'titulo' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Reglas que dependen de varios campos a la vez. Devuelve [campo => mensaje]. */
    public function errores(array $d): array
    {
        $errores = [];

        if (blank($d['id_rescatista'] ?? null) && blank($d['id_fundacion'] ?? null)) {
            $errores['id_rescatista'] = 'Indica el rescatista o la fundación de origen.';
        }

        if (blank($d['fecha_nacimiento'] ?? null) && blank($d['edad'] ?? null)) {
            $errores['edad'] = 'Indica la edad o la fecha de nacimiento.';
        }

        return $errores;
    }

    /** Crea o actualiza la mascota junto con su publicación y su foto. */
    public function guardar(?Mascota $mascota, array $d, ?UploadedFile $foto = null): Mascota
    {
        $mascota ??= new Mascota;

        $fecha = $this->nulo($d['fecha_nacimiento'] ?? null);
        $edadIndicada = $this->nulo($d['edad'] ?? null);

        // Si hay fecha de nacimiento, la edad se calcula sola.
        $edad = $fecha ? Carbon::parse($fecha)->age : ($edadIndicada !== null ? (int) $edadIndicada : null);

        return DB::transaction(function () use ($mascota, $d, $foto, $fecha, $edad) {
            $mascota->fill([
                'nombre' => trim($d['nombre']),
                'especie' => $d['especie'],
                'raza' => $this->nulo($d['raza'] ?? null),
                'edad' => $edad,
                'sexo' => $d['sexo'],
                'fecha_nacimiento' => $fecha,
                'tamano' => $d['tamano'],
                'color' => $this->nulo($d['color'] ?? null),
                'peso' => $this->nulo($d['peso'] ?? null),
                'estado_salud' => $d['estado_salud'],
                'esterilizado' => (bool) ($d['esterilizado'] ?? false),
                'fecha_rescate' => $this->nulo($d['fecha_rescate'] ?? null),
                'estado' => $d['estado'],
                'id_rescatista' => $this->nulo($d['id_rescatista'] ?? null),
                'id_fundacion' => $this->nulo($d['id_fundacion'] ?? null),
            ])->save();

            $publicacion = $mascota->publicacion ?? new Publicacion(['id_mascota' => $mascota->id_mascota]);

            $titulo = trim((string) ($d['titulo'] ?? ''));

            $publicacion->fill([
                'titulo' => $titulo !== '' ? $titulo : $mascota->nombre.' busca hogar',
                'descripcion' => $this->nulo($d['descripcion'] ?? null),
                // El estado de la publicación sigue al de la mascota.
                'estado' => Mascota::ESTADO_PUBLICACION[$mascota->estado],
            ]);

            if ($foto) {
                $anterior = $publicacion->fotografia_principal;
                $publicacion->fotografia_principal = $foto->store('mascotas', 'public');

                if ($anterior && ! str_starts_with($anterior, 'http')) {
                    Storage::disk('public')->delete($anterior);
                }
            }

            $publicacion->save();

            return $mascota->load('publicacion');
        });
    }

    /** Elimina la mascota, salvo que tenga solicitudes o registros clínicos. */
    public function eliminar(Mascota $mascota): void
    {
        $mascota->loadMissing('publicacion');

        $publicaciones = DB::table('publicacion')
            ->where('id_mascota', $mascota->id_mascota)
            ->pluck('id_publicacion');

        $tieneSolicitudes = DB::table('solicitud_adopcion')->whereIn('id_publicacion', $publicaciones)->exists();
        $tieneRegistros = DB::table('registro_clinico')->where('id_mascota', $mascota->id_mascota)->exists();

        if ($tieneSolicitudes || $tieneRegistros) {
            throw new ReglaDeNegocioException(
                "No se puede eliminar a {$mascota->nombre} porque tiene solicitudes de adopción o registros clínicos. Si ya no está disponible, cámbiale el estado.",
                409
            );
        }

        $foto = $mascota->publicacion?->fotografia_principal;

        // La publicación se elimina en cascada desde la base de datos.
        DB::transaction(fn () => $mascota->delete());

        if ($foto && ! str_starts_with($foto, 'http')) {
            Storage::disk('public')->delete($foto);
        }
    }

    private function nulo(mixed $valor): mixed
    {
        return ($valor === null || (is_string($valor) && trim($valor) === '')) ? null : $valor;
    }
}
