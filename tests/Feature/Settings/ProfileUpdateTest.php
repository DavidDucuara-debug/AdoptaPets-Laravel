<?php

namespace Tests\Feature\Settings;

use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use CreaDatos;

    public function test_la_pagina_de_perfil_se_muestra(): void
    {
        $this->actingAs($this->crearUsuario());

        $this->get('/settings/profile')->assertOk();
    }

    public function test_un_visitante_no_puede_ver_el_perfil(): void
    {
        $this->get('/settings/profile')->assertRedirectToRoute('login');
    }

    public function test_los_datos_personales_se_actualizan(): void
    {
        $usuario = $this->crearUsuario();
        $this->actingAs($usuario);

        Volt::test('settings.profile')
            ->set('nombre', 'Ana María')
            ->set('apellido', 'Gómez')
            ->set('email', 'actualizado.'.uniqid().'@correo.test')
            ->set('telefono', '3109998877')
            ->set('direccion', 'Calle 10 # 20-30')
            ->set('ciudad', 'Cali')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $persona = $usuario->persona()->first();

        $this->assertSame('Ana María', $persona->nombre);
        $this->assertSame('Gómez', $persona->apellido);
        $this->assertSame('3109998877', $persona->telefono);
        $this->assertSame('Cali', $persona->ciudad);
    }

    public function test_se_puede_conservar_el_mismo_correo(): void
    {
        $usuario = $this->crearUsuario();
        $this->actingAs($usuario);

        Volt::test('settings.profile')
            ->set('nombre', 'Nuevo nombre')
            ->set('email', $usuario->email)
            ->call('updateProfileInformation')
            ->assertHasNoErrors();
    }

    public function test_no_se_puede_usar_el_correo_de_otra_persona(): void
    {
        $otra = $this->crearUsuario();
        $usuario = $this->crearUsuario();
        $this->actingAs($usuario);

        Volt::test('settings.profile')
            ->set('email', $otra->email)
            ->call('updateProfileInformation')
            ->assertHasErrors(['email']);
    }

    public function test_el_nombre_es_obligatorio(): void
    {
        $this->actingAs($this->crearUsuario());

        Volt::test('settings.profile')
            ->set('nombre', '')
            ->call('updateProfileInformation')
            ->assertHasErrors(['nombre']);
    }
}
