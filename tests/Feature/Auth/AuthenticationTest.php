<?php

namespace Tests\Feature\Auth;

use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreaDatos;

    public function test_la_pantalla_de_login_se_muestra(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_un_adoptante_inicia_sesion_y_llega_al_catalogo(): void
    {
        $usuario = $this->crearUsuario('Adoptante');

        Volt::test('auth.login')
            ->set('email', $usuario->email)
            ->set('password', self::CLAVE)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('catalogo', absolute: false));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_el_personal_inicia_sesion_y_llega_al_panel(): void
    {
        $administrador = $this->crearUsuario('Administrador');

        Volt::test('auth.login')
            ->set('email', $administrador->email)
            ->set('password', self::CLAVE)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($administrador);
    }

    public function test_el_correo_se_busca_sin_importar_mayusculas(): void
    {
        $usuario = $this->crearUsuario();

        Volt::test('auth.login')
            ->set('email', strtoupper($usuario->email))
            ->set('password', self::CLAVE)
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_una_contrasena_incorrecta_no_permite_entrar(): void
    {
        $usuario = $this->crearUsuario();

        Volt::test('auth.login')
            ->set('email', $usuario->email)
            ->set('password', 'incorrecta123')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_un_correo_inexistente_no_permite_entrar(): void
    {
        Volt::test('auth.login')
            ->set('email', 'no.existe@correo.test')
            ->set('password', self::CLAVE)
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_una_cuenta_inactiva_no_puede_entrar(): void
    {
        $usuario = $this->crearUsuario('Adoptante', 'Inactivo');

        Volt::test('auth.login')
            ->set('email', $usuario->email)
            ->set('password', self::CLAVE)
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_tras_cinco_intentos_fallidos_se_bloquea_el_acceso(): void
    {
        $usuario = $this->crearUsuario();

        for ($i = 0; $i < 5; $i++) {
            Volt::test('auth.login')
                ->set('email', $usuario->email)
                ->set('password', 'incorrecta123')
                ->call('login')
                ->assertHasErrors(['email']);
        }

        // Ni siquiera la contraseña correcta funciona mientras dure el bloqueo.
        Volt::test('auth.login')
            ->set('email', $usuario->email)
            ->set('password', self::CLAVE)
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_si_venia_de_solicitar_adopcion_vuelve_al_formulario(): void
    {
        $usuario = $this->crearUsuario();
        $destino = url('/solicitudes/crear?publicacion=7');

        session(['url.intended' => $destino]);

        Volt::test('auth.login')
            ->set('email', $usuario->email)
            ->set('password', self::CLAVE)
            ->call('login')
            ->assertRedirect($destino);
    }

    public function test_un_visitante_es_enviado_al_login_al_pedir_el_panel(): void
    {
        $this->get('/dashboard')->assertRedirectToRoute('login');
    }

    public function test_un_visitante_es_enviado_al_login_al_solicitar_adopcion(): void
    {
        $this->get(route('solicitudes.create'))->assertRedirectToRoute('login');
    }

    public function test_el_usuario_puede_cerrar_sesion(): void
    {
        $usuario = $this->crearUsuario();

        $this->actingAs($usuario)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
