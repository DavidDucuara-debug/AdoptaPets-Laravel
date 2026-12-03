<?php

use App\Exceptions\ReglaDeNegocioException;
use App\Models\Mascota;
use App\Models\ProcesoAdopcion;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Volt\Component;

new class extends Component {
    public int $solicitudId;

    // Seguimiento del proceso (solo personal)
    public bool $visita = false;
    public string $id_resultado = '';
    public string $obsProceso = '';

    // Rechazo
    public string $motivoRechazo = '';

    public function mount(int $id): void
    {
        $solicitud = Solicitud::with('proceso')->findOrFail($id);

        Gate::authorize('view', $solicitud);

        $this->solicitudId = $solicitud->id_solicitud;

        if ($solicitud->proceso) {
            $this->visita = (bool) $solicitud->proceso->visita_domiciliaria;
            $this->id_resultado = (string) $solicitud->proceso->id_resultado_entrevista;
            $this->obsProceso = (string) $solicitud->proceso->observaciones;
        }
    }

    /* ---------------- Acciones del adoptante ---------------- */

    public function cancelarSolicitud(SolicitudService $servicio): void
    {
        $solicitud = Solicitud::findOrFail($this->solicitudId);

        Gate::authorize('cancelar', $solicitud);

        Flux::modal('cancelar-solicitud')->close();

        try {
            $servicio->cancelar($solicitud);
            session()->flash('exito', 'Tu solicitud fue cancelada.');
        } catch (ReglaDeNegocioException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    /* ---------------- Acciones del personal ---------------- */

    /** Aprueba la solicitud, abre el proceso y reserva la mascota. */
    public function aprobar(): void
    {
        $this->autorizarGestion();
        Flux::modal('aprobar')->close();

        $resultado = DB::transaction(function () {
            $solicitud = Solicitud::whereKey($this->solicitudId)->lockForUpdate()->firstOrFail();

            if (! $solicitud->estaEnRevision()) {
                return 'La solicitud ya no está en revisión.';
            }

            $publicacion = $solicitud->publicacion()->first();
            $mascota = $publicacion ? Mascota::whereKey($publicacion->id_mascota)->lockForUpdate()->first() : null;

            if (! $mascota || $mascota->estado !== 'Disponible') {
                return 'La mascota ya no está disponible, no se puede aprobar la solicitud.';
            }

            $solicitud->update(['estado' => Solicitud::APROBADA]);

            // Si la solicitud ya traía un proceso (datos de ejemplo), se reutiliza en vez de duplicarlo.
            ProcesoAdopcion::firstOrCreate(
                ['id_solicitud' => $solicitud->id_solicitud],
                [
                    'fecha_inicio' => now()->toDateString(),
                    'estado' => ProcesoAdopcion::EN_CURSO,
                    'visita_domiciliaria' => false,
                ]
            );

            $mascota->update(['estado' => 'En proceso']);
            $publicacion->update(['estado' => 'En proceso']);

            // Las demás solicitudes en revisión para la misma mascota quedan rechazadas.
            Solicitud::where('id_publicacion', $publicacion->id_publicacion)
                ->where('estado', Solicitud::EN_REVISION)
                ->where('id_solicitud', '!=', $solicitud->id_solicitud)
                ->get()
                ->each(fn (Solicitud $otra) => $otra->update([
                    'estado' => Solicitud::RECHAZADA,
                    'observaciones' => trim(($otra->observaciones ? $otra->observaciones."\n" : '').'Rechazada automáticamente: se aprobó otra solicitud para esta mascota.'),
                ]));

            return null;
        });

        $resultado
            ? session()->flash('error', $resultado)
            : session()->flash('exito', 'Solicitud aprobada. Se abrió el proceso de adopción.');
    }

    public function rechazar(): void
    {
        $this->autorizarGestion();

        $this->validateOnly('motivoRechazo', ['motivoRechazo' => ['required', 'string', 'max:500']]);

        $solicitud = Solicitud::findOrFail($this->solicitudId);

        if (! $solicitud->estaEnRevision()) {
            Flux::modal('rechazar')->close();
            session()->flash('error', 'La solicitud ya no está en revisión.');

            return;
        }

        $solicitud->update([
            'estado' => Solicitud::RECHAZADA,
            'observaciones' => trim(($solicitud->observaciones ? $solicitud->observaciones."\n" : '').'Motivo del rechazo: '.trim($this->motivoRechazo)),
        ]);

        $this->reset('motivoRechazo');
        Flux::modal('rechazar')->close();
        session()->flash('exito', 'La solicitud fue rechazada.');
    }

    /** Guarda la visita, el resultado de la entrevista y las notas del proceso. */
    public function guardarSeguimiento(): void
    {
        $this->autorizarGestion();

        $proceso = $this->procesoEnCurso();

        if (! $proceso) {
            return;
        }

        $this->validate($this->reglasSeguimiento());

        $proceso->update($this->datosSeguimiento());

        session()->flash('exito', 'El seguimiento se guardó.');
    }

    /** Cierra la adopción. El trigger de la base marca la mascota como "Adoptado". */
    public function finalizarAdopcion(): void
    {
        $this->autorizarGestion();
        Flux::modal('finalizar')->close();

        $proceso = $this->procesoEnCurso();

        if (! $proceso) {
            return;
        }

        $this->validate($this->reglasSeguimiento());

        $aprobada = DB::table('resultado_entrevista')
            ->where('id_resultado_entrevista', $this->id_resultado ?: 0)
            ->value('nombre') === 'APROBADO';

        if (! $this->visita || ! $aprobada) {
            session()->flash('error', 'Para finalizar la adopción debe estar registrada la visita domiciliaria y la entrevista debe estar aprobada.');

            return;
        }

        DB::transaction(function () use ($proceso) {
            $proceso->update($this->datosSeguimiento() + [
                'estado' => ProcesoAdopcion::FINALIZADO,
                'fecha_finalizacion' => now()->toDateString(),
            ]);

            $solicitud = Solicitud::with('publicacion.mascota', 'adoptante')->findOrFail($this->solicitudId);

            // Este insert dispara trg_finalizar_adopcion (mascota "Adoptado", publicación "Cerrada").
            DB::table('historial_adopcion')->insert([
                'fecha_adopcion' => now()->toDateString(),
                'estado_final' => 'Adoptado',
                'observaciones' => trim($this->obsProceso) !== ''
                    ? trim($this->obsProceso)
                    : ($solicitud->publicacion?->mascota?->nombre.' entregada a '.$solicitud->adoptante?->nombre_completo.'.'),
                'id_proceso' => $proceso->id_proceso,
            ]);
        });

        session()->flash('exito', '¡Adopción finalizada! La mascota quedó registrada como adoptada.');
    }

    /** Cancela el proceso y deja la mascota disponible otra vez. */
    public function cancelarProceso(): void
    {
        $this->autorizarGestion();
        Flux::modal('cancelar-proceso')->close();

        $proceso = $this->procesoEnCurso();

        if (! $proceso) {
            return;
        }

        DB::transaction(function () use ($proceso) {
            $proceso->update([
                'estado' => ProcesoAdopcion::CANCELADO,
                'fecha_finalizacion' => now()->toDateString(),
            ]);

            $solicitud = Solicitud::with('publicacion')->findOrFail($this->solicitudId);
            $solicitud->update(['estado' => Solicitud::CANCELADA]);

            Mascota::whereKey($solicitud->publicacion->id_mascota)->update(['estado' => 'Disponible']);
            $solicitud->publicacion->update(['estado' => 'Activa']);
        });

        session()->flash('exito', 'El proceso fue cancelado y la mascota volvió a estar disponible.');
    }

    /* ---------------- Apoyo ---------------- */

    protected function autorizarGestion(): void
    {
        Gate::authorize('gestionar', Solicitud::findOrFail($this->solicitudId));
    }

    protected function procesoEnCurso(): ?ProcesoAdopcion
    {
        $proceso = ProcesoAdopcion::where('id_solicitud', $this->solicitudId)->first();

        if (! $proceso || ! $proceso->estaEnCurso()) {
            session()->flash('error', 'El proceso ya no está en curso.');

            return null;
        }

        return $proceso;
    }

    protected function reglasSeguimiento(): array
    {
        return [
            'visita' => ['boolean'],
            'id_resultado' => ['nullable', 'exists:resultado_entrevista,id_resultado_entrevista'],
            'obsProceso' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function datosSeguimiento(): array
    {
        return [
            'visita_domiciliaria' => $this->visita,
            'id_resultado_entrevista' => $this->id_resultado !== '' ? (int) $this->id_resultado : null,
            'observaciones' => trim($this->obsProceso) !== '' ? trim($this->obsProceso) : null,
        ];
    }

    public function with(): array
    {
        $solicitud = Solicitud::with(['publicacion.mascota', 'adoptante', 'proceso'])->findOrFail($this->solicitudId);

        $proceso = $solicitud->proceso;

        return [
            'solicitud' => $solicitud,
            'mascota' => $solicitud->publicacion?->mascota,
            'proceso' => $proceso,
            'resultados' => DB::table('resultado_entrevista')->pluck('nombre', 'id_resultado_entrevista'),
            'historial' => $proceso
                ? DB::table('historial_adopcion')->where('id_proceso', $proceso->id_proceso)->first()
                : null,
            'puedeVerMascota' => Auth::user()->can('viewAny', Mascota::class),
        ];
    }
}; ?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('solicitudes.index')" wire:navigate>Volver a solicitudes</flux:button>

        <div class="flex flex-wrap gap-2">
            @can('update', $solicitud)
                <flux:button size="sm" icon="pencil-square" :href="route('solicitudes.edit', $solicitud->id_solicitud)" wire:navigate>Editar</flux:button>
            @endcan
            @can('cancelar', $solicitud)
                <flux:button size="sm" variant="danger" x-on:click="$flux.modal('cancelar-solicitud').show()">Cancelar solicitud</flux:button>
            @endcan
        </div>
    </div>

    <x-flash />

    <div class="flex flex-wrap items-center gap-3">
        <flux:heading size="xl" level="1">Solicitud #{{ $solicitud->id_solicitud }}</flux:heading>
        <x-estado-badge :estado="$solicitud->estado" />
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Mascota --}}
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-3 text-sm font-semibold text-zinc-500">Mascota</h2>
            <x-mascota-foto :url="$solicitud->publicacion?->foto_url" :alt="$mascota?->nombre ?? ''" class="aspect-[4/3] w-full rounded-xl" />
            <p class="mt-3 font-semibold">{{ $mascota?->nombre ?? 'Mascota eliminada' }}</p>
            <p class="text-sm text-zinc-500">{{ $mascota?->especie }}@if ($mascota?->raza) · {{ $mascota->raza }}@endif</p>
            @if ($mascota)
                <div class="mt-2"><x-estado-badge :estado="$mascota->estado" /></div>
                @if ($puedeVerMascota)
                    <a href="{{ route('mascotas.show', $mascota->id_mascota) }}" wire:navigate class="mt-3 inline-block text-sm font-medium underline">Ver ficha</a>
                @endif
            @endif
        </section>

        {{-- Solicitud y adoptante --}}
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-3 text-sm font-semibold text-zinc-500">Detalle de la solicitud</h2>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-zinc-500">Fecha</dt>
                    <dd class="text-sm font-medium">{{ $solicitud->fecha_solicitud?->translatedFormat('d M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-zinc-500">Motivo</dt>
                    <dd class="text-sm font-medium">{{ $solicitud->motivo ?: '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-zinc-500">Observaciones</dt>
                    <dd class="whitespace-pre-line text-sm">{{ $solicitud->observaciones ?: 'Sin observaciones.' }}</dd>
                </div>
            </dl>

            @can('gestionar', $solicitud)
                <flux:separator class="my-4" />
                <h2 class="mb-3 text-sm font-semibold text-zinc-500">Adoptante</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-zinc-500">Nombre</dt>
                        <dd class="text-sm font-medium">{{ $solicitud->adoptante?->nombre_completo }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500">Correo</dt>
                        <dd class="text-sm font-medium">{{ $solicitud->adoptante?->correo_electronico }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500">Celular</dt>
                        <dd class="text-sm font-medium">{{ $solicitud->adoptante?->telefono ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500">Ciudad</dt>
                        <dd class="text-sm font-medium">{{ $solicitud->adoptante?->ciudad ?: '—' }}</dd>
                    </div>
                </dl>
            @endcan

            @can('gestionar', $solicitud)
                @if ($solicitud->estaEnRevision())
                    <flux:separator class="my-4" />
                    <div class="flex flex-wrap gap-2">
                        <flux:button variant="primary" icon="check" x-on:click="$flux.modal('aprobar').show()">Aprobar e iniciar proceso</flux:button>
                        <flux:button icon="x-mark" x-on:click="$flux.modal('rechazar').show()">Rechazar</flux:button>
                    </div>
                @endif
            @endcan
        </section>
    </div>

    {{-- Proceso de adopción --}}
    @if ($proceso)
        <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold">Proceso de adopción</h2>
                <x-estado-badge :estado="$proceso->estado" />
            </div>

            <dl class="mb-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-zinc-500">Inicio</dt>
                    <dd class="text-sm font-medium">{{ $proceso->fecha_inicio?->translatedFormat('d M Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-zinc-500">Finalización</dt>
                    <dd class="text-sm font-medium">{{ $proceso->fecha_finalizacion?->translatedFormat('d M Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-zinc-500">Entrevista</dt>
                    <dd class="text-sm font-medium">{{ isset($resultados[$proceso->id_resultado_entrevista]) ? ucfirst(mb_strtolower($resultados[$proceso->id_resultado_entrevista])) : 'Sin resultado' }}</dd>
                </div>
            </dl>

            @if ($proceso->estaEnCurso() && auth()->user()->can('gestionar', $solicitud))
                <form wire:submit="guardarSeguimiento" class="grid gap-4 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                    <flux:checkbox wire:model="visita" label="Visita domiciliaria realizada" />

                    <flux:select wire:model="id_resultado" label="Resultado de la entrevista">
                        <flux:select.option value="">Sin resultado todavía</flux:select.option>
                        @foreach ($resultados as $idResultado => $nombreResultado)
                            <flux:select.option value="{{ $idResultado }}">{{ ucfirst(mb_strtolower($nombreResultado)) }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:textarea wire:model="obsProceso" label="Observaciones del seguimiento" rows="3" />

                    <div class="flex flex-wrap justify-between gap-2">
                        <flux:button variant="danger" type="button" x-on:click="$flux.modal('cancelar-proceso').show()">Cancelar proceso</flux:button>

                        <div class="flex gap-2">
                            <flux:button type="submit">Guardar seguimiento</flux:button>
                            <flux:button variant="primary" type="button" icon="check-circle" x-on:click="$flux.modal('finalizar').show()">Finalizar adopción</flux:button>
                        </div>
                    </div>
                </form>
            @else
                <p class="whitespace-pre-line text-sm text-zinc-600 dark:text-zinc-400">
                    {{ $proceso->observaciones ?: 'Sin observaciones del proceso.' }}
                </p>
            @endif

            @if ($historial)
                <div class="mt-4 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900 dark:border-green-900 dark:bg-green-950 dark:text-green-100">
                    <p class="font-medium">Adopción registrada el {{ \Carbon\Carbon::parse($historial->fecha_adopcion)->translatedFormat('d M Y') }}</p>
                    <p class="mt-1">{{ $historial->observaciones }}</p>
                </div>
            @endif
        </section>
    @endif

    {{-- Modales de confirmación --}}
    <flux:modal name="aprobar" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Aprobar solicitud</flux:heading>
                <flux:text class="mt-2">
                    Se abrirá el proceso de adopción y {{ $mascota?->nombre }} pasará a "En proceso". Las demás solicitudes en revisión para esta mascota quedarán rechazadas.
                </flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Volver</flux:button></flux:modal.close>
                <flux:button variant="primary" wire:click="aprobar">Aprobar</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="rechazar" class="min-w-[22rem] md:w-[28rem]">
        <form wire:submit="rechazar" class="space-y-6">
            <div>
                <flux:heading size="lg">Rechazar solicitud</flux:heading>
                <flux:text class="mt-2">Explica brevemente el motivo; quedará en las observaciones de la solicitud.</flux:text>
            </div>
            <flux:textarea wire:model="motivoRechazo" label="Motivo del rechazo" rows="3" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost" type="button">Volver</flux:button></flux:modal.close>
                <flux:button variant="danger" type="submit">Rechazar</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="finalizar" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Finalizar adopción</flux:heading>
                <flux:text class="mt-2">
                    {{ $mascota?->nombre }} quedará registrada como adoptada y su publicación se cerrará. Requiere visita domiciliaria y entrevista aprobada.
                </flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Volver</flux:button></flux:modal.close>
                <flux:button variant="primary" wire:click="finalizarAdopcion">Finalizar</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="cancelar-proceso" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Cancelar proceso</flux:heading>
                <flux:text class="mt-2">
                    El proceso se cancelará y {{ $mascota?->nombre }} volverá a estar disponible para adopción.
                </flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Volver</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="cancelarProceso">Cancelar proceso</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="cancelar-solicitud" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Cancelar solicitud</flux:heading>
                <flux:text class="mt-2">Dejarás de participar en la adopción de {{ $mascota?->nombre }}. ¿Quieres continuar?</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Volver</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="cancelarSolicitud">Sí, cancelar</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
