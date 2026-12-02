<?php

use App\Models\Mascota;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Url]
    public string $buscar = '';

    #[Url]
    public string $especie = '';

    #[Url]
    public string $estado = '';

    #[Url]
    public string $sexo = '';

    public ?int $mascotaAEliminar = null;

    public string $nombreAEliminar = '';

    /** Al cambiar un filtro se vuelve a la primera página. */
    public function updating(string $propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'especie', 'estado', 'sexo'], true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset('buscar', 'especie', 'estado', 'sexo');
        $this->resetPage();
    }

    public function confirmarEliminar(int $id): void
    {
        $mascota = Mascota::findOrFail($id);

        Gate::authorize('delete', $mascota);

        $this->mascotaAEliminar = $mascota->id_mascota;
        $this->nombreAEliminar = $mascota->nombre;

        Flux::modal('confirmar-eliminar')->show();
    }

    public function eliminar(): void
    {
        $mascota = Mascota::with('publicacion')->findOrFail($this->mascotaAEliminar);

        Gate::authorize('delete', $mascota);

        Flux::modal('confirmar-eliminar')->close();

        $publicaciones = DB::table('publicacion')
            ->where('id_mascota', $mascota->id_mascota)
            ->pluck('id_publicacion');

        $tieneSolicitudes = DB::table('solicitud_adopcion')->whereIn('id_publicacion', $publicaciones)->exists();
        $tieneRegistros = DB::table('registro_clinico')->where('id_mascota', $mascota->id_mascota)->exists();

        if ($tieneSolicitudes || $tieneRegistros) {
            session()->flash('error', "No se puede eliminar a {$mascota->nombre} porque tiene solicitudes de adopción o registros clínicos. Si ya no está disponible, cámbiale el estado.");
            $this->reset('mascotaAEliminar', 'nombreAEliminar');

            return;
        }

        $foto = $mascota->publicacion?->fotografia_principal;

        // La publicación se elimina en cascada desde la base de datos.
        DB::transaction(fn () => $mascota->delete());

        if ($foto && ! str_starts_with($foto, 'http')) {
            Storage::disk('public')->delete($foto);
        }

        session()->flash('exito', "{$mascota->nombre} fue eliminada correctamente.");
        $this->reset('mascotaAEliminar', 'nombreAEliminar');
    }

    public function with(): array
    {
        Gate::authorize('viewAny', Mascota::class);

        $usuario = Auth::user();
        $texto = trim($this->buscar);

        $mascotas = Mascota::query()
            ->with('publicacion')
            ->when($texto !== '', fn ($consulta) => $consulta->where(
                fn ($q) => $q->where('nombre', 'like', "%{$texto}%")->orWhere('raza', 'like', "%{$texto}%")
            ))
            ->when($this->especie !== '', fn ($consulta) => $consulta->where('especie', $this->especie))
            ->when($this->estado !== '', fn ($consulta) => $consulta->where('estado', $this->estado))
            ->when($this->sexo !== '', fn ($consulta) => $consulta->where('sexo', $this->sexo))
            ->orderBy('nombre')
            ->paginate(8);

        return [
            'mascotas' => $mascotas,
            'puedeCrear' => $usuario->can('create', Mascota::class),
            'puedeEliminar' => $usuario->can('delete', new Mascota),
            'hayFiltros' => $texto !== '' || $this->especie !== '' || $this->estado !== '' || $this->sexo !== '',
        ];
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Mascotas</flux:heading>
            <flux:subheading size="lg">Consulta y administra las mascotas registradas en la plataforma.</flux:subheading>
        </div>

        @if ($puedeCrear)
            <flux:button variant="primary" icon="plus" :href="route('mascotas.create')" wire:navigate>Nueva mascota</flux:button>
        @endif
    </div>

    <x-flash />

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <flux:input wire:model.live.debounce.300ms="buscar" icon="magnifying-glass" placeholder="Buscar por nombre o raza" aria-label="Buscar" />
        </div>

        <flux:select wire:model.live="especie" aria-label="Especie">
            <flux:select.option value="">Todas las especies</flux:select.option>
            @foreach (\App\Models\Mascota::ESPECIES as $opcion)
                <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="estado" aria-label="Estado">
            <flux:select.option value="">Todos los estados</flux:select.option>
            @foreach (\App\Models\Mascota::ESTADOS as $opcion)
                <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="sexo" aria-label="Sexo">
            <flux:select.option value="">Ambos sexos</flux:select.option>
            @foreach (\App\Models\Mascota::SEXOS as $opcion)
                <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <section class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs text-zinc-500">
                    <tr class="border-b border-zinc-100 dark:border-zinc-800">
                        <th class="px-5 py-3 font-medium">Mascota</th>
                        <th class="px-3 py-3 font-medium">Especie</th>
                        <th class="px-3 py-3 font-medium">Edad</th>
                        <th class="px-3 py-3 font-medium">Sexo</th>
                        <th class="px-3 py-3 font-medium">Estado</th>
                        <th class="px-5 py-3 text-right font-medium">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mascotas as $mascota)
                        <tr wire:key="mascota-{{ $mascota->id_mascota }}" class="border-t border-zinc-100 first:border-t-0 dark:border-zinc-800">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <x-mascota-foto :url="$mascota->foto_url" :alt="$mascota->nombre" class="size-12 rounded-xl" />
                                    <div>
                                        <p class="font-medium">{{ $mascota->nombre }}</p>
                                        <p class="text-xs text-zinc-500">{{ $mascota->raza ?: 'Raza no indicada' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3">{{ $mascota->especie }}</td>
                            <td class="px-3 py-3">{{ $mascota->edad_texto }}</td>
                            <td class="px-3 py-3">{{ $mascota->sexo }}</td>
                            <td class="px-3 py-3"><x-estado-badge :estado="$mascota->estado" /></td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" title="Ver ficha" :href="route('mascotas.show', $mascota->id_mascota)" wire:navigate />
                                    @if ($puedeCrear)
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" title="Editar" :href="route('mascotas.edit', $mascota->id_mascota)" wire:navigate />
                                    @endif
                                    @if ($puedeEliminar)
                                        <flux:button size="sm" variant="ghost" icon="trash" title="Eliminar" wire:click="confirmarEliminar({{ $mascota->id_mascota }})" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-zinc-500">
                                @if ($hayFiltros)
                                    Ninguna mascota coincide con los filtros.
                                    <button type="button" wire:click="limpiarFiltros" class="font-medium text-zinc-900 underline dark:text-white">Limpiar filtros</button>
                                @else
                                    Todavía no hay mascotas registradas.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($mascotas->hasPages())
            <div class="border-t border-zinc-100 px-5 py-3 dark:border-zinc-800">
                {{ $mascotas->links() }}
            </div>
        @endif
    </section>

    <flux:modal name="confirmar-eliminar" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Eliminar mascota</flux:heading>
                <flux:text class="mt-2">
                    ¿Seguro que quieres eliminar a <strong>{{ $nombreAEliminar }}</strong> y su publicación? Esta acción no se puede deshacer.
                </flux:text>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancelar</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="eliminar">Eliminar</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
