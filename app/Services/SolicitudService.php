<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocioException;
use App\Models\Publicacion;
use App\Models\Solicitud;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de solicitudes de adopción compartida por la web y la API REST.
 */
class SolicitudService
{
    /** Registra la solicitud con el procedimiento oficial de la base de datos. */
    public function crear(int $idAdoptante, int $idPublicacion, string $motivo, ?string $observaciones = null): Solicitud
    {
        if (! DB::table('adoptante')->where('id_persona', $idAdoptante)->exists()) {
            throw new ReglaDeNegocioException('Esta cuenta no está registrada como adoptante, por eso no puede enviar solicitudes.', 403);
        }
        
        $publicacion = Publicacion::with('mascota')->find($idPublicacion);

        if (! $publicacion || $publicacion->estado !== 'Activa' || $publicacion->mascota?->estado !== 'Disponible') {
            throw new ReglaDeNegocioException('Esa mascota ya no está disponible para adopción.', 404);
        }

        $yaExiste = Solicitud::where('id_adoptante', $idAdoptante)
            ->where('id_publicacion', $idPublicacion)
            ->whereIn('estado', [Solicitud::EN_REVISION, Solicitud::APROBADA])
            ->exists();

        if ($yaExiste) {
            throw new ReglaDeNegocioException('Ya enviaste una solicitud para esta mascota.', 409);
        }

        try {
            DB::statement('CALL sp_registrar_solicitud_adopcion(?, ?, ?, ?)', [
                $idAdoptante,
                $idPublicacion,
                trim($motivo),
                $observaciones,
            ]);
        } catch (QueryException $e) {
            // El trigger trg_validar_mascota_disponible responde con SQLSTATE 45000.
            if (($e->errorInfo[0] ?? null) === '45000') {
                throw new ReglaDeNegocioException($e->errorInfo[2] ?? 'La mascota no está disponible.', 404);
            }

            throw $e;
        }

        return Solicitud::where('id_adoptante', $idAdoptante)
            ->where('id_publicacion', $idPublicacion)
            ->latest('id_solicitud')
            ->firstOrFail();
    }

    public function actualizar(Solicitud $solicitud, string $motivo, ?string $observaciones): Solicitud
    {
        $this->exigirEnRevision($solicitud, 'Solo se puede editar una solicitud que sigue en revisión.');

        $solicitud->update([
            'motivo' => trim($motivo),
            'observaciones' => $observaciones !== null && trim($observaciones) !== '' ? $observaciones : null,
        ]);

        return $solicitud;
    }

    /** El adoptante retira su solicitud. */
    public function cancelar(Solicitud $solicitud): Solicitud
    {
        $this->exigirEnRevision($solicitud, 'Solo se puede cancelar una solicitud que sigue en revisión.');

        $solicitud->update(['estado' => Solicitud::CANCELADA]);

        return $solicitud;
    }

    /** Borrado definitivo; las solicitudes con proceso forman parte del historial. */
    public function eliminar(Solicitud $solicitud): void
    {
        if (DB::table('proceso_adopcion')->where('id_solicitud', $solicitud->id_solicitud)->exists()) {
            throw new ReglaDeNegocioException('No se puede eliminar una solicitud que ya tiene un proceso de adopción. Forma parte del historial.', 409);
        }

        $solicitud->delete();
    }

    private function exigirEnRevision(Solicitud $solicitud, string $mensaje): void
    {
        if (! $solicitud->estaEnRevision()) {
            throw new ReglaDeNegocioException($mensaje, 409);
        }
    }
}
