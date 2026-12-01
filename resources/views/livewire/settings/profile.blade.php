<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component {
    public string $nombre = '';
    public string $apellido = '';
    public string $email = '';
    public string $telefono = '';
    public string $direccion = '';
    public string $ciudad = '';

    public function mount(): void
    {
        $persona = Auth::user()->persona;

        $this->nombre = $persona->nombre;
        $this->apellido = $persona->apellido;
        $this->email = (string) $persona->correo_electronico;
        $this->telefono = (string) $persona->telefono;
        $this->direccion = (string) $persona->direccion;
        $this->ciudad = (string) $persona->ciudad;
    }

    /**
     * Actualiza los datos personales del usuario autenticado.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $persona = $user->persona;

        $validated = $this->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:150',
                Rule::unique('persona', 'correo_electronico')->ignore($persona->id_persona, 'id_persona'),
            ],
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s-]{7,20}$/'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'ciudad' => ['nullable', 'string', 'max:100'],
        ]);

        $persona->update([
            'nombre' => $validated['nombre'],
            'apellido' => $validated['apellido'],
            'correo_electronico' => $validated['email'],
            'telefono' => $validated['telefono'] ?: null,
            'direccion' => $validated['direccion'] ?: null,
            'ciudad' => $validated['ciudad'] ?: null,
        ]);

        $this->dispatch('profile-updated', name: $persona->nombre_completo);
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout heading="Perfil" subheading="Actualiza tus datos personales y de contacto">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="nombre" label="Nombre" type="text" name="nombre" required autofocus autocomplete="given-name" />

            <flux:input wire:model="apellido" label="Apellido" type="text" name="apellido" required autocomplete="family-name" />

            <flux:input wire:model="email" label="Correo electrónico" type="email" name="email" required autocomplete="email" />

            <flux:input wire:model="telefono" label="Celular" type="tel" name="telefono" autocomplete="tel" />

            <flux:input wire:model="direccion" label="Dirección" type="text" name="direccion" autocomplete="street-address" />

            <flux:input wire:model="ciudad" label="Ciudad" type="text" name="ciudad" autocomplete="address-level2" />

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full">Guardar</flux:button>
                </div>

                <x-action-message class="me-3" on="profile-updated">
                    Guardado.
                </x-action-message>
            </div>
        </form>
    </x-settings.layout>
</section>
