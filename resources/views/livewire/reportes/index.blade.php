<?php

use App\Models\Solicitud;
use App\Services\ReporteService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new class extends Component {
    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    #[Url]
    public string $estado = '';

    public function limpiar(): void
    {
        $this->reset('desde', 'hasta', 'estado');
    }

    public function with(): array
    {
        Gate::authorize('ver-reportes');

        $servicio = app(ReporteService::class);

        $filtros = array_filter([
            'desde' => $this->desde,
            'hasta' => $this->hasta,
            'estado' => $this->estado,
        ], fn ($valor) => $valor !== '');

        $rangoInvalido = $this->desde !== '' && $this->hasta !== '' && $this->desde > $this->hasta;

        $adopciones = $servicio->generar('adopciones', $filtros);
        $solicitudes = $servicio->generar('solicitudes', $filtros);

        return [
            'filtros' => $filtros,
            'rangoInvalido' => $rangoInvalido,
            'hayFiltros' => $filtros !== [],
            'adopciones' => $adopciones,
            'mascotas' => $servicio->generar('mascotas'),
            'solicitudes' => $solicitudes,
            'totalAdopciones' => $adopciones['pie'][1] ?? 0,
            'totalSolicitudes' => count($solicitudes['filas']),
            'totalMascotas' => DB::table('mascota')->count(),
            'maximoMes' => max(1, ...(array_column($adopciones['filas'], 1) ?: [1])),
        ];
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Reportes</flux:heading>
        <flux:subheading size="lg">Consulta las cifras de la plataforma y descárgalas en PDF o Excel.</flux:subheading>
    </div>

    {{-- Filtros --}}
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <flux:input wire:model.live="desde" type="date" label="Desde" />
            <flux:input wire:model.live="hasta" type="date" label="Hasta" />

            <flux:select wire:model.live="estado" label="Estado de la solicitud">
                <flux:select.option value="">Todos</flux:select.option>
                @foreach (\App\Models\Solicitud::ESTADOS as $opcion)
                    <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
                @endforeach
            </flux:select>

            <div>
                <flux:button wire:click="limpiar" :disabled="! $hayFiltros">Limpiar filtros</flux:button>
            </div>
        </div>

        <p class="mt-3 text-xs text-zinc-500">
            Las fechas filtran las adopciones (por fecha de adopción) y las solicitudes (por fecha de solicitud). El reporte de mascotas muestra siempre el estado actual.
        </p>

        @if ($rangoInvalido)
            <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                La fecha "Desde" es posterior a "Hasta": no habrá resultados hasta que la corrijas.
            </p>
        @endif
    </section>

    {{-- Resumen --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Adopciones finalizadas" :value="$totalAdopciones" hint="En el período seleccionado" />
        <x-stat-card label="Solicitudes" :value="$totalSolicitudes" hint="En el período y estado seleccionados" />
        <x-stat-card label="Mascotas registradas" :value="$totalMascotas" hint="Total en la plataforma" />
    </div>

    {{-- Adopciones por mes --}}
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold">{{ $adopciones['titulo'] }}</h2>
                <p class="text-sm text-zinc-500">{{ $adopciones['descripcion'] }}</p>
            </div>
            <x-reporte-exportar tipo="adopciones" :filtros="collect($filtros)->only(['desde', 'hasta'])->all()" />
        </div>

        @if ($adopciones['filas'])
            <div class="mb-5 flex flex-col gap-2">
                @foreach ($adopciones['filas'] as $fila)
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-36 shrink-0 text-zinc-600 dark:text-zinc-400">{{ $fila[0] }}</span>
                        <div class="h-3 flex-1 rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-3 rounded-full bg-zinc-900 dark:bg-white" style="width: {{ round($fila[1] / $maximoMes * 100) }}%"></div>
                        </div>
                        <span class="w-6 text-right font-medium tabular-nums">{{ $fila[1] }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <x-reporte-tabla :reporte="$adopciones" />
    </section>

    {{-- Mascotas por estado y especie --}}
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold">{{ $mascotas['titulo'] }}</h2>
                <p class="text-sm text-zinc-500">{{ $mascotas['descripcion'] }}</p>
            </div>
            <x-reporte-exportar tipo="mascotas" />
        </div>

        <x-reporte-tabla :reporte="$mascotas" />
    </section>

    {{-- Solicitudes --}}
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold">{{ $solicitudes['titulo'] }}</h2>
                <p class="text-sm text-zinc-500">{{ $solicitudes['descripcion'] }}</p>
            </div>
            <x-reporte-exportar tipo="solicitudes" :filtros="$filtros" />
        </div>

        <x-reporte-tabla :reporte="$solicitudes" :limite="10" />
    </section>
</div>
