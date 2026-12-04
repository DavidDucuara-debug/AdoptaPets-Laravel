@php
    $usuario = auth()->user();
    $esPersonal = $usuario->esPersonal();

    // Cada módulo aparece solo cuando su ruta existe y el rol tiene permiso.
    $modulos = collect([
        ['etiqueta' => 'Mascotas', 'icono' => 'heart', 'ruta' => 'mascotas.index', 'activa' => 'mascotas.*',
            'roles' => ['Administrador', 'Rescatista', 'Veterinario', 'Fundación']],
        ['etiqueta' => $esPersonal ? 'Solicitudes' : 'Mis solicitudes', 'icono' => 'clipboard-document-list', 'ruta' => 'solicitudes.index', 'activa' => 'solicitudes.*',
            'roles' => ['Administrador', 'Fundación', 'Adoptante']],
        ['etiqueta' => 'Reportes', 'icono' => 'chart-bar', 'ruta' => 'reportes.index', 'activa' => 'reportes.*',
            'roles' => ['Administrador', 'Fundación']],
    ])->filter(fn ($modulo) => Route::has($modulo['ruta']) && $usuario->tieneRol(...$modulo['roles']));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
        <flux:sidebar sticky stashable class="border-r border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('dashboard') }}" class="mr-5 flex items-center space-x-2" wire:navigate>
                <x-app-logo />
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group heading="General" class="grid">
                    <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>{{ $esPersonal ? 'Panel' : 'Mi cuenta' }}</flux:navlist.item>
                </flux:navlist.group>

                @if ($modulos->isNotEmpty())
                    <flux:navlist.group :heading="$esPersonal ? 'Gestión' : 'Mi adopción'" class="grid">
                        @foreach ($modulos as $modulo)
                            <flux:navlist.item
                                :icon="$modulo['icono']"
                                :href="route($modulo['ruta'])"
                                :current="request()->routeIs($modulo['activa'])"
                                wire:navigate
                            >{{ $modulo['etiqueta'] }}</flux:navlist.item>
                        @endforeach
                    </flux:navlist.group>
                @endif
            </flux:navlist>

            <flux:spacer />

            <flux:navlist variant="outline">
                @unless ($esPersonal)
                    <flux:navlist.item icon="heart" :href="route('catalogo')" wire:navigate>Ver mascotas</flux:navlist.item>
                @endunless
                <flux:navlist.item icon="globe-alt" :href="route('home')">Sitio público</flux:navlist.item>
            </flux:navlist>

            <x-user-menu />
        </flux:sidebar>

        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <x-user-menu compact position="top" align="end" />
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
