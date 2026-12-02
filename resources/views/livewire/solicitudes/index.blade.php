<?php

use App\Models\Solicitud;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Url]
    public string $buscar = '';

    #[Url]
    public string $estado = '';

    public ?int $solicitudAEliminar = null;

    public string $etiquetaAEliminar = '';

    public function updating(string $propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'estado'], true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset('buscar', 'estado');
        $this->resetPage();
    }

    public function confirmarEliminar(int $id): void
    {
        $solicitud = Solicitud::with('publicacion.mascota')->findOrFail($id);

        Gate::authorize('delete', $solicitud);

        $this->solicitudAEliminar = $solicitud->id_solicitud;
        $this->etiquetaAEliminar = '#'.$solicitud->id_solicitud.' · '.($solicitud->publicacion?->mascota?->nombre ?? 'mascota');

        Flux::modal('confirmar-eliminar')->show();
    }

    public function eliminar(): void
    {
        $solicitud = Solicitud::findOrFail($this->solicitudAEliminar);

        Gate::authorize('delete', $solicitud);

        Flux::modal('confirmar-eliminar')->close();

        // Una solicitud con proceso de adopción forma parte del historial y no se borra.
        if (DB::table('proceso_adopcion')->where('id_solicitud', $solicitud->id_solicitud)->exists()) {
            session()->flash('error', 'No se puede eliminar una solicitud que ya tiene un proceso de adopción. Forma parte del historial.');
            $this->reset('solicitudAEliminar', 'etiquetaAEliminar');

            return;
        }

        $solicitud->delete();

        session()->flash('exito', 'La solicitud fue eliminada.');
        $this->reset('solicitudAEliminar', 'etiquetaAEliminar');
    }

    public function with(): array
    {
        Gate::authorize('viewAny', Solicitud::class);

        $usuario = Auth::user();
        $esPersonal = $usuario->tieneRol('Administrador', 'Fundación');
        $texto = trim($this->buscar);

        $solicitudes = Solicitud::query()
            ->with(['publicacion.mascota', 'adoptante'])
            // Un adoptante solo ve sus propias solicitudes.
            ->when(! $esPersonal, fn ($consulta) => $consulta->where('id_adoptante', $usuario->id_persona))
            ->when($texto !== '', fn ($consulta) => $consulta->where(fn ($q) => $q
                ->whereHas('publicacion.mascota', fn ($m) => $m->where('nombre', 'like', "%{$texto}%"))
                ->orWhereHas('adoptante', fn ($p) => $p->where('nombre', 'like', "%{$texto}%")->orWhere('apellido', 'like', "%{$texto}%"))
            ))
            ->when($this->estado !== '', fn ($consulta) => $consulta->where('estado', $this->estado))
            ->orderByDesc('fecha_solicitud')
            ->paginate(8);

        return [
            'solicitudes' => $solicitudes,
            'esPersonal' => $esPersonal,
            'puedeEliminar' => $usuario->can('delete', new Solicitud),
            'hayFiltros' => $texto !== '' || $this->estado !== '',
        ];
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ $esPersonal ? 'Solicitudes de adopción' : 'Mis solicitudes' }}</flux:heading>
            <flux:subheading size="lg">
                {{ $esPersonal ? 'Revisa las solicitudes y da seguimiento a cada adopción.' : 'Sigue el estado de tus solicitudes de adopción.' }}
            </flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('solicitudes.create')" wire:navigate>Nueva solicitud</flux:button>
    </div>

    <x-flash />

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="sm:col-span-2">
            <flux:input wire:model.live.debounce.300ms="buscar" icon="magnifying-glass" :placeholder="$esPersonal ? 'Buscar por mascota o adoptante' : 'Buscar por mascota'" aria-label="Buscar" />
        </div>

        <flux:select wire:model.live="estado" aria-label="Estado">
            <flux:select.option value="">Todos los estados</flux:select.option>
            @foreach (\App\Models\Solicitud::ESTADOS as $opcion)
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
                        @if ($esPersonal)
                            <th class="px-3 py-3 font-medium">Adoptante</th>
                        @endif
                        <th class="px-3 py-3 font-medium">Fecha</th>
                        <th class="px-3 py-3 font-medium">Estado</th>
                        <th class="px-5 py-3 text-right font-medium">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($solicitudes as $solicitud)
                        @php($mascota = $solicitud->publicacion?->mascota)
                        <tr wire:key="solicitud-{{ $solicitud->id_solicitud }}" class="border-t border-zinc-100 first:border-t-0 dark:border-zinc-800">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <x-mascota-foto :url="$solicitud->publicacion?->foto_url" :alt="$mascota?->nombre ?? ''" class="size-12 rounded-xl" />
                                    <div>
                                        <p class="font-medium">{{ $mascota?->nombre ?? 'Mascota eliminada' }}</p>
                                        <p class="text-xs text-zinc-500">Solicitud #{{ $solicitud->id_solicitud }} · {{ $mascota?->especie }}</p>
                                    </div>
                                </div>
                            </td>
                            @if ($esPersonal)
                                <td class="px-3 py-3">{{ $solicitud->adoptante?->nombre_completo }}</td>
                            @endif
                            <td class="px-3 py-3 text-zinc-500">{{ $solicitud->fecha_solicitud?->translatedFormat('d M Y') }}</td>
                            <td class="px-3 py-3"><x-estado-badge :estado="$solicitud->estado" /></td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" title="Ver detalle" :href="route('solicitudes.show', $solicitud->id_solicitud)" wire:navigate />
                                    @can('update', $solicitud)
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" title="Editar" :href="route('solicitudes.edit', $solicitud->id_solicitud)" wire:navigate />
                                    @endcan
                                    @if ($puedeEliminar)
                                        <flux:button size="sm" variant="ghost" icon="trash" title="Eliminar" wire:click="confirmarEliminar({{ $solicitud->id_solicitud }})" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $esPersonal ? 5 : 4 }}" class="px-5 py-12 text-center text-zinc-500">
                                @if ($hayFiltros)
                                    Ninguna solicitud coincide con los filtros.
                                    <button type="button" wire:click="limpiarFiltros" class="font-medium text-zinc-900 underline dark:text-white">Limpiar filtros</button>
                                @else
                                    {{ $esPersonal ? 'Todavía no hay solicitudes.' : 'Aún no has enviado solicitudes de adopción.' }}
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($solicitudes->hasPages())
            <div class="border-t border-zinc-100 px-5 py-3 dark:border-zinc-800">
                {{ $solicitudes->links() }}
            </div>
        @endif
    </section>

    <flux:modal name="confirmar-eliminar" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Eliminar solicitud</flux:heading>
                <flux:text class="mt-2">
                    ¿Seguro que quieres eliminar la solicitud <strong>{{ $etiquetaAEliminar }}</strong>? Esta acción no se puede deshacer.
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
