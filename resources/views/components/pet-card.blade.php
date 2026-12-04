@props(['publicacion'])

@php($mascota = $publicacion->mascota)

<article {{ $attributes->class('flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900') }}>
    <a href="{{ route('catalogo.show', $publicacion->id_publicacion) }}" wire:navigate tabindex="-1" aria-hidden="true">
        <x-mascota-foto :url="$publicacion->foto_url" :alt="$mascota->nombre" class="aspect-[4/3] w-full" />
    </a>

    <div class="flex flex-1 flex-col gap-2 p-5">
        <div class="flex items-center justify-between">
            <span class="rounded-full border border-zinc-300 bg-zinc-100 px-2.5 py-0.5 text-xs font-medium dark:border-zinc-600 dark:bg-zinc-800">{{ $mascota->especie }}</span>
            <span class="text-xs text-zinc-500">{{ $mascota->edad_texto }}</span>
        </div>

        <h3 class="text-lg font-semibold leading-snug">{{ $publicacion->titulo }}</h3>
        <p class="line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $publicacion->descripcion }}</p>

        <div class="mt-auto flex items-center justify-between pt-3">
            <span class="text-xs font-semibold">Adopción</span>
            <flux:button size="sm" variant="primary" :href="route('catalogo.show', $publicacion->id_publicacion)" wire:navigate>Ver perfil</flux:button>
        </div>
    </div>
</article>
