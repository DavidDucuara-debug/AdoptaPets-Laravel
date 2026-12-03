<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PerfilController extends Controller
{
    public function show(Request $request): array
    {
        return ['data' => $this->datos($request->user())];
    }

    public function update(Request $request): array
    {
        $usuario = $request->user();
        $persona = $usuario->persona;

        $request->merge(['correo' => mb_strtolower(trim((string) $request->input('correo')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'apellido' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:150', Rule::unique('persona', 'correo_electronico')->ignore($persona->id_persona, 'id_persona')],
            'telefono' => ['nullable', 'regex:/^[0-9+\s-]{7,20}$/'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'ciudad' => ['nullable', 'string', 'max:100'],
        ], [
            'correo.unique' => 'Ya existe una cuenta con este correo.',
            'telefono.regex' => 'Celular no válido.',
        ]);

        $persona->update([
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'correo_electronico' => $datos['correo'],
            'telefono' => $datos['telefono'] ?? null,
            'direccion' => $datos['direccion'] ?? null,
            'ciudad' => $datos['ciudad'] ?? null,
        ]);

        return ['data' => $this->datos($usuario->fresh())];
    }

    private function datos(User $usuario): array
    {
        $persona = $usuario->persona;

        return [
            'id' => $usuario->id_usuario,
            'usuario' => $usuario->nombre_usuario,
            'nombre' => $persona->nombre,
            'apellido' => $persona->apellido,
            'correo' => $persona->correo_electronico,
            'telefono' => $persona->telefono,
            'direccion' => $persona->direccion,
            'ciudad' => $persona->ciudad,
            'roles' => $usuario->roles()->pluck('nombre')->all(),
        ];
    }
}
