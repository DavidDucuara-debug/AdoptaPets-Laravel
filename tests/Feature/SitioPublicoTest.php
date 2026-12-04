<?php

namespace Tests\Feature;

use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class SitioPublicoTest extends TestCase
{
    use CreaDatos;

    public function test_la_portada_se_muestra_sin_iniciar_sesion(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Encuentra a tu compañero ideal')
            ->assertSee('Cómo funciona la adopción');
    }

    public function test_el_catalogo_muestra_las_mascotas_disponibles(): void
    {
        $publicacion = $this->crearPublicacion('Disponible');

        $this->get('/mascotas-disponibles')
            ->assertOk()
            ->assertSee($publicacion->titulo);
    }

    public function test_el_catalogo_no_muestra_mascotas_adoptadas_ni_en_proceso(): void
    {
        $adoptada = $this->crearPublicacion('Adoptado');
        $enProceso = $this->crearPublicacion('En proceso');

        $this->get('/mascotas-disponibles')
            ->assertOk()
            ->assertDontSee($adoptada->titulo)
            ->assertDontSee($enProceso->titulo);
    }

    public function test_el_catalogo_se_filtra_por_especie(): void
    {
        $gato = $this->crearPublicacion('Disponible', ['especie' => 'Gato']);
        $perro = $this->crearPublicacion('Disponible', ['especie' => 'Perro']);

        Volt::test('publico.catalogo')
            ->call('elegirEspecie', 'Gato')
            ->assertSee($gato->titulo)
            ->assertDontSee($perro->titulo);
    }

    public function test_el_catalogo_se_puede_buscar_por_nombre(): void
    {
        $buscada = $this->crearPublicacion('Disponible', ['nombre' => 'Zeppelin'.uniqid()]);
        $otra = $this->crearPublicacion('Disponible');

        Volt::test('publico.catalogo')
            ->set('buscar', 'Zeppelin')
            ->assertSee($buscada->titulo)
            ->assertDontSee($otra->titulo);
    }

    public function test_la_ficha_de_una_mascota_disponible_se_muestra(): void
    {
        $publicacion = $this->crearPublicacion('Disponible');

        $this->get('/mascotas-disponibles/'.$publicacion->id_publicacion)
            ->assertOk()
            ->assertSee('Conoce a '.$publicacion->mascota->nombre)
            ->assertSee('Solicitar adopción');
    }

    public function test_la_ficha_de_una_mascota_adoptada_responde_404(): void
    {
        $publicacion = $this->crearPublicacion('Adoptado');

        $this->get('/mascotas-disponibles/'.$publicacion->id_publicacion)->assertNotFound();
    }

    public function test_una_ficha_inexistente_responde_404(): void
    {
        $this->get('/mascotas-disponibles/99999999')->assertNotFound();
    }

    public function test_quien_inicia_sesion_ve_su_menu_en_el_sitio_publico(): void
    {
        $this->actingAs($this->crearUsuario('Adoptante'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Mis solicitudes')
            ->assertSee('Cerrar sesión');
    }
}
