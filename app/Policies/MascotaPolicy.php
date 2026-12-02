<?php

namespace App\Policies;

use App\Models\Mascota;
use App\Models\User;

class MascotaPolicy
{
    /** Pueden consultar el módulo. */
    public function viewAny(User $usuario): bool
    {
        return $usuario->tieneRol('Administrador', 'Rescatista', 'Veterinario', 'Fundación');
    }

    public function view(User $usuario, Mascota $mascota): bool
    {
        return $this->viewAny($usuario);
    }

    /** Pueden registrar y editar mascotas. */
    public function create(User $usuario): bool
    {
        return $usuario->tieneRol('Administrador', 'Rescatista', 'Fundación');
    }

    public function update(User $usuario, Mascota $mascota): bool
    {
        return $this->create($usuario);
    }

    /** Solo administración y fundaciones pueden eliminar. */
    public function delete(User $usuario, Mascota $mascota): bool
    {
        return $usuario->tieneRol('Administrador', 'Fundación');
    }
}
