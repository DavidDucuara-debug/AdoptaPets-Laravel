<?php

use App\Models\Mascota;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Volt\Component;

new class extends Component {
    public int $mascotaId;

    public function mount(int $id): void
    {
        $mascota = Mascota::findOrFail($id);

        Gate::authorize('view', $mascota);

        $this->mascotaId = $mascota->id_mascota;
    }

    public function with(): array
    {
        $mascota = Mascota::with(['publicacion', 'rescatista', 'fundacion'])->findOrFail($this->mascotaId);

        $publicaciones = DB::table('publicacion')->where('id_mascota', $mascota->id_mascota)->pluck('id_publicacion');

        return [
            'mascota' => $mascota,
            'solicitudes' => DB::table('solicitud_adopcion')->whereIn('id_publicacion', $publicaciones)->count(),
            'puedeEditar' => Auth::user()->can('update', $mascota),
        ];
    }
}; ?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('mascotas.index')" wire:navigate>Volver al listado</flux:button>

        @if ($puedeEditar)
            <flux:button size="sm" variant="primary" icon="pencil-square" :href="route('mascotas.edit', $mascota->id_mascota)" wire:navigate>Editar</flux:button>
        @endif
    </div>

    <x-flash />

    <div class="grid gap-6 lg:grid-cols-5">
        <x-mascota-foto :url="$mascota->foto_url" :alt="$mascota->nombre" class="aspect-[4/3] w-full rounded-2xl border border-zinc-200 lg:col-span-2 dark:border-zinc-700" />

        <div class="flex flex-col gap-4 lg:col-span-3">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <flux:heading size="xl" level="1">{{ $mascota->nombre }}</flux:heading>
                    <x-estado-badge :estado="$mascota->estado" />
                </div>
                <flux:subheading size="lg">{{ $mascota->especie }}@if ($mascota->raza) · {{ $mascota->raza }}@endif</flux:subheading>
            </div>

            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ([
                    'Edad' => $mascota->edad_texto,
                    'Sexo' => $mascota->sexo,
                    'Tamaño' => $mascota->tamano,
                    'Color' => $mascota->color,
                    'Peso' => $mascota->peso !== null ? $mascota->peso.' kg' : null,
                    'Salud' => $mascota->estado_salud,
                    'Esterilizado' => $mascota->esterilizado ? 'Sí' : 'No',
                    'Rescatada el' => $mascota->fecha_rescate?->translatedFormat('d M Y'),
                    'Origen' => $mascota->origen,
                ] as $etiqueta => $valor)
                    <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <dt class="text-xs text-zinc-500">{{ $etiqueta }}</dt>
                        <dd class="mt-0.5 text-sm font-medium">{{ $valor ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold">Publicación</h2>
            @if ($mascota->publicacion)
                <x-estado-badge :estado="$mascota->publicacion->estado" />
            @endif
        </div>

        @if ($mascota->publicacion)
            <p class="font-medium">{{ $mascota->publicacion->titulo }}</p>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $mascota->publicacion->descripcion ?: 'Sin descripción.' }}</p>
            <p class="mt-3 text-xs text-zinc-500">
                Publicada el {{ $mascota->publicacion->fecha_publicacion?->translatedFormat('d M Y') }} ·
                {{ $solicitudes }} {{ $solicitudes === 1 ? 'solicitud' : 'solicitudes' }} de adopción
            </p>
        @else
            <p class="text-sm text-zinc-500">Esta mascota todavía no tiene una publicación.</p>
        @endif
    </section>
</div>
