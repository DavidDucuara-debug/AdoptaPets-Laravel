<?php

namespace App\Actions\Auth;

use App\Models\Persona;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Registra un adoptante completo: persona + adoptante + usuario + rol.
 * Se reutiliza desde la web (Livewire) y, más adelante, desde la API.
 */
class RegistrarAdoptante
{
    /**
     * @param  array{nombre:string, apellido:string, email:string, telefono:string, password:string}  $datos
     */
    public function ejecutar(array $datos): User
    {
        return DB::transaction(function () use ($datos) {
            $persona = Persona::create([
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'correo_electronico' => mb_strtolower(trim($datos['email'])),
                'telefono' => $datos['telefono'],
            ]);

            DB::table('adoptante')->insert(['id_persona' => $persona->id_persona]);

            $usuario = User::create([
                'id_persona' => $persona->id_persona,
                'nombre_usuario' => $this->nombreUsuarioUnico($datos['email']),
                'password' => Hash::make($datos['password']),
                'estado' => 'Activo',
            ]);

            $idRol = DB::table('rol')->where('nombre', 'Adoptante')->value('id_rol');

            DB::table('usuario_rol')->insert([
                'id_usuario' => $usuario->id_usuario,
                'id_rol' => $idRol,
            ]);

            return $usuario;
        });
    }

    private function nombreUsuarioUnico(string $correo): string
    {
        $base = Str::of(Str::before($correo, '@'))
            ->lower()
            ->replaceMatches('/[^a-z0-9_.]/', '')
            ->limit(40, '')
            ->toString() ?: 'usuario';

        $nombre = $base;
        $contador = 1;

        while (DB::table('usuario')->where('nombre_usuario', $nombre)->exists()) {
            $nombre = $base.$contador++;
        }

        return $nombre;
    }
}
