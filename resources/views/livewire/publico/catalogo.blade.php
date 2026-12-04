<?php

use App\Models\Publicacion;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.public')] class extends Component {
    use WithPagination;

    #[Url]
    public string $especie = '';

    #[Url]
    public string $buscar = '';

    public function elegirEspecie(string $especie): void
    {
        $this->especie = in_array($especie, ['Perro', 'Gato'], true) ? $especie : '';
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset('especie', 'buscar');
        $this->resetPage();
    }

    public function updatingBuscar(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $texto = trim($this->buscar);

        $consulta = Publicacion::disponibles()
            ->with('mascota')
            ->when($this->especie !== '', fn ($q) => $q->whereHas('mascota', fn ($m) => $m->where('especie', $this->especie)))
            ->when($texto !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('titulo', 'like', "%{$texto}%")
                ->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', "%{$texto}%")->orWhere('raza', 'like', "%{$texto}%"))
            ))
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id_publicacion');

        return [
            'publicaciones' => $consulta->paginate(9),
            'totalDisponibles' => Publicacion::disponibles()->count(),
        ];
    }
}; ?>

<div class="mx-auto max-w-6xl px-5 py-12">
    <div class="max-w-2xl">
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">Mascotas disponibles</h1>
        <p class="mt-2 text-zinc-600 dark:text-zinc-400">Perfiles completos con información clara.</p>
    </div>

    <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por especie">
            @foreach (['' => 'Todos', 'Perro' => 'Perros', 'Gato' => 'Gatos'] as $valor => $etiqueta)
                <button
                    type="button"
                    wire:click="elegirEspecie('{{ $valor }}')"
                    aria-pressed="{{ $especie === $valor ? 'true' : 'false' }}"
                    class="h-10 rounded-full border px-5 text-sm font-semibold transition {{ $especie === $valor ? 'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-900' : 'border-zinc-300 hover:border-zinc-900 dark:border-zinc-600 dark:hover:border-white' }}"
                >{{ $etiqueta }}</button>
            @endforeach
        </div>

        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="buscar" icon="magnifying-glass" placeholder="Buscar por nombre o raza" aria-label="Buscar mascota" />
        </div>
    </div>

    <p class="mt-6 text-sm text-zinc-500">Mostrando {{ $publicaciones->count() }} de {{ $publicaciones->total() }} mascotas</p>

    @if ($publicaciones->isNotEmpty())
        <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($publicaciones as $publicacion)
                <x-pet-card :publicacion="$publicacion" wire:key="catalogo-{{ $publicacion->id_publicacion }}" />
            @endforeach
        </div>

        @if ($publicaciones->hasPages())
            <div class="mt-8">{{ $publicaciones->links() }}</div>
        @endif
    @else
        <div class="mt-4 rounded-2xl border border-dashed border-zinc-300 px-6 py-16 text-center dark:border-zinc-700">
            <p class="font-medium">No encontramos mascotas con esos filtros.</p>
            <p class="mt-1 text-sm text-zinc-500">Prueba con otra especie o con otro nombre.</p>
            <flux:button class="mt-5" wire:click="limpiar">Ver todas las mascotas</flux:button>
        </div>
    @endif
</div>
