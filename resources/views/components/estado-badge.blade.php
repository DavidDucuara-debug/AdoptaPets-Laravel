@props(['estado' => null])

@php
    $color = match ($estado) {
        'Disponible', 'Aprobada', 'Activa', 'Finalizado' => 'green',
        'En proceso', 'En revisión', 'Pendiente' => 'amber',
        'En curso' => 'blue',
        'Rechazada' => 'red',
        default => 'zinc',
    };
@endphp

<flux:badge :color="$color" size="sm">{{ $estado ?: 'Sin estado' }}</flux:badge>
