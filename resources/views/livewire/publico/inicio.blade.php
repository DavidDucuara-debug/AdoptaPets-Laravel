<?php

use App\Models\Publicacion;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.public')] class extends Component {
    public function with(): array
    {
        $disponibles = Publicacion::disponibles()
            ->with('mascota')
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id_publicacion')
            ->get();

        return [
            'total' => $disponibles->count(),
            'destacada' => $disponibles->first(fn ($p) => $p->foto_url) ?? $disponibles->first(),
            'destacadas' => $disponibles->take(3),
            'mas' => $disponibles->slice(3, 3),
        ];
    }
}; ?>

<div>
    {{-- Portada --}}
    <section class="bg-zinc-100 dark:bg-zinc-900">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 py-14 lg:grid-cols-2 lg:py-20">
            <div>
                <span class="inline-block rounded-full border border-zinc-300 bg-white px-3 py-1 text-xs font-medium dark:border-zinc-600 dark:bg-zinc-800">Adopción responsable</span>

                <h1 class="mt-5 text-4xl font-semibold leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">Encuentra a tu compañero ideal</h1>

                <p class="mt-5 max-w-lg text-base text-zinc-600 dark:text-zinc-400">
                    Explora perfiles completos, conoce sus personalidades y encuentra una mascota que se adapte a tu ritmo, tu hogar y tu familia.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <flux:button variant="primary" size="base" :href="route('catalogo')" wire:navigate>Ver perfiles</flux:button>
                    <flux:button size="base" :href="route('home').'#como-funciona'">Cómo funciona</flux:button>
                </div>

                <dl class="mt-10 grid max-w-md grid-cols-3 gap-3">
                    <div class="flex flex-col rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-950">
                        <dt class="order-2 mt-1 text-xs text-zinc-500">mascotas disponibles</dt>
                        <dd class="text-2xl font-semibold">{{ $total }}</dd>
                    </div>
                    <div class="flex flex-col rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-950">
                        <dt class="order-2 mt-1 text-xs text-zinc-500">acompañamiento personalizado</dt>
                        <dd class="text-2xl font-semibold">24/7</dd>
                    </div>
                    <div class="flex flex-col rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-950">
                        <dt class="order-2 mt-1 text-xs text-zinc-500">adopción con seguimiento</dt>
                        <dd class="text-2xl font-semibold">100%</dd>
                    </div>
                </dl>
            </div>

            {{-- Mascota destacada --}}
            <div class="relative">
                @if ($destacada)
                    <a href="{{ route('catalogo.show', $destacada->id_publicacion) }}" wire:navigate class="block">
                        <x-mascota-foto :url="$destacada->foto_url" :alt="$destacada->mascota->nombre" class="aspect-[4/3] w-full rounded-3xl border border-zinc-200 dark:border-zinc-700" />
                    </a>
                    <span class="absolute left-4 top-4 inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-900 shadow-xs">
                        <span class="size-2 rounded-full bg-zinc-900"></span> Mascota destacada
                    </span>
                    <div class="mt-4 flex items-center justify-between gap-4">
                        <div>
                            <p class="font-semibold">{{ $destacada->titulo }}</p>
                            <p class="text-sm text-zinc-500">{{ $destacada->mascota->especie }} · {{ $destacada->mascota->edad_texto }}</p>
                        </div>
                        <flux:button size="sm" :href="route('catalogo.show', $destacada->id_publicacion)" wire:navigate>Conocer</flux:button>
                    </div>
                @else
                    <x-mascota-foto class="aspect-[4/3] w-full rounded-3xl border border-zinc-200 dark:border-zinc-700" />
                @endif
            </div>
        </div>
    </section>

    {{-- Perfiles destacados --}}
    <section class="mx-auto max-w-6xl px-5 py-16">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Perfiles destacados</h2>
                <p class="mt-2 max-w-xl text-zinc-600 dark:text-zinc-400">Historias cercanas para que puedas conocer a tus próximos compañeros de vida.</p>
            </div>
            <flux:button :href="route('catalogo')" wire:navigate>Ver todos los perfiles</flux:button>
        </div>

        @if ($destacadas->isNotEmpty())
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($destacadas as $publicacion)
                    <x-pet-card :publicacion="$publicacion" wire:key="destacada-{{ $publicacion->id_publicacion }}" />
                @endforeach
            </div>
        @else
            <p class="rounded-2xl border border-dashed border-zinc-300 py-12 text-center text-zinc-500 dark:border-zinc-700">
                Pronto tendremos nuevos compañeros esperando un hogar.
            </p>
        @endif
    </section>

    {{-- Cómo funciona --}}
    <section id="como-funciona" class="scroll-mt-16 bg-zinc-50 dark:bg-zinc-900">
        <div class="mx-auto max-w-6xl px-5 py-16">
            <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Cómo funciona la adopción</h2>
            <p class="mt-2 max-w-xl text-zinc-600 dark:text-zinc-400">Un proceso pensado para que la decisión sea tranquila, informada y segura para ti y para la mascota.</p>

            <ol class="mt-8 grid gap-4 md:grid-cols-3">
                @foreach ([
                    ['Explora perfiles', 'Conoce edades, temperamentos y antecedentes para elegir mejor.'],
                    ['Solicita el proceso', 'Inicia la solicitud y coordinamos la entrevista y la visita al hogar.'],
                    ['Resultado', 'Recibes seguimiento y orientación para que la transición sea segura.'],
                ] as $indice => [$titulo, $texto])
                    <li class="flex gap-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-950">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full border border-zinc-300 text-sm font-semibold dark:border-zinc-600">{{ $indice + 1 }}</span>
                        <div>
                            <p class="font-semibold">{{ $titulo }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $texto }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Más mascotas --}}
    @if ($mas->isNotEmpty())
        <section class="mx-auto max-w-6xl px-5 py-16">
            <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">Más mascotas disponibles</h2>
            <p class="mt-2 mb-8 max-w-xl text-zinc-600 dark:text-zinc-400">Perfiles completos con información clara para que puedas elegir con confianza.</p>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($mas as $publicacion)
                    <x-pet-card :publicacion="$publicacion" wire:key="mas-{{ $publicacion->id_publicacion }}" />
                @endforeach
            </div>
        </section>
    @endif
</div>
