<?php

namespace Tests\Feature\Api;

use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class CatalogoApiTest extends TestCase
{
    use CreaDatos;

    public function test_el_catalogo_conserva_el_formato_que_usa_la_app_movil(): void
    {
        $publicacion = $this->crearPublicacion('Disponible');

        $json = $this->getJson('/api/mascotas')
            ->assertOk()
            ->assertJsonStructure(['total', 'data'])
            ->json();

        $this->assertGreaterThanOrEqual(1, $json['total']);

        $item = collect($json['data'])->firstWhere('id', $publicacion->id_publicacion);

        $this->assertNotNull($item, 'La mascota disponible debe aparecer en el catálogo.');
        $this->assertEqualsCanonicalizing(
            ['id', 'titulo', 'descripcion', 'foto', 'nombre', 'especie', 'raza', 'sexo', 'tamano', 'esterilizado', 'edad'],
            array_keys($item)
        );
        $this->assertSame($publicacion->mascota->nombre, $item['nombre']);
        $this->assertTrue($item['esterilizado']);
    }

    public function test_el_catalogo_solo_incluye_mascotas_disponibles(): void
    {
        $adoptada = $this->crearPublicacion('Adoptado');
        $enProceso = $this->crearPublicacion('En proceso');

        $ids = collect($this->getJson('/api/mascotas')->assertOk()->json('data'))->pluck('id');

        $this->assertFalse($ids->contains($adoptada->id_publicacion));
        $this->assertFalse($ids->contains($enProceso->id_publicacion));
    }

    public function test_el_catalogo_se_filtra_por_especie(): void
    {
        $gato = $this->crearPublicacion('Disponible', ['especie' => 'Gato']);
        $perro = $this->crearPublicacion('Disponible', ['especie' => 'Perro']);

        $datos = collect($this->getJson('/api/mascotas?especie=Gato')->assertOk()->json('data'));

        $this->assertTrue($datos->contains('id', $gato->id_publicacion));
        $this->assertFalse($datos->contains('id', $perro->id_publicacion));
        $this->assertSame(['Gato'], $datos->pluck('especie')->unique()->values()->all());
    }

    public function test_el_catalogo_respeta_el_limite(): void
    {
        $this->crearPublicacion();
        $this->crearPublicacion();

        $this->getJson('/api/mascotas?limit=1')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_el_detalle_devuelve_la_mascota_con_el_mismo_formato(): void
    {
        $publicacion = $this->crearPublicacion();

        $this->getJson('/api/mascotas/'.$publicacion->id_publicacion)
            ->assertOk()
            ->assertJsonPath('id', $publicacion->id_publicacion)
            ->assertJsonPath('nombre', $publicacion->mascota->nombre)
            ->assertJsonStructure(['id', 'titulo', 'descripcion', 'foto', 'nombre', 'especie', 'edad']);
    }

    public function test_el_detalle_de_una_mascota_no_disponible_responde_404(): void
    {
        $publicacion = $this->crearPublicacion('Adoptado');

        $this->getJson('/api/mascotas/'.$publicacion->id_publicacion)->assertNotFound();
        $this->getJson('/api/mascotas/99999999')->assertNotFound();
    }
}
