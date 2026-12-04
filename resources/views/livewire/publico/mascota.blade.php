<?php

use App\Models\Publicacion;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.public')] class extends Component {
    public int $publicacionId;

    public function mount(int $id): void
    {
        // Solo se muestran mascotas que siguen disponibles; las demás responden 404.
        $this->publicacionId = Publicacion::disponibles()->findOrFail($id)->id_publicacion;
    }

    public function with(): array
    {
        return [
            'publicacion' => Publicacion::disponibles()->with('mascota')->findOrFail($this->publicacionId),
        ];
    }
}; ?>

@php($mascota = $publicacion->mascota)

<div class="mx-auto max-w-6xl px-5 py-10">
    <a href="{{ route('catalogo') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-white">
        <flux:icon.arrow-left class="size-4" /> Volver al catálogo
    </a>

    <div class="mt-6 grid gap-10 lg:grid-cols-2">
        <x-mascota-foto :url="$publicacion->foto_url" :alt="$mascota->nombre" class="aspect-[4/3] w-full rounded-3xl border border-zinc-200 dark:border-zinc-700" />

        <div class="flex flex-col">
            <span class="w-fit rounded-full border border-zinc-300 bg-zinc-100 px-3 py-1 text-xs font-medium dark:border-zinc-600 dark:bg-zinc-800">{{ $mascota->especie }}</span>

            <h1 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Conoce a {{ $mascota->nombre }}</h1>

            <p class="mt-4 max-w-prose text-zinc-600 dark:text-zinc-400">{{ $publicacion->descripcion ?: 'Pronto compartiremos más sobre su historia.' }}</p>

            <dl class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ([
                    'Especie' => $mascota->especie,
                    'Edad' => $mascota->edad_texto,
                    'Sexo' => $mascota->sexo,
                    'Tamaño' => $mascota->tamano,
                    'Esterilizado' => $mascota->esterilizado ? 'Sí' : 'No',
                    'Salud' => $mascota->estado_salud,
                ] as $etiqueta => $valor)
                    <div class="flex flex-col rounded-2xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900">
                        <dt class="order-2 mt-0.5 text-xs text-zinc-500">{{ $etiqueta }}</dt>
                        <dd class="font-semibold">{{ $valor ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-8 flex flex-wrap gap-3">
                <flux:button variant="primary" size="base" :href="route('solicitudes.create', ['publicacion' => $publicacion->id_publicacion])">Solicitar adopción</flux:button>
                <flux:button size="base" :href="route('catalogo')" wire:navigate>Seguir viendo</flux:button>
            </div>

            @guest
                <p class="mt-4 text-sm text-zinc-500">
                    Inicia sesión o crea una cuenta para solicitar la adopción de {{ $mascota->nombre }}.
                </p>
            @endguest
        </div>
    </div>
</div>
