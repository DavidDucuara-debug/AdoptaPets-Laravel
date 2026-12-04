<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    /**
     * Quien solo es adoptante ve su propio resumen; el resto del personal ve el panel de gestión.
     */
    protected function esSoloAdoptante(): bool
    {
        $usuario = Auth::user();

        return $usuario->tieneRol('Adoptante')
            && ! $usuario->tieneRol('Administrador', 'Fundación', 'Rescatista', 'Veterinario');
    }

    public function with(): array
    {
        $usuario = Auth::user();

        if ($this->esSoloAdoptante()) {
            return [
                'adoptante' => true,
                'misSolicitudes' => $this->consultaSolicitudes()
                    ->where('s.id_adoptante', $usuario->id_persona)
                    ->limit(10)
                    ->get(),
            ];
        }

        $mascotasPorEstado = DB::table('mascota')
            ->select('estado', DB::raw('COUNT(*) AS total'))
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return [
            'adoptante' => false,
            'mascotasPorEstado' => $mascotasPorEstado,
            'totalMascotas' => $mascotasPorEstado->sum(),
            'solicitudesEnRevision' => DB::table('solicitud_adopcion')->where('estado', 'En revisión')->count(),
            'porEspecie' => DB::table('mascota')
                ->select(DB::raw("COALESCE(especie, 'Sin especie') AS especie"), DB::raw('COUNT(*) AS total'))
                ->groupBy('especie')
                ->orderByDesc('total')
                ->pluck('total', 'especie'),
            'solicitudesPorEstado' => DB::table('solicitud_adopcion')
                ->select(DB::raw("COALESCE(estado, 'Sin estado') AS estado"), DB::raw('COUNT(*) AS total'))
                ->groupBy('estado')
                ->orderByDesc('total')
                ->pluck('total', 'estado'),
            'solicitudesRecientes' => $this->consultaSolicitudes()->limit(6)->get(),
        ];
    }

    /**
     * Solicitudes con su mascota y su adoptante, de la más reciente a la más antigua.
     */
    protected function consultaSolicitudes()
    {
        return DB::table('solicitud_adopcion AS s')
            ->join('publicacion AS p', 'p.id_publicacion', '=', 's.id_publicacion')
            ->join('mascota AS m', 'm.id_mascota', '=', 'p.id_mascota')
            ->join('persona AS per', 'per.id_persona', '=', 's.id_adoptante')
            ->select(
                's.id_solicitud',
                's.fecha_solicitud',
                's.estado',
                'm.nombre AS mascota',
                'm.especie',
                DB::raw("CONCAT(per.nombre, ' ', per.apellido) AS adoptante")
            )
            ->orderByDesc('s.fecha_solicitud');
    }

    public function fecha(?string $valor): string
    {
        return $valor ? Carbon::parse($valor)->translatedFormat('d M Y') : '—';
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-8">
    <div>
        <flux:heading size="xl" level="1">Hola, {{ auth()->user()->persona->nombre }}</flux:heading>
        <flux:subheading size="lg">
            {{ $adoptante ? 'Aquí puedes seguir el estado de tus solicitudes de adopción.' : 'Este es el resumen de la plataforma de adopción.' }}
        </flux:subheading>
    </div>

    @if ($adoptante)
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-4 flex items-center justify-between gap-4">
                <h2 class="text-base font-semibold">Mis solicitudes</h2>
                <div class="flex gap-2">
                    <flux:button size="sm" :href="route('catalogo')" wire:navigate>Ver mascotas</flux:button>
                    <flux:button size="sm" variant="primary" icon="plus" :href="route('solicitudes.create')" wire:navigate>Nueva solicitud</flux:button>
                </div>
            </div>

            @forelse ($misSolicitudes as $solicitud)
                <a href="{{ route('solicitudes.show', $solicitud->id_solicitud) }}" wire:navigate class="flex items-center justify-between gap-4 border-t border-zinc-100 py-3 first:border-t-0 dark:border-zinc-800">
                    <div>
                        <p class="font-medium">{{ $solicitud->mascota }}</p>
                        <p class="text-xs text-zinc-500">{{ $solicitud->especie }} · {{ $this->fecha($solicitud->fecha_solicitud) }}</p>
                    </div>
                    <x-estado-badge :estado="$solicitud->estado" />
                </a>
            @empty
                <p class="py-6 text-center text-sm text-zinc-500">Aún no has enviado solicitudes de adopción.</p>
            @endforelse
        </section>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Mascotas disponibles" :value="$mascotasPorEstado['Disponible'] ?? 0" hint="Listas para adoptar" />
            <x-stat-card label="En proceso" :value="$mascotasPorEstado['En proceso'] ?? 0" hint="Con adopción en curso" />
            <x-stat-card label="Adoptadas" :value="$mascotasPorEstado['Adoptado'] ?? 0" :hint="'De '.$totalMascotas.' mascotas registradas'" />
            <x-stat-card label="Solicitudes en revisión" :value="$solicitudesEnRevision" hint="Esperan una decisión" />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="mb-4 text-base font-semibold">Solicitudes recientes</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs text-zinc-500">
                            <tr>
                                <th class="pb-2 font-medium">Mascota</th>
                                <th class="pb-2 font-medium">Adoptante</th>
                                <th class="pb-2 font-medium">Fecha</th>
                                <th class="pb-2 font-medium">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($solicitudesRecientes as $solicitud)
                                <tr class="border-t border-zinc-100 dark:border-zinc-800">
                                    <td class="py-3 font-medium">{{ $solicitud->mascota }}</td>
                                    <td class="py-3">{{ $solicitud->adoptante }}</td>
                                    <td class="py-3 text-zinc-500">{{ $this->fecha($solicitud->fecha_solicitud) }}</td>
                                    <td class="py-3"><x-estado-badge :estado="$solicitud->estado" /></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-zinc-500">Todavía no hay solicitudes.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="flex flex-col gap-4">
                <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="mb-4 text-base font-semibold">Mascotas por especie</h2>
                    @php($maxEspecie = max(1, (int) $porEspecie->max()))
                    <div class="flex flex-col gap-3">
                        @foreach ($porEspecie as $especie => $total)
                            <div>
                                <div class="mb-1 flex justify-between text-sm">
                                    <span>{{ $especie }}</span>
                                    <span class="text-zinc-500">{{ $total }}</span>
                                </div>
                                <div class="h-2 rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <div class="h-2 rounded-full bg-zinc-900 dark:bg-white" style="width: {{ round($total / $maxEspecie * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="mb-4 text-base font-semibold">Solicitudes por estado</h2>
                    <div class="flex flex-col gap-3">
                        @foreach ($solicitudesPorEstado as $estado => $total)
                            <div class="flex items-center justify-between">
                                <x-estado-badge :estado="$estado" />
                                <span class="text-sm font-medium">{{ $total }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>
    @endif
</div>
