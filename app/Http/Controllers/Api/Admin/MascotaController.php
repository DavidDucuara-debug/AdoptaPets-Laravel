<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MascotaResource;
use App\Models\Mascota;
use App\Services\MascotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Gestión de mascotas para el personal. A diferencia del catálogo público,
 * aquí el "id" es el de la MASCOTA y se ven todos los estados.
 */
class MascotaController extends Controller
{
    public function __construct(private MascotaService $servicio) {}

    /** GET /admin/mascotas?q=&especie=&estado=&sexo=&per_page= */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Mascota::class);

        $texto = trim((string) $request->query('q'));

        $mascotas = Mascota::query()
            ->with('publicacion')
            ->when($texto !== '', fn ($q) => $q->where(fn ($q) => $q->where('nombre', 'like', "%{$texto}%")->orWhere('raza', 'like', "%{$texto}%")))
            ->when($request->filled('especie'), fn ($q) => $q->where('especie', $request->query('especie')))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->query('estado')))
            ->when($request->filled('sexo'), fn ($q) => $q->where('sexo', $request->query('sexo')))
            ->orderBy('nombre')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return MascotaResource::collection($mascotas);
    }

    /** GET /admin/mascotas/{id} */
    public function show(int $id): MascotaResource
    {
        $mascota = Mascota::with('publicacion')->findOrFail($id);

        Gate::authorize('view', $mascota);

        return new MascotaResource($mascota);
    }

    /** POST /admin/mascotas — acepta JSON o multipart (con el campo "foto"). */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Mascota::class);

        $mascota = $this->guardar($request, null);

        return (new MascotaResource($mascota))->response()->setStatusCode(201);
    }

    /** PUT /admin/mascotas/{id} */
    public function update(Request $request, int $id)
    {
        $mascota = Mascota::with('publicacion')->findOrFail($id);

        Gate::authorize('update', $mascota);

        return new MascotaResource($this->guardar($request, $mascota));
    }

    /** DELETE /admin/mascotas/{id} — 409 si tiene solicitudes o registros clínicos. */
    public function destroy(int $id): Response
    {
        $mascota = Mascota::with('publicacion')->findOrFail($id);

        Gate::authorize('delete', $mascota);

        $this->servicio->eliminar($mascota);

        return response()->noContent();
    }

    private function guardar(Request $request, ?Mascota $mascota): Mascota
    {
        $datos = $request->validate(MascotaService::reglas() + [
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($errores = $this->servicio->errores($datos)) {
            throw ValidationException::withMessages($errores);
        }

        return $this->servicio->guardar($mascota, $datos, $request->file('foto'));
    }
}
