<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SolicitudResource;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SolicitudController extends Controller
{
    public function __construct(private SolicitudService $servicio) {}

    /** GET /solicitudes — el adoptante ve las suyas; el personal, todas. */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Solicitud::class);

        $usuario = $request->user();
        $esPersonal = $usuario->tieneRol('Administrador', 'Fundación');

        $solicitudes = Solicitud::query()
            ->with(['publicacion.mascota', 'adoptante', 'proceso'])
            ->when(! $esPersonal, fn ($q) => $q->where('id_adoptante', $usuario->id_persona))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->query('estado')))
            ->orderByDesc('fecha_solicitud')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return SolicitudResource::collection($solicitudes);
    }

    /** GET /solicitudes/{id} */
    public function show(int $id): SolicitudResource
    {
        $solicitud = Solicitud::with(['publicacion.mascota', 'adoptante', 'proceso'])->findOrFail($id);

        Gate::authorize('view', $solicitud);

        return new SolicitudResource($solicitud);
    }

    /** POST /solicitudes — contrato de la app móvil: responde 201 {"ok": true}. */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate(
            ['id_publicacion' => 'required|integer', 'motivo' => 'required|max:255', 'observaciones' => 'nullable|max:1000'],
            ['motivo.required' => 'Cuéntanos tu motivo para adoptar.']
        );

        $usuario = $request->user();

        if (! $usuario->can('create', Solicitud::class)) {
            return response()->json(['message' => 'Tu cuenta no es de adoptante.'], 403);
        }

        // El personal puede registrar la solicitud en nombre de un adoptante.
        $idAdoptante = $usuario->tieneRol('Administrador', 'Fundación') && $request->filled('id_adoptante')
            ? (int) $request->input('id_adoptante')
            : (int) $usuario->id_persona;

        $solicitud = $this->servicio->crear($idAdoptante, (int) $datos['id_publicacion'], $datos['motivo'], $datos['observaciones'] ?? null);

        return response()->json(['ok' => true, 'id' => $solicitud->id_solicitud], 201);
    }

    /** PUT /solicitudes/{id} — edita motivo y observaciones mientras siga en revisión. */
    public function update(Request $request, int $id): SolicitudResource
    {
        $solicitud = Solicitud::findOrFail($id);

        Gate::authorize('view', $solicitud);

        $datos = $request->validate([
            'motivo' => 'required|max:255',
            'observaciones' => 'nullable|max:1000',
        ], ['motivo.required' => 'Cuéntanos tu motivo para adoptar.']);

        $this->servicio->actualizar($solicitud, $datos['motivo'], $datos['observaciones'] ?? null);

        return new SolicitudResource($solicitud->load(['publicacion.mascota', 'adoptante', 'proceso']));
    }

    /** DELETE /solicitudes/{id} — el adoptante la cancela; el administrador la elimina. */
    public function destroy(Request $request, int $id): Response
    {
        $solicitud = Solicitud::findOrFail($id);
        $usuario = $request->user();

        if ($usuario->can('cancelar', $solicitud)) {
            $this->servicio->cancelar($solicitud);
        } else {
            Gate::authorize('delete', $solicitud);
            $this->servicio->eliminar($solicitud);
        }

        return response()->noContent();
    }
}
