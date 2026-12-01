<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;

/**
 * Proveedor de autenticación: busca al usuario por el correo de `persona`
 * y solo deja entrar a cuentas con estado "Activo".
 */
class UsuarioUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        $usuario = parent::retrieveById($identifier);

        // Si la cuenta se desactiva, la sesión abierta deja de ser válida.
        return $usuario && $usuario->estaActivo() ? $usuario : null;
    }

    public function retrieveByCredentials(array $credentials)
    {
        $correo = $credentials['correo'] ?? $credentials['email'] ?? null;

        if (! is_string($correo) || trim($correo) === '') {
            return null;
        }

        return $this->newModelQuery()
            ->whereHas('persona', fn ($consulta) => $consulta->where(
                'correo_electronico',
                mb_strtolower(trim($correo))
            ))
            ->first();
    }

    public function validateCredentials(UserContract $user, array $credentials): bool
    {
        if (! $user->estaActivo()) {
            return false;
        }

        return parent::validateCredentials($user, $credentials);
    }
}
