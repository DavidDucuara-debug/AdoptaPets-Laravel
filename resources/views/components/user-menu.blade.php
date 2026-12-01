@props([
    'position' => 'bottom',
    'align' => 'start',
    'compact' => false,
])

@php
    $usuario = auth()->user();
    $roles = $usuario->roles->pluck('nombre')->join(', ');
@endphp

<flux:dropdown :position="$position" :align="$align">
    @if ($compact)
        <flux:profile :initials="$usuario->initials()" icon-trailing="chevron-down" />
    @else
        <flux:profile :name="$usuario->name" :initials="$usuario->initials()" icon-trailing="chevrons-up-down" />
    @endif

    <flux:menu class="w-[240px]">
        <div class="flex items-center gap-2 px-2 py-2 text-left text-sm">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-semibold text-white dark:bg-white dark:text-zinc-900">
                {{ $usuario->initials() }}
            </span>

            <div class="grid flex-1 leading-tight">
                <span class="truncate font-semibold">{{ $usuario->name }}</span>
                <span class="truncate text-xs text-zinc-500">{{ $usuario->email }}</span>
                @if ($roles)
                    <span class="truncate text-xs text-zinc-500">{{ $roles }}</span>
                @endif
            </div>
        </div>

        <flux:menu.separator />

        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Configuración</flux:menu.item>

        <flux:menu.separator />

        <form method="POST" action="{{ route('logout') }}" class="w-full">
            @csrf
            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                Cerrar sesión
            </flux:menu.item>
        </form>
    </flux:menu>
</flux:dropdown>
