<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class MascotasAdminApiTest extends TestCase
{
    use CreaDatos;

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Api'.Str::random(6),
            'especie' => 'Perro',
            'sexo' => 'Macho',
            'fecha_nacimiento' => '2023-05-10',
            'tamano' => 'Mediano',
            'estado_salud' => 'Bueno',
            'esterilizado' => true,
            'estado' => 'Disponible',
            'id_fundacion' => (int) DB::table('fundacion')->value('id_fundacion'),
        ], $cambios);
    }

    // ---------------- Permisos ----------------

    public function test_un_adoptante_no_accede_a_la_gestion_de_mascotas(): void
    {
        Sanctum::actingAs($this->crearUsuario('Adoptante'));

        $this->getJson('/api/admin/mascotas')->assertForbidden();
        $this->postJson('/api/admin/mascotas', $this->datos())->assertForbidden();
    }

    public function test_un_veterinario_consulta_pero_no_modifica(): void
    {
        $publicacion = $this->crearPublicacion();
        Sanctum::actingAs($this->crearUsuario('Veterinario'));

        $this->getJson('/api/admin/mascotas')->assertOk();
        $this->getJson('/api/admin/mascotas/'.$publicacion->id_mascota)->assertOk();
        $this->postJson('/api/admin/mascotas', $this->datos())->assertForbidden();
        $this->putJson('/api/admin/mascotas/'.$publicacion->id_mascota, $this->datos())->assertForbidden();
        $this->deleteJson('/api/admin/mascotas/'.$publicacion->id_mascota)->assertForbidden();
    }

    public function test_un_rescatista_crea_pero_no_elimina(): void
    {
        $publicacion = $this->crearPublicacion();
        Sanctum::actingAs($this->crearUsuario('Rescatista'));

        $this->postJson('/api/admin/mascotas', $this->datos())->assertCreated();
        $this->deleteJson('/api/admin/mascotas/'.$publicacion->id_mascota)->assertForbidden();
    }

    // ---------------- Consultar ----------------

    public function test_el_listado_es_paginado_y_filtrable(): void
    {
        $adoptada = $this->crearPublicacion('Adoptado', ['nombre' => 'Zorro'.uniqid()]);
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->getJson('/api/admin/mascotas')->assertOk()->assertJsonStructure(['data', 'links', 'meta']);

        $datos = collect($this->getJson('/api/admin/mascotas?estado=Adoptado&q='.$adoptada->mascota->nombre)->assertOk()->json('data'));

        $this->assertCount(1, $datos);
        $this->assertSame($adoptada->id_mascota, $datos->first()['id']);
    }

    public function test_se_consulta_una_mascota_con_su_publicacion(): void
    {
        $publicacion = $this->crearPublicacion();
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->getJson('/api/admin/mascotas/'.$publicacion->id_mascota)
            ->assertOk()
            ->assertJsonPath('data.id', $publicacion->id_mascota)
            ->assertJsonPath('data.publicacion.estado', 'Activa');
    }

    public function test_una_mascota_inexistente_responde_404(): void
    {
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->getJson('/api/admin/mascotas/99999999')->assertNotFound();
    }

    // ---------------- Crear ----------------

    public function test_el_administrador_crea_una_mascota_con_post(): void
    {
        Sanctum::actingAs($this->crearUsuario('Administrador'));
        $datos = $this->datos();

        $id = $this->postJson('/api/admin/mascotas', $datos)
            ->assertCreated()
            ->assertJsonPath('data.nombre', $datos['nombre'])
            ->assertJsonPath('data.publicacion.estado', 'Activa')
            ->json('data.id');

        $this->assertDatabaseHas('mascota', ['id_mascota' => $id, 'nombre' => $datos['nombre']]);
        $this->assertDatabaseHas('publicacion', ['id_mascota' => $id, 'titulo' => $datos['nombre'].' busca hogar']);
    }

    public function test_los_datos_invalidos_responden_422(): void
    {
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->postJson('/api/admin/mascotas', ['nombre' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'especie', 'sexo', 'tamano', 'estado_salud', 'estado']);
    }

    public function test_hay_que_indicar_el_origen_de_la_mascota(): void
    {
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->postJson('/api/admin/mascotas', $this->datos(['id_fundacion' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_rescatista');
    }

    public function test_una_fundacion_inexistente_se_rechaza(): void
    {
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->postJson('/api/admin/mascotas', $this->datos(['id_fundacion' => 99999999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_fundacion');
    }

    // ---------------- Actualizar ----------------

    public function test_el_administrador_actualiza_una_mascota_con_put(): void
    {
        $publicacion = $this->crearPublicacion('Disponible');
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->putJson('/api/admin/mascotas/'.$publicacion->id_mascota, $this->datos(['nombre' => 'Nombre nuevo', 'estado' => 'En proceso']))
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Nombre nuevo')
            ->assertJsonPath('data.publicacion.estado', 'En proceso');

        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'nombre' => 'Nombre nuevo', 'estado' => 'En proceso']);
    }

    public function test_actualizar_una_mascota_inexistente_responde_404(): void
    {
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->putJson('/api/admin/mascotas/99999999', $this->datos())->assertNotFound();
    }

    // ---------------- Eliminar ----------------

    public function test_el_administrador_elimina_una_mascota_con_delete(): void
    {
        $publicacion = $this->crearPublicacion();
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->deleteJson('/api/admin/mascotas/'.$publicacion->id_mascota)->assertNoContent();

        $this->assertDatabaseMissing('mascota', ['id_mascota' => $publicacion->id_mascota]);
        $this->assertDatabaseMissing('publicacion', ['id_publicacion' => $publicacion->id_publicacion]);
    }

    public function test_no_se_elimina_una_mascota_con_solicitudes(): void
    {
        $publicacion = $this->crearPublicacion();
        $this->crearSolicitud($this->crearUsuario(), $publicacion);
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->deleteJson('/api/admin/mascotas/'.$publicacion->id_mascota)
            ->assertStatus(409)
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota]);
    }
}
