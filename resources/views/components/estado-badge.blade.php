@props(['estado' => null])

@php
    $color = match ($estado) {
        'Disponible', 'Aprobada', 'Activa' => 'green',
        'En proceso', 'En revisión', 'Pendiente' => 'amber',
        'Rechazada' => 'red',
        default => 'zinc',
    };
@endphp

<flux:badge :color="$color" size="sm">{{ $estado ?: 'Sin estado' }}</flux:badge>
