<?php

use App\Actions\Auth\RegistrarAdoptante;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $nombre = '';
    public string $apellido = '';
    public string $email = '';
    public string $telefono = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Procesa el registro de un nuevo adoptante.
     */
    public function register(RegistrarAdoptante $registrar): void
    {
        $validated = $this->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', 'unique:persona,correo_electronico'],
            'telefono' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s-]{7,20}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $usuario = $registrar->ejecutar($validated);

        event(new Registered($usuario));

        Auth::login($usuario);
        Session::regenerate();

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header title="Crea tu cuenta" description="Regístrate para solicitar la adopción de una mascota" />

    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="register" class="flex flex-col gap-6">
        <flux:input wire:model="nombre" label="Nombre" type="text" name="nombre" required autofocus autocomplete="given-name" placeholder="Ana María" />

        <flux:input wire:model="apellido" label="Apellido" type="text" name="apellido" required autocomplete="family-name" placeholder="Pérez" />

        <flux:input wire:model="email" label="Correo electrónico" type="email" name="email" required autocomplete="email" placeholder="nombre@correo.com" />

        <flux:input wire:model="telefono" label="Celular" type="tel" name="telefono" required autocomplete="tel" placeholder="3101234567" />

        <flux:input
            wire:model="password"
            label="Contraseña"
            type="password"
            name="password"
            required
            autocomplete="new-password"
            placeholder="Contraseña"
        />
        <p class="-mt-4 text-xs text-zinc-500">Mínimo 8 caracteres, con letras y números.</p>

        <flux:input
            wire:model="password_confirmation"
            label="Confirmar contraseña"
            type="password"
            name="password_confirmation"
            required
            autocomplete="new-password"
            placeholder="Repite la contraseña"
        />

        <div class="flex items-center justify-end">
            <flux:button type="submit" variant="primary" class="w-full">Crear cuenta</flux:button>
        </div>
    </form>

    <div class="space-x-1 text-center text-sm text-zinc-600 dark:text-zinc-400">
        ¿Ya tienes cuenta?
        <x-text-link href="{{ route('login') }}">Inicia sesión</x-text-link>
    </div>
</div>
