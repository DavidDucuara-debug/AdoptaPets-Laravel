<?php

namespace Tests\Feature;

use App\Exceptions\ReglaDeNegocioException;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class SolicitudesTest extends TestCase
{
    use CreaDatos;

    // ---------------- Crear (servicio + procedimiento de la base) ----------------

    public function test_una_solicitud_nueva_queda_en_revision(): void
    {
        $publicacion = $this->crearPublicacion();
        $adoptante = $this->crearUsuario();

        $solicitud = $this->crearSolicitud($adoptante, $publicacion, 'Quiero un compañero');

        $this->assertDatabaseHas('solicitud_adopcion', [
            'id_solicitud' => $solicitud->id_solicitud,
            'estado' => 'En revisión',
            'motivo' => 'Quiero un compañero',
            'id_adoptante' => $adoptante->id_persona,
            'id_publicacion' => $publicacion->id_publicacion,
        ]);
    }

    public function test_no_se_puede_repetir_una_solicitud_en_curso_para_la_misma_mascota(): void
    {
        $publicacion = $this->crearPublicacion();
        $adoptante = $this->crearUsuario();
        $this->crearSolicitud($adoptante, $publicacion);

        try {
            $this->crearSolicitud($adoptante, $publicacion);
            $this->fail('La solicitud repetida debía rechazarse.');
        } catch (ReglaDeNegocioException $e) {
            $this->assertSame(409, $e->estado);
        }
    }

    public function test_se_puede_volver_a_solicitar_despues_de_cancelar(): void
    {
        $publicacion = $this->crearPublicacion();
        $adoptante = $this->crearUsuario();

        $primera = $this->crearSolicitud($adoptante, $publicacion);
        app(SolicitudService::class)->cancelar($primera);

        $segunda = $this->crearSolicitud($adoptante, $publicacion);

        $this->assertNotSame($primera->id_solicitud, $segunda->id_solicitud);
    }

    public function test_no_se_solicita_una_mascota_que_ya_no_esta_disponible(): void
    {
        $publicacion = $this->crearPublicacion('Adoptado');

        try {
            $this->crearSolicitud($this->crearUsuario(), $publicacion);
            $this->fail('La mascota no disponible debía rechazarse.');
        } catch (ReglaDeNegocioException $e) {
            $this->assertSame(404, $e->estado);
        }
    }

    public function test_una_cuenta_que_no_es_adoptante_no_puede_solicitar(): void
    {
        $publicacion = $this->crearPublicacion();
        $veterinario = $this->crearUsuario('Veterinario');

        try {
            $this->crearSolicitud($veterinario, $publicacion);
            $this->fail('Una cuenta sin registro de adoptante no debía poder solicitar.');
        } catch (ReglaDeNegocioException $e) {
            $this->assertSame(403, $e->estado);
        }
    }

    public function test_el_trigger_de_la_base_rechaza_mascotas_no_disponibles(): void
    {
        $publicacion = $this->crearPublicacion('En proceso');
        $adoptante = $this->crearUsuario();

        try {
            // Se llama al procedimiento directamente, sin las validaciones de la aplicación.
            DB::statement('CALL sp_registrar_solicitud_adopcion(?, ?, ?, ?)', [
                $adoptante->id_persona,
                $publicacion->id_publicacion,
                'Motivo',
                null,
            ]);
            $this->fail('El trigger trg_validar_mascota_disponible debía rechazar la solicitud.');
        } catch (QueryException $e) {
            $this->assertSame('45000', $e->errorInfo[0]);
        }
    }

    // ---------------- Editar, cancelar y eliminar ----------------

    public function test_solo_se_edita_una_solicitud_que_sigue_en_revision(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        $servicio = app(SolicitudService::class);

        $servicio->actualizar($solicitud, 'Motivo nuevo', 'Con patio');
        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'motivo' => 'Motivo nuevo']);

        $solicitud->update(['estado' => Solicitud::APROBADA]);

        $this->expectException(ReglaDeNegocioException::class);
        $servicio->actualizar($solicitud, 'Ya no se puede', null);
    }

    public function test_no_se_elimina_una_solicitud_con_proceso_de_adopcion(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('aprobar');

        try {
            app(SolicitudService::class)->eliminar($solicitud->refresh());
            $this->fail('La solicitud con proceso no debía poder eliminarse.');
        } catch (ReglaDeNegocioException $e) {
            $this->assertSame(409, $e->estado);
        }
    }

    public function test_el_adoptante_cancela_su_propia_solicitud(): void
    {
        $adoptante = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($adoptante, $this->crearPublicacion());
        $this->actingAs($adoptante);

        Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('cancelarSolicitud');

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'Cancelada']);
    }

    // ---------------- Quién puede ver qué ----------------

    public function test_cada_adoptante_ve_solo_sus_solicitudes(): void
    {
        $ana = $this->crearUsuario();
        $luis = $this->crearUsuario();
        $deAna = $this->crearPublicacion('Disponible', ['nombre' => 'DeAna'.uniqid()]);
        $deLuis = $this->crearPublicacion('Disponible', ['nombre' => 'DeLuis'.uniqid()]);
        $this->crearSolicitud($ana, $deAna);
        $this->crearSolicitud($luis, $deLuis);

        $this->actingAs($ana)->get('/solicitudes')
            ->assertOk()
            ->assertSee($deAna->mascota->nombre)
            ->assertDontSee($deLuis->mascota->nombre);
    }

    public function test_un_adoptante_no_puede_ver_la_solicitud_de_otra_persona(): void
    {
        $dueno = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($dueno, $this->crearPublicacion());

        $this->actingAs($dueno)->get('/solicitudes/'.$solicitud->id_solicitud)->assertOk();

        $this->actingAs($this->crearUsuario())->get('/solicitudes/'.$solicitud->id_solicitud)->assertForbidden();
    }

    public function test_el_administrador_ve_todas_las_solicitudes(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());

        $this->actingAs($this->crearUsuario('Administrador'))
            ->get('/solicitudes/'.$solicitud->id_solicitud)
            ->assertOk();
    }

    public function test_veterinarios_y_rescatistas_no_acceden_a_solicitudes(): void
    {
        $this->actingAs($this->crearUsuario('Veterinario'))->get('/solicitudes')->assertForbidden();
        $this->actingAs($this->crearUsuario('Rescatista'))->get('/solicitudes')->assertForbidden();
    }

    public function test_un_adoptante_no_puede_aprobar_solicitudes(): void
    {
        $adoptante = $this->crearUsuario();
        $solicitud = $this->crearSolicitud($adoptante, $this->crearPublicacion());
        $this->actingAs($adoptante);

        Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])
            ->call('aprobar')
            ->assertForbidden();

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'En revisión']);
    }

    // ---------------- Flujo de aprobación y adopción ----------------

    public function test_aprobar_abre_el_proceso_y_reserva_la_mascota(): void
    {
        $publicacion = $this->crearPublicacion();
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('aprobar');

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'Aprobada']);
        $this->assertDatabaseHas('proceso_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'En curso']);
        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'estado' => 'En proceso']);
        $this->assertDatabaseHas('publicacion', ['id_publicacion' => $publicacion->id_publicacion, 'estado' => 'En proceso']);
    }

    public function test_al_aprobar_una_solicitud_las_demas_para_esa_mascota_se_rechazan(): void
    {
        $publicacion = $this->crearPublicacion();
        $primera = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        $segunda = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('solicitudes.show', ['id' => $primera->id_solicitud])->call('aprobar');

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $segunda->id_solicitud, 'estado' => 'Rechazada']);
    }

    public function test_no_se_puede_aprobar_si_la_mascota_ya_no_esta_disponible(): void
    {
        $publicacion = $this->crearPublicacion();
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        DB::table('mascota')->where('id_mascota', $publicacion->id_mascota)->update(['estado' => 'Adoptado']);
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('aprobar');

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'En revisión']);
        $this->assertDatabaseMissing('proceso_adopcion', ['id_solicitud' => $solicitud->id_solicitud]);
    }

    public function test_rechazar_guarda_el_motivo_en_las_observaciones(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])
            ->set('motivoRechazo', 'No cumple los requisitos del hogar')
            ->call('rechazar')
            ->assertHasNoErrors();

        $solicitud->refresh();

        $this->assertSame('Rechazada', $solicitud->estado);
        $this->assertStringContainsString('No cumple los requisitos del hogar', $solicitud->observaciones);
    }

    public function test_rechazar_exige_un_motivo(): void
    {
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])
            ->set('motivoRechazo', '')
            ->call('rechazar')
            ->assertHasErrors(['motivoRechazo']);

        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'En revisión']);
    }

    public function test_finalizar_la_adopcion_marca_la_mascota_como_adoptada_con_el_trigger(): void
    {
        $publicacion = $this->crearPublicacion();
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        $this->actingAs($this->crearUsuario('Administrador'));

        $proceso = Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('aprobar');

        $proceso
            ->set('visita', true)
            ->set('id_resultado', (string) $this->idResultado('APROBADO'))
            ->set('obsProceso', 'Todo en orden con el hogar')
            ->call('finalizarAdopcion');

        $idProceso = DB::table('proceso_adopcion')->where('id_solicitud', $solicitud->id_solicitud)->value('id_proceso');

        $this->assertDatabaseHas('proceso_adopcion', ['id_proceso' => $idProceso, 'estado' => 'Finalizado']);
        $this->assertDatabaseHas('historial_adopcion', ['id_proceso' => $idProceso, 'estado_final' => 'Adoptado']);

        // Estos dos cambios los hace el trigger trg_finalizar_adopcion, no la aplicación.
        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'estado' => 'Adoptado']);
        $this->assertDatabaseHas('publicacion', ['id_publicacion' => $publicacion->id_publicacion, 'estado' => 'Cerrada']);
    }

    public function test_no_se_finaliza_sin_visita_domiciliaria(): void
    {
        $publicacion = $this->crearPublicacion();
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        $this->actingAs($this->crearUsuario('Administrador'));

        $componente = Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('aprobar');

        $componente
            ->set('visita', false)
            ->set('id_resultado', (string) $this->idResultado('APROBADO'))
            ->call('finalizarAdopcion');

        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'estado' => 'En proceso']);
        $this->assertDatabaseMissing('historial_adopcion', [
            'id_proceso' => DB::table('proceso_adopcion')->where('id_solicitud', $solicitud->id_solicitud)->value('id_proceso'),
        ]);
    }

    public function test_no_se_finaliza_con_la_entrevista_rechazada(): void
    {
        $publicacion = $this->crearPublicacion();
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        $this->actingAs($this->crearUsuario('Administrador'));

        $componente = Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('aprobar');

        $componente
            ->set('visita', true)
            ->set('id_resultado', (string) $this->idResultado('RECHAZADO'))
            ->call('finalizarAdopcion');

        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'estado' => 'En proceso']);
    }

    public function test_cancelar_el_proceso_devuelve_la_mascota_al_catalogo(): void
    {
        $publicacion = $this->crearPublicacion();
        $solicitud = $this->crearSolicitud($this->crearUsuario(), $publicacion);
        $this->actingAs($this->crearUsuario('Administrador'));

        $componente = Volt::test('solicitudes.show', ['id' => $solicitud->id_solicitud])->call('aprobar');
        $componente->call('cancelarProceso');

        $this->assertDatabaseHas('proceso_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'Cancelado']);
        $this->assertDatabaseHas('solicitud_adopcion', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'Cancelada']);
        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'estado' => 'Disponible']);
        $this->assertDatabaseHas('publicacion', ['id_publicacion' => $publicacion->id_publicacion, 'estado' => 'Activa']);
    }
}
