<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use CreaDatos;

    public function test_la_pantalla_de_recuperacion_se_muestra(): void
    {
        $this->get('/forgot-password')->assertOk();
    }

    public function test_se_puede_pedir_el_enlace_de_recuperacion(): void
    {
        Notification::fake();

        $usuario = $this->crearUsuario();

        Volt::test('auth.forgot-password')
            ->set('email', $usuario->email)
            ->call('sendPasswordResetLink')
            ->assertHasNoErrors();

        Notification::assertSentTo($usuario, ResetPassword::class);
    }

    public function test_un_correo_inexistente_no_envia_nada_ni_revela_que_no_existe(): void
    {
        Notification::fake();

        Volt::test('auth.forgot-password')
            ->set('email', 'no.existe@correo.test')
            ->call('sendPasswordResetLink')
            ->assertHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_la_pantalla_de_nueva_contrasena_se_muestra_con_el_token(): void
    {
        Notification::fake();

        $usuario = $this->crearUsuario();

        Volt::test('auth.forgot-password')
            ->set('email', $usuario->email)
            ->call('sendPasswordResetLink');

        Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacion) {
            $this->get('/reset-password/'.$notificacion->token)->assertOk();

            return true;
        });
    }

    public function test_la_contrasena_se_restablece_con_un_token_valido(): void
    {
        Notification::fake();

        $usuario = $this->crearUsuario();

        Volt::test('auth.forgot-password')
            ->set('email', $usuario->email)
            ->call('sendPasswordResetLink');

        Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacion) use ($usuario) {
            Volt::test('auth.reset-password', ['token' => $notificacion->token])
                ->set('email', $usuario->email)
                ->set('password', 'Nueva1234')
                ->set('password_confirmation', 'Nueva1234')
                ->call('resetPassword')
                ->assertHasNoErrors()
                ->assertRedirect(route('login', absolute: false));

            return true;
        });

        $this->assertTrue(Hash::check('Nueva1234', $usuario->refresh()->contrasena));
    }

    public function test_un_token_invalido_no_restablece_la_contrasena(): void
    {
        $usuario = $this->crearUsuario();

        Volt::test('auth.reset-password', ['token' => 'token-que-no-existe'])
            ->set('email', $usuario->email)
            ->set('password', 'Nueva1234')
            ->set('password_confirmation', 'Nueva1234')
            ->call('resetPassword')
            ->assertHasErrors(['email']);

        $this->assertTrue(Hash::check(self::CLAVE, $usuario->refresh()->contrasena));
    }
}
