<?php

namespace Tests\Feature\Settings;

use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use CreaDatos;

    public function test_la_contrasena_se_puede_cambiar(): void
    {
        $usuario = $this->crearUsuario();
        $this->actingAs($usuario);

        Volt::test('settings.password')
            ->set('current_password', self::CLAVE)
            ->set('password', 'Nueva1234')
            ->set('password_confirmation', 'Nueva1234')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('Nueva1234', $usuario->refresh()->contrasena));
    }

    public function test_hay_que_indicar_la_contrasena_actual_correcta(): void
    {
        $usuario = $this->crearUsuario();
        $this->actingAs($usuario);

        Volt::test('settings.password')
            ->set('current_password', 'equivocada1')
            ->set('password', 'Nueva1234')
            ->set('password_confirmation', 'Nueva1234')
            ->call('updatePassword')
            ->assertHasErrors(['current_password']);

        $this->assertTrue(Hash::check(self::CLAVE, $usuario->refresh()->contrasena));
    }

    public function test_la_nueva_contrasena_debe_ser_segura(): void
    {
        $this->actingAs($this->crearUsuario());

        Volt::test('settings.password')
            ->set('current_password', self::CLAVE)
            ->set('password', 'sinnumeros')
            ->set('password_confirmation', 'sinnumeros')
            ->call('updatePassword')
            ->assertHasErrors(['password']);
    }
}
