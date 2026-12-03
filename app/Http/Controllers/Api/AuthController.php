<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\RegistrarAdoptante;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): array
    {
        $datos = $request->validate(
            ['correo' => 'required|email', 'password' => 'required'],
            ['correo.required' => 'Escribe tu correo.', 'correo.email' => 'Correo no válido.', 'password.required' => 'Escribe tu contraseña.']
        );

        // Mismo proveedor que la web: busca por el correo de `persona` y exige cuenta "Activo".
        $proveedor = Auth::guard('web')->getProvider();
        $usuario = $proveedor->retrieveByCredentials(['correo' => $datos['correo']]);

        $valido = $usuario && rescue(
            fn () => $proveedor->validateCredentials($usuario, ['password' => $datos['password']]),
            false,
            false
        );

        if (! $valido) {
            throw ValidationException::withMessages(['correo' => 'Correo o contraseña incorrectos.']);
        }

        $usuario->forceFill(['ultimo_acceso' => now()])->save();

        return [
            'token' => $usuario->createToken('movil')->plainTextToken,
            'nombre' => $usuario->persona->nombre,
        ];
    }

    public function registro(Request $request, RegistrarAdoptante $registrar): JsonResponse
    {
        $request->merge(['correo' => mb_strtolower(trim((string) $request->input('correo')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'max:200', 'regex:/^\S+\s+\S+/'],
            'correo' => 'required|email|max:150|unique:persona,correo_electronico',
            'celular' => ['required', 'regex:/^[0-9+ ]{7,20}$/'],
            'password' => ['required', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ], [
            'nombre.required' => 'Escribe tu nombre completo.', 'nombre.regex' => 'Escribe tu nombre y apellido.',
            'correo.unique' => 'Ya existe una cuenta con este correo.', 'correo.email' => 'Correo no válido.',
            'celular.regex' => 'Celular no válido.', 'password.min' => 'Mínimo 8 caracteres.',
            'password.regex' => 'Debe incluir letras y números.',
        ]);

        [$nombre, $apellido] = preg_split('/\s+/', trim($datos['nombre']), 2);

        $usuario = $registrar->ejecutar([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $datos['correo'],
            'telefono' => $datos['celular'],
            'password' => $datos['password'],
        ]);

        return response()->json([
            'token' => $usuario->createToken('movil')->plainTextToken,
            'nombre' => $nombre,
        ], 201);
    }

    public function logout(Request $request): array
    {
        $request->user()->currentAccessToken()->delete();

        return ['ok' => true];
    }
}
