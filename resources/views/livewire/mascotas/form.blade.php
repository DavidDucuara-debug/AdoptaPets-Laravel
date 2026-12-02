<?php

use App\Models\Fundacion;
use App\Models\Mascota;
use App\Models\Publicacion;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public ?int $mascotaId = null;

    // Datos de la mascota
    public string $nombre = '';
    public string $especie = 'Perro';
    public string $raza = '';
    public string $sexo = 'Macho';
    public string $fecha_nacimiento = '';
    public string $edad = '';
    public string $tamano = 'Mediano';
    public string $color = '';
    public string $peso = '';
    public string $estado_salud = 'Bueno';
    public bool $esterilizado = false;
    public string $fecha_rescate = '';
    public string $estado = 'Disponible';

    // Origen
    public string $id_rescatista = '';
    public string $id_fundacion = '';

    // Publicación
    public string $titulo = '';
    public string $descripcion = '';
    public $foto = null;
    public ?string $fotoActualUrl = null;

    public function mount(?int $id = null): void
    {
        if ($id === null) {
            Gate::authorize('create', Mascota::class);

            return;
        }

        $mascota = Mascota::with('publicacion')->findOrFail($id);

        Gate::authorize('update', $mascota);

        $this->mascotaId = $mascota->id_mascota;
        $this->nombre = $mascota->nombre;
        $this->especie = (string) $mascota->especie;
        $this->raza = (string) $mascota->raza;
        $this->sexo = (string) $mascota->sexo;
        $this->fecha_nacimiento = $mascota->fecha_nacimiento?->format('Y-m-d') ?? '';
        $this->edad = $mascota->edad === null ? '' : (string) $mascota->edad;
        $this->tamano = (string) $mascota->tamano;
        $this->color = (string) $mascota->color;
        $this->peso = $mascota->peso === null ? '' : (string) $mascota->peso;
        $this->estado_salud = (string) $mascota->estado_salud;
        $this->esterilizado = (bool) $mascota->esterilizado;
        $this->fecha_rescate = $mascota->fecha_rescate?->format('Y-m-d') ?? '';
        $this->estado = (string) $mascota->estado;
        $this->id_rescatista = (string) $mascota->id_rescatista;
        $this->id_fundacion = (string) $mascota->id_fundacion;
        $this->titulo = (string) $mascota->publicacion?->titulo;
        $this->descripcion = (string) $mascota->publicacion?->descripcion;
        $this->fotoActualUrl = $mascota->foto_url;
    }

    protected function reglas(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'especie' => ['required', 'in:'.implode(',', Mascota::ESPECIES)],
            'raza' => ['nullable', 'string', 'max:100'],
            'sexo' => ['required', 'in:'.implode(',', Mascota::SEXOS)],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'edad' => ['nullable', 'integer', 'min:0', 'max:40'],
            'tamano' => ['required', 'in:'.implode(',', Mascota::TAMANOS)],
            'color' => ['nullable', 'string', 'max:50'],
            'peso' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'estado_salud' => ['required', 'in:'.implode(',', Mascota::ESTADOS_SALUD)],
            'esterilizado' => ['boolean'],
            'fecha_rescate' => ['nullable', 'date', 'before_or_equal:today'],
            'estado' => ['required', 'in:'.implode(',', Mascota::ESTADOS)],
            'id_rescatista' => ['nullable', 'exists:rescatista,id_persona'],
            'id_fundacion' => ['nullable', 'exists:fundacion,id_fundacion'],
            'titulo' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function guardar(): void
    {
        $datos = $this->validate($this->reglas());

        if ($this->mascotaId) {
            $mascota = Mascota::with('publicacion')->findOrFail($this->mascotaId);
            Gate::authorize('update', $mascota);
        } else {
            Gate::authorize('create', Mascota::class);
            $mascota = new Mascota;
        }

        $hayErrores = false;

        if ($datos['id_rescatista'] === '' && $datos['id_fundacion'] === '') {
            $this->addError('id_rescatista', 'Indica el rescatista o la fundación de origen.');
            $hayErrores = true;
        }

        if ($datos['fecha_nacimiento'] === '' && $datos['edad'] === '') {
            $this->addError('edad', 'Indica la edad o la fecha de nacimiento.');
            $hayErrores = true;
        }

        if ($hayErrores) {
            return;
        }

        // Si hay fecha de nacimiento, la edad se calcula sola.
        $edad = $datos['fecha_nacimiento'] !== ''
            ? Carbon::parse($datos['fecha_nacimiento'])->age
            : (int) $datos['edad'];

        $esNueva = ! $mascota->exists;

        DB::transaction(function () use ($mascota, $datos, $edad) {
            $mascota->fill([
                'nombre' => trim($datos['nombre']),
                'especie' => $datos['especie'],
                'raza' => $datos['raza'] !== '' ? $datos['raza'] : null,
                'edad' => $edad,
                'sexo' => $datos['sexo'],
                'fecha_nacimiento' => $datos['fecha_nacimiento'] !== '' ? $datos['fecha_nacimiento'] : null,
                'tamano' => $datos['tamano'],
                'color' => $datos['color'] !== '' ? $datos['color'] : null,
                'peso' => $datos['peso'] !== '' ? $datos['peso'] : null,
                'estado_salud' => $datos['estado_salud'],
                'esterilizado' => $datos['esterilizado'],
                'fecha_rescate' => $datos['fecha_rescate'] !== '' ? $datos['fecha_rescate'] : null,
                'estado' => $datos['estado'],
                'id_rescatista' => $datos['id_rescatista'] !== '' ? $datos['id_rescatista'] : null,
                'id_fundacion' => $datos['id_fundacion'] !== '' ? $datos['id_fundacion'] : null,
            ])->save();

            $publicacion = $mascota->publicacion ?? new Publicacion(['id_mascota' => $mascota->id_mascota]);

            $publicacion->fill([
                'titulo' => trim($datos['titulo']) !== '' ? trim($datos['titulo']) : $mascota->nombre.' busca hogar',
                'descripcion' => $datos['descripcion'] !== '' ? $datos['descripcion'] : null,
                'estado' => Mascota::ESTADO_PUBLICACION[$datos['estado']],
            ]);

            if ($this->foto) {
                $anterior = $publicacion->fotografia_principal;
                $publicacion->fotografia_principal = $this->foto->store('mascotas', 'public');

                if ($anterior && ! str_starts_with($anterior, 'http')) {
                    Storage::disk('public')->delete($anterior);
                }
            }

            $publicacion->save();
        });

        session()->flash('exito', $esNueva
            ? "{$mascota->nombre} fue registrada correctamente."
            : "Los datos de {$mascota->nombre} se actualizaron.");

        $this->redirectRoute('mascotas.index', navigate: true);
    }

    public function with(): array
    {
        return [
            'rescatistas' => DB::table('rescatista AS r')
                ->join('persona AS p', 'p.id_persona', '=', 'r.id_persona')
                ->select('p.id_persona', DB::raw("CONCAT(p.nombre, ' ', p.apellido) AS nombre"))
                ->orderBy('p.nombre')
                ->pluck('nombre', 'id_persona'),
            'fundaciones' => Fundacion::orderBy('nombre')->pluck('nombre', 'id_fundacion'),
            'esEdicion' => $this->mascotaId !== null,
        ];
    }
}; ?>

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <div>
        <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('mascotas.index')" wire:navigate>Volver al listado</flux:button>
        <flux:heading size="xl" level="1" class="mt-2">{{ $esEdicion ? 'Editar mascota' : 'Nueva mascota' }}</flux:heading>
        <flux:subheading size="lg">
            {{ $esEdicion ? 'Actualiza los datos de la mascota y de su publicación.' : 'Registra una mascota y crea su publicación para adopción.' }}
        </flux:subheading>
    </div>

    <form wire:submit="guardar" class="flex flex-col gap-6">
        <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-4 text-base font-semibold">Datos de la mascota</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="nombre" label="Nombre" required />

                <flux:select wire:model="especie" label="Especie">
                    @foreach (\App\Models\Mascota::ESPECIES as $opcion)
                        <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="raza" label="Raza" placeholder="Opcional" />

                <flux:select wire:model="sexo" label="Sexo">
                    @foreach (\App\Models\Mascota::SEXOS as $opcion)
                        <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="fecha_nacimiento" type="date" label="Fecha de nacimiento" />

                <div>
                    <flux:input wire:model="edad" type="number" min="0" max="40" label="Edad (años)" />
                    <p class="mt-1 text-xs text-zinc-500">Si indicas la fecha de nacimiento, la edad se calcula sola.</p>
                </div>

                <flux:select wire:model="tamano" label="Tamaño">
                    @foreach (\App\Models\Mascota::TAMANOS as $opcion)
                        <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="color" label="Color" placeholder="Opcional" />

                <flux:input wire:model="peso" type="number" step="0.01" min="0" label="Peso (kg)" placeholder="Opcional" />

                <flux:select wire:model="estado_salud" label="Estado de salud">
                    @foreach (\App\Models\Mascota::ESTADOS_SALUD as $opcion)
                        <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="fecha_rescate" type="date" label="Fecha de rescate" />

                <flux:select wire:model="estado" label="Estado en la plataforma">
                    @foreach (\App\Models\Mascota::ESTADOS as $opcion)
                        <flux:select.option value="{{ $opcion }}">{{ $opcion }}</flux:select.option>
                    @endforeach
                </flux:select>

                <div class="sm:col-span-2">
                    <flux:checkbox wire:model="esterilizado" label="Esterilizado" />
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-1 text-base font-semibold">Origen</h2>
            <p class="mb-4 text-sm text-zinc-500">Quién rescató o entrega a la mascota. Indica al menos uno.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="id_rescatista" label="Rescatista">
                    <flux:select.option value="">Ninguno</flux:select.option>
                    @foreach ($rescatistas as $id => $nombreRescatista)
                        <flux:select.option value="{{ $id }}">{{ $nombreRescatista }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="id_fundacion" label="Fundación">
                    <flux:select.option value="">Ninguna</flux:select.option>
                    @foreach ($fundaciones as $id => $nombreFundacion)
                        <flux:select.option value="{{ $id }}">{{ $nombreFundacion }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </section>

        <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-1 text-base font-semibold">Publicación</h2>
            <p class="mb-4 text-sm text-zinc-500">Lo que verán las personas interesadas en adoptar.</p>

            <div class="grid gap-4">
                <flux:input wire:model="titulo" label="Título" placeholder="Si lo dejas vacío se genera a partir del nombre" />

                <flux:textarea wire:model="descripcion" label="Descripción" rows="4" placeholder="Carácter, cuidados y rutina de la mascota" />

                <div class="flex items-start gap-4">
                    @if ($foto && $foto->isPreviewable())
                        <img src="{{ $foto->temporaryUrl() }}" alt="Vista previa" class="size-24 rounded-xl object-cover">
                    @else
                        <x-mascota-foto :url="$fotoActualUrl" alt="Foto actual" class="size-24 rounded-xl" />
                    @endif

                    <div class="flex-1">
                        <flux:input wire:model="foto" type="file" accept="image/*" label="Foto principal" />
                        <p class="mt-1 text-xs text-zinc-500">JPG, PNG o WebP, hasta 2 MB.</p>
                        <div wire:loading wire:target="foto" class="mt-1 text-xs text-zinc-500">Subiendo imagen…</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-2">
            <flux:button variant="ghost" :href="route('mascotas.index')" wire:navigate>Cancelar</flux:button>
            <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="guardar,foto">
                {{ $esEdicion ? 'Guardar cambios' : 'Registrar mascota' }}
            </flux:button>
        </div>
    </form>
</div>
