<?php

use App\Exceptions\ReglaDeNegocioException;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Volt\Component;

new class extends Component {
    public ?int $solicitudId = null;

    public string $id_publicacion = '';
    public string $id_adoptante = '';
    public string $motivo = '';
    public string $observaciones = '';

    public string $mascotaFija = '';

    public function mount(?int $id = null): void
    {
        if ($id === null) {
            Gate::authorize('create', Solicitud::class);

            // Permite llegar con la mascota ya elegida: /solicitudes/crear?publicacion=4
            $preseleccion = request()->integer('publicacion');
            $this->id_publicacion = $preseleccion > 0 ? (string) $preseleccion : '';

            return;
        }

        $solicitud = Solicitud::with('publicacion.mascota')->findOrFail($id);

        Gate::authorize('update', $solicitud);

        $this->solicitudId = $solicitud->id_solicitud;
        $this->id_publicacion = (string) $solicitud->id_publicacion;
        $this->id_adoptante = (string) $solicitud->id_adoptante;
        $this->motivo = (string) $solicitud->motivo;
        $this->observaciones = (string) $solicitud->observaciones;
        $this->mascotaFija = (string) $solicitud->publicacion?->mascota?->nombre;
    }

    protected function esPersonal(): bool
    {
        return Auth::user()->tieneRol('Administrador', 'Fundación');
    }

    public function guardar(SolicitudService $servicio): void
    {
        $reglas = [
            'motivo' => ['required', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];

        if (! $this->solicitudId) {
            $reglas['id_publicacion'] = ['required', 'exists:publicacion,id_publicacion'];

            if ($this->esPersonal()) {
                $reglas['id_adoptante'] = ['required', 'exists:adoptante,id_persona'];
            }
        }

        $datos = $this->validate($reglas);
        $observaciones = $datos['observaciones'] !== '' ? $datos['observaciones'] : null;

        try {
            if ($this->solicitudId) {
                $solicitud = Solicitud::findOrFail($this->solicitudId);

                Gate::authorize('update', $solicitud);

                $servicio->actualizar($solicitud, $datos['motivo'], $observaciones);

                session()->flash('exito', 'La solicitud se actualizó.');
                $this->redirectRoute('solicitudes.show', $solicitud->id_solicitud, navigate: true);

                return;
            }

            Gate::authorize('create', Solicitud::class);

            $idAdoptante = $this->esPersonal() ? (int) $datos['id_adoptante'] : (int) Auth::user()->id_persona;

            $creada = $servicio->crear($idAdoptante, (int) $datos['id_publicacion'], $datos['motivo'], $observaciones);
        } catch (ReglaDeNegocioException $e) {
            $this->addError($this->solicitudId ? 'motivo' : 'id_publicacion', $e->getMessage());

            return;
        }

        session()->flash('exito', 'Tu solicitud fue registrada y quedó en revisión.');
        $this->redirectRoute('solicitudes.show', $creada->id_solicitud, navigate: true);
    }

    public function with(): array
    {
        $esPersonal = $this->esPersonal();

        return [
            'esEdicion' => $this->solicitudId !== null,
            'esPersonal' => $esPersonal,
            'mascotas' => $this->solicitudId ? collect() : DB::table('publicacion AS p')
                ->join('mascota AS m', 'm.id_mascota', '=', 'p.id_mascota')
                ->where('p.estado', 'Activa')
                ->where('m.estado', 'Disponible')
                ->orderBy('m.nombre')
                ->select('p.id_publicacion', DB::raw("CONCAT(m.nombre, ' (', COALESCE(m.especie, 'Mascota'), ')') AS etiqueta"))
                ->pluck('etiqueta', 'id_publicacion'),
            'adoptantes' => ($esPersonal && ! $this->solicitudId) ? DB::table('adoptante AS a')
                ->join('persona AS p', 'p.id_persona', '=', 'a.id_persona')
                ->orderBy('p.nombre')
                ->select('p.id_persona', DB::raw("CONCAT(p.nombre, ' ', p.apellido) AS nombre"))
                ->pluck('nombre', 'id_persona') : collect(),
        ];
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <div>
        <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('solicitudes.index')" wire:navigate>Volver a solicitudes</flux:button>
        <flux:heading size="xl" level="1" class="mt-2">{{ $esEdicion ? 'Editar solicitud' : 'Nueva solicitud de adopción' }}</flux:heading>
        <flux:subheading size="lg">
            {{ $esEdicion ? 'Solo puedes cambiar el motivo y las observaciones mientras la solicitud siga en revisión.' : 'Cuéntanos por qué quieres adoptar y qué mascota te interesa.' }}
        </flux:subheading>
    </div>

    <x-flash />

    <form wire:submit="guardar" class="flex flex-col gap-6">
        <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="grid gap-4">
                @if ($esEdicion)
                    <div>
                        <p class="text-sm font-medium">Mascota</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $mascotaFija }}</p>
                    </div>
                @else
                    <flux:select wire:model="id_publicacion" label="Mascota">
                        <flux:select.option value="">Selecciona una mascota disponible</flux:select.option>
                        @foreach ($mascotas as $idPublicacion => $etiqueta)
                            <flux:select.option value="{{ $idPublicacion }}">{{ $etiqueta }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    @if ($esPersonal)
                        <flux:select wire:model="id_adoptante" label="Adoptante">
                            <flux:select.option value="">Selecciona al adoptante</flux:select.option>
                            @foreach ($adoptantes as $idPersona => $nombreAdoptante)
                                <flux:select.option value="{{ $idPersona }}">{{ $nombreAdoptante }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endif
                @endif

                <flux:input wire:model="motivo" label="Motivo de la adopción" placeholder="Ej.: Compañía familiar" required />

                <flux:textarea wire:model="observaciones" label="Observaciones" rows="4" placeholder="Cuéntanos sobre tu hogar: espacio, otras mascotas, personas que viven contigo…" />
            </div>
        </section>

        <div class="flex justify-end gap-2">
            <flux:button variant="ghost" :href="route('solicitudes.index')" wire:navigate>Cancelar</flux:button>
            <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="guardar">
                {{ $esEdicion ? 'Guardar cambios' : 'Enviar solicitud' }}
            </flux:button>
        </div>
    </form>
</div>
