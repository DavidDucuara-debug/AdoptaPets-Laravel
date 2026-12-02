<?php

namespace App\Policies;

use App\Models\Solicitud;
use App\Models\User;

class SolicitudPolicy
{
    /** Administración y fundaciones gestionan todas las solicitudes. */
    private function esPersonal(User $usuario): bool
    {
        return $usuario->tieneRol('Administrador', 'Fundación');
    }

    private function esPropietario(User $usuario, Solicitud $solicitud): bool
    {
        return $usuario->tieneRol('Adoptante')
            && (int) $solicitud->id_adoptante === (int) $usuario->id_persona;
    }

    public function viewAny(User $usuario): bool
    {
        return $usuario->tieneRol('Administrador', 'Fundación', 'Adoptante');
    }

    public function view(User $usuario, Solicitud $solicitud): bool
    {
        return $this->esPersonal($usuario) || $this->esPropietario($usuario, $solicitud);
    }

    public function create(User $usuario): bool
    {
        return $usuario->tieneRol('Administrador', 'Fundación', 'Adoptante');
    }

    /** Editar el motivo y las observaciones, mientras siga en revisión. */
    public function update(User $usuario, Solicitud $solicitud): bool
    {
        return $solicitud->estaEnRevision() && $this->view($usuario, $solicitud);
    }

    /** El adoptante puede retirar su propia solicitud mientras siga en revisión. */
    public function cancelar(User $usuario, Solicitud $solicitud): bool
    {
        return $solicitud->estaEnRevision() && $this->esPropietario($usuario, $solicitud);
    }

    /** Aprobar, rechazar y dar seguimiento al proceso. */
    public function gestionar(User $usuario, Solicitud $solicitud): bool
    {
        return $this->esPersonal($usuario);
    }

    public function delete(User $usuario, Solicitud $solicitud): bool
    {
        return $usuario->tieneRol('Administrador');
    }
}
