<?php

namespace Tests\Feature\Api;

use App\Models\ProcesoAdopcion;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class SolicitudesApiTest extends TestCase
{
    use CreaDatos;

    public function test_un_adoptante_envia_una_solicitud(): void
    {
        $publicacion = $this->crearPublicacion();
        $adoptante = $this->crearUsuario();
        Sanctum::actingAs($adoptante);

        $id = $this->postJson('/api/solicitudes', [
            'id_publicacion' => $publicacion->id_publicacion,
            'motivo' => 'Compañía familiar',
            'observaciones' => 'Casa con patio.',
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->json('id');

        $this->assertDatabaseHas('solicitud_adopcion', [
            'id_solicitud' => $id,
            'estado' => 'En revisión',
            'id_adoptante' => $adoptante->id_persona,
        ]);
    }

    public function test_una_solicitud_repetida_responde_409(): void
    {
        $publicacion = $this->crearPublicacion();
        Sanctum::actingAs($this->crearUsuario());
        $datos = ['id_publicacion' => $publicacion->id_publicacion, 'motivo' => 'Motivo'];

        $this->postJson('/api/solicitudes', $datos)->assertCreated();
        $this->postJson('/api/solicitudes', $datos)->assertStatus(409)->assertJsonStructure(['message']);
    }

    public function test_una_mascota_no_disponible_responde_404(): void
    {
        $publicacion = $this->crearPublicacion('Adoptado');
        Sanctum::actingAs($this->crearUsuario());

        $this->postJson('/api/solicitudes', ['id_publicacion' => $publicacion->id_publicacion, 'motivo' => 'Motivo'])
            ->assertNotFound();
    }

    public function test_el_motivo_es_obligatorio(): void
    {
        Sanctum::actingAs($this->crearUsuario());

        $this->postJson('/api/solicitudes', ['id_publicacion' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('motivo');
    }

    public function test_una_cuenta_que_no_es_de_adoptante_recibe_403(): void
    {
        $publicacion = $this->crearPublicacion();
        Sanctum::actingAs($this->crearUsuario('Veterinario'));

        $this->postJson('/api/solicitudes', ['id_publicacion' => $publicacion->id_publicacion, 'motivo' => 'Motivo'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta no es de adoptante.');
    }

    public function test_cada_adoptante_lista_solo_sus_solicitudes(): void
    {
        $ana = $this->crearUsuario();
        $luis = $this->crearUsuario();
        $suya = $this->crearSolicitud($ana, $this->crearPublicacion());
        $this->crearSolicitud($luis, $this->crearPublicacion());

        Sanctum::actingAs($ana);

        $this->getJson('/api/solicitudes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $suya->id_solicitud);
    }

    public function test_el_administrador_lista_todas_las_solicitudes(): void
    {
        $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());

        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $json = $this->getJson('/api/solicitudes?per_page=50')->assertOk()->json();

        $this->assertGreaterThanOrEqual(2, count($json['data']));
        $this->assertArrayHasKey('adoptante', $json['data'][0]);
    }

    public function test_un_adoptante_no_ve_los_datos_de_contacto_de_otros(): void
    {
        $adoptante = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($adoptante, $this->crearPublicacion());
        Sanctum::actingAs($adoptante);

        $this->getJson('/api/solicitudes/'.$solicitud->id_solicitud)
            ->assertOk()
            ->assertJsonPath('data.estado', 'En revisión')
            ->assertJsonMissingPath('data.adoptante');
    }

    public function test_no_se_puede_ver_la_solicitud_de_otra_persona(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        Sanctum::actingAs($this->crearUsuario());

        $this->getJson('/api/solicitudes/'.$solicitud->id_solicitud)->assertForbidden();
    }

    public function test_una_solicitud_inexistente_responde_404(): void
    {
        Sanctum::actingAs($this->crearUsuario());

        $this->getJson('/api/solicitudes/99999999')->assertNotFound();
    }

    public function test_el_adoptante_edita_su_solicitud_con_put(): void
    {
        $adoptante = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($adoptante, $this->crearPublicacion());
        Sanctum::actingAs($adoptante);

        $this->putJson('/api/solicitudes/'.$solicitud->id_solicitud, ['motivo' => 'Motivo corregido', 'observaciones' => 'Con experiencia'])
            ->assertOk()
            ->assertJsonPath('data.motivo', 'Motivo corregido');

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'motivo' => 'Motivo corregido']);
    }

    public function test_no_se_edita_una_solicitud_que_ya_fue_aprobada(): void
    {
        $adoptante = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($adoptante, $this->crearPublicacion());
        $solicitud->update(['estado' => 'Aprobada']);
        Sanctum::actingAs($adoptante);

        $this->putJson('/api/solicitudes/'.$solicitud->id_solicitud, ['motivo' => 'Tarde'])
            ->assertStatus(409);
    }

    public function test_no_se_edita_la_solicitud_de_otra_persona(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        Sanctum::actingAs($this->crearUsuario());

        $this->putJson('/api/solicitudes/'.$solicitud->id_solicitud, ['motivo' => 'Intruso'])->assertForbidden();
    }

    public function test_el_adoptante_cancela_su_solicitud_con_delete(): void
    {
        $adoptante = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($adoptante, $this->crearPublicacion());
        Sanctum::actingAs($adoptante);

        $this->deleteJson('/api/solicitudes/'.$solicitud->id_solicitud)->assertNoContent();

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'Cancelada']);
    }

    public function test_el_administrador_elimina_una_solicitud_sin_proceso(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->deleteJson('/api/solicitudes/'.$solicitud->id_solicitud)->assertNoContent();

        $this->assertDatabaseMissing('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud]);
    }

    public function test_no_se_elimina_una_solicitud_con_proceso(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        ProcesoAdopcion::create([
            'fecha_inicio' => now()->toDateString(),
            'estado' => ProcesoAdopcion::EN_CURSO,
            'visita_domiciliaria' => false,
            'id_solicitud' => $solicitud->id_solicitud,
        ]);
        Sanctum::actingAs($this->crearUsuario('Administrador'));

        $this->deleteJson('/api/solicitudes/'.$solicitud->id_solicitud)->assertStatus(409);

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud]);
    }

    public function test_un_adoptante_no_puede_eliminar_la_solicitud_de_otra_persona(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        Sanctum::actingAs($this->crearUsuario());

        $this->deleteJson('/api/solicitudes/'.$solicitud->id_solicitud)->assertForbidden();

        $this->assertSame(1, DB::table('solicitud_adopcion')->where('id_solicitud', $solicitud->id_solicitud)->count());
    }
}
