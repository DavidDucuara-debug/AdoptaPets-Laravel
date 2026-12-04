@php($usuario = auth()->user())

<flux:dropdown position="bottom" align="end">
    <flux:profile :initials="$usuario->initials()" :name="$usuario->persona->nombre" icon-trailing="chevron-down" />

    <flux:menu class="w-64">
        <div class="px-2 py-2 text-left text-sm">
            <p class="truncate font-semibold">{{ $usuario->name }}</p>
            <p class="truncate text-xs text-zinc-500">{{ $usuario->email }}</p>
        </div>

        <flux:menu.separator />

        @if ($usuario->esPersonal())
            <flux:menu.item icon="home" :href="route('dashboard')">Ir al panel</flux:menu.item>
        @endif

        @can('viewAny', \App\Models\Solicitud::class)
            <flux:menu.item icon="clipboard-document-list" :href="route('solicitudes.index')">
                {{ $usuario->esPersonal() ? 'Solicitudes' : 'Mis solicitudes' }}
            </flux:menu.item>
        @endcan

        <flux:menu.item icon="cog" :href="route('settings.profile')">Mi perfil</flux:menu.item>

        <flux:menu.separator />

        <form method="POST" action="{{ route('logout') }}" class="w-full">
            @csrf
            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">Cerrar sesión</flux:menu.item>
        </form>
    </flux:menu>
</flux:dropdown>
