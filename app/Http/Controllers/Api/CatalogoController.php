<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PetResource;
use App\Models\Publicacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Catálogo público de mascotas disponibles (contrato de la app móvil). */
class CatalogoController extends Controller
{
    public function index(Request $request): array
    {
        $consulta = Publicacion::disponibles()->with('mascota')->orderByDesc('fecha_publicacion');

        if (in_array($request->query('especie'), ['Perro', 'Gato'], true)) {
            $consulta->whereHas('mascota', fn ($m) => $m->where('especie', $request->query('especie')));
        }

        if ($request->filled('limit')) {
            $consulta->limit(max(1, min((int) $request->query('limit'), 100)));
        }

        return [
            'total' => Publicacion::disponibles()->count(),
            'data' => $consulta->get()->map(fn ($p) => (new PetResource($p))->resolve())->values(),
        ];
    }

    public function show(int $id): JsonResponse
    {
        $publicacion = Publicacion::disponibles()->with('mascota')->findOrFail($id);

        return response()->json((new PetResource($publicacion))->resolve());
    }
}
