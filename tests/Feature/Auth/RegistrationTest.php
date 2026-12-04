<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use CreaDatos;

    public function test_la_pantalla_de_registro_se_muestra(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_un_adoptante_nuevo_se_registra(): void
    {
        $correo = 'nuevo.'.Str::lower(Str::random(8)).'@correo.test';

        Volt::test('auth.register')
            ->set('nombre', 'Ana María')
            ->set('apellido', 'Pérez')
            ->set('email', $correo)
            ->set('telefono', '3101234567')
            ->set('password', self::CLAVE)
            ->set('password_confirmation', self::CLAVE)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('catalogo', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('persona', ['correo_electronico' => $correo, 'nombre' => 'Ana María', 'apellido' => 'Pérez']);

        $usuario = User::whereHas('persona', fn ($q) => $q->where('correo_electronico', $correo))->firstOrFail();

        $this->assertTrue($usuario->tieneRol('Adoptante'));
        $this->assertSame('Activo', $usuario->estado);
        $this->assertDatabaseHas('adoptante', ['id_persona' => $usuario->id_persona]);
    }

    public function test_el_registro_guarda_la_contrasena_cifrada(): void
    {
        $correo = 'cifrada.'.Str::lower(Str::random(8)).'@correo.test';

        Volt::test('auth.register')
            ->set('nombre', 'Luis')
            ->set('apellido', 'Gómez')
            ->set('email', $correo)
            ->set('telefono', '3101234567')
            ->set('password', self::CLAVE)
            ->set('password_confirmation', self::CLAVE)
            ->call('register');

        $guardada = User::whereHas('persona', fn ($q) => $q->where('correo_electronico', $correo))->firstOrFail()->contrasena;

        $this->assertNotSame(self::CLAVE, $guardada);
        $this->assertTrue(password_verify(self::CLAVE, $guardada));
    }

    public function test_si_venia_de_solicitar_adopcion_vuelve_al_formulario(): void
    {
        $destino = url('/solicitudes/crear?publicacion=7');
        session(['url.intended' => $destino]);

        Volt::test('auth.register')
            ->set('nombre', 'Marta')
            ->set('apellido', 'Ruiz')
            ->set('email', 'marta.'.Str::lower(Str::random(8)).'@correo.test')
            ->set('telefono', '3101234567')
            ->set('password', self::CLAVE)
            ->set('password_confirmation', self::CLAVE)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect($destino);
    }

    public function test_no_se_puede_registrar_un_correo_repetido(): void
    {
        $existente = $this->crearUsuario();

        Volt::test('auth.register')
            ->set('nombre', 'Otra')
            ->set('apellido', 'Persona')
            ->set('email', $existente->email)
            ->set('telefono', '3101234567')
            ->set('password', self::CLAVE)
            ->set('password_confirmation', self::CLAVE)
            ->call('register')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_la_contrasena_debe_tener_letras_y_numeros(): void
    {
        Volt::test('auth.register')
            ->set('nombre', 'Ana')
            ->set('apellido', 'Pérez')
            ->set('email', 'debil.'.Str::lower(Str::random(8)).'@correo.test')
            ->set('telefono', '3101234567')
            ->set('password', 'soloLetrasAqui')
            ->set('password_confirmation', 'soloLetrasAqui')
            ->call('register')
            ->assertHasErrors(['password']);
    }

    public function test_la_contrasena_debe_tener_minimo_ocho_caracteres(): void
    {
        Volt::test('auth.register')
            ->set('nombre', 'Ana')
            ->set('apellido', 'Pérez')
            ->set('email', 'corta.'.Str::lower(Str::random(8)).'@correo.test')
            ->set('telefono', '3101234567')
            ->set('password', 'Ab1')
            ->set('password_confirmation', 'Ab1')
            ->call('register')
            ->assertHasErrors(['password']);
    }

    public function test_la_confirmacion_de_contrasena_debe_coincidir(): void
    {
        Volt::test('auth.register')
            ->set('nombre', 'Ana')
            ->set('apellido', 'Pérez')
            ->set('email', 'otra.'.Str::lower(Str::random(8)).'@correo.test')
            ->set('telefono', '3101234567')
            ->set('password', self::CLAVE)
            ->set('password_confirmation', 'Distinta1234')
            ->call('register')
            ->assertHasErrors(['password']);
    }

    public function test_el_celular_debe_ser_valido(): void
    {
        Volt::test('auth.register')
            ->set('nombre', 'Ana')
            ->set('apellido', 'Pérez')
            ->set('email', 'tel.'.Str::lower(Str::random(8)).'@correo.test')
            ->set('telefono', 'no-es-un-telefono')
            ->set('password', self::CLAVE)
            ->set('password_confirmation', self::CLAVE)
            ->call('register')
            ->assertHasErrors(['telefono']);
    }

    public function test_los_campos_obligatorios_no_pueden_ir_vacios(): void
    {
        Volt::test('auth.register')
            ->call('register')
            ->assertHasErrors(['nombre', 'apellido', 'email', 'telefono', 'password']);
    }
}
