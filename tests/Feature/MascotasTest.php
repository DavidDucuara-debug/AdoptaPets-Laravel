<?php

namespace Tests\Feature;

use App\Exceptions\ReglaDeNegocioException;
use App\Models\Mascota;
use App\Services\MascotaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Volt\Volt;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class MascotasTest extends TestCase
{
    use CreaDatos;

    private function idFundacion(): string
    {
        return (string) DB::table('fundacion')->value('id_fundacion');
    }

    // ---------------- Permisos ----------------

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $this->get('/mascotas')->assertRedirectToRoute('login');
    }

    public function test_un_adoptante_no_puede_entrar_al_modulo(): void
    {
        $this->actingAs($this->crearUsuario('Adoptante'));

        $this->get('/mascotas')->assertForbidden();
        $this->get('/mascotas/crear')->assertForbidden();
    }

    public function test_un_veterinario_consulta_pero_no_crea(): void
    {
        $publicacion = $this->crearPublicacion();
        $this->actingAs($this->crearUsuario('Veterinario'));

        $this->get('/mascotas')->assertOk();
        $this->get('/mascotas/'.$publicacion->id_mascota)->assertOk();
        $this->get('/mascotas/crear')->assertForbidden();
        $this->get('/mascotas/'.$publicacion->id_mascota.'/editar')->assertForbidden();
    }

    public function test_solo_administracion_y_fundacion_pueden_eliminar(): void
    {
        $mascota = new Mascota;

        $this->assertTrue($this->crearUsuario('Administrador')->can('delete', $mascota));
        $this->assertTrue($this->crearUsuario('Fundación')->can('delete', $mascota));
        $this->assertFalse($this->crearUsuario('Rescatista')->can('delete', $mascota));
        $this->assertFalse($this->crearUsuario('Veterinario')->can('delete', $mascota));
        $this->assertFalse($this->crearUsuario('Adoptante')->can('delete', $mascota));
    }

    // ---------------- Crear ----------------

    public function test_el_administrador_registra_una_mascota_con_su_publicacion(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));
        $nombre = 'Prueba'.Str::random(6);

        Volt::test('mascotas.form')
            ->set('nombre', $nombre)
            ->set('especie', 'Gato')
            ->set('sexo', 'Hembra')
            ->set('edad', '3')
            ->set('tamano', 'Pequeño')
            ->set('estado_salud', 'Bueno')
            ->set('estado', 'Disponible')
            ->set('id_fundacion', $this->idFundacion())
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertRedirect(route('mascotas.index'));

        $this->assertDatabaseHas('mascota', ['nombre' => $nombre, 'especie' => 'Gato', 'estado' => 'Disponible', 'edad' => 3]);

        $mascota = Mascota::where('nombre', $nombre)->firstOrFail();

        $this->assertDatabaseHas('publicacion', [
            'id_mascota' => $mascota->id_mascota,
            'estado' => 'Activa',
            'titulo' => $nombre.' busca hogar',
        ]);
    }

    public function test_la_edad_se_calcula_desde_la_fecha_de_nacimiento(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));
        $nombre = 'Prueba'.Str::random(6);

        Volt::test('mascotas.form')
            ->set('nombre', $nombre)
            ->set('fecha_nacimiento', now()->subYears(4)->subDays(10)->toDateString())
            ->set('id_fundacion', $this->idFundacion())
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mascota', ['nombre' => $nombre, 'edad' => 4]);
    }

    public function test_el_nombre_es_obligatorio(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('mascotas.form')
            ->set('nombre', '')
            ->set('edad', '2')
            ->set('id_fundacion', $this->idFundacion())
            ->call('guardar')
            ->assertHasErrors(['nombre']);
    }

    public function test_hay_que_indicar_el_origen_de_la_mascota(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('mascotas.form')
            ->set('nombre', 'Sin origen')
            ->set('edad', '2')
            ->call('guardar')
            ->assertHasErrors(['id_rescatista']);
    }

    public function test_hay_que_indicar_la_edad_o_la_fecha_de_nacimiento(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('mascotas.form')
            ->set('nombre', 'Sin edad')
            ->set('id_fundacion', $this->idFundacion())
            ->call('guardar')
            ->assertHasErrors(['edad']);
    }

    public function test_la_fecha_de_nacimiento_no_puede_ser_futura(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('mascotas.form')
            ->set('nombre', 'Del futuro')
            ->set('fecha_nacimiento', now()->addDay()->toDateString())
            ->set('id_fundacion', $this->idFundacion())
            ->call('guardar')
            ->assertHasErrors(['fecha_nacimiento']);
    }

    // ---------------- Editar ----------------

    public function test_al_cambiar_el_estado_de_la_mascota_la_publicacion_lo_sigue(): void
    {
        $publicacion = $this->crearPublicacion('Disponible');
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('mascotas.form', ['id' => $publicacion->id_mascota])
            ->set('estado', 'En proceso')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'estado' => 'En proceso']);
        $this->assertDatabaseHas('publicacion', ['id_publicacion' => $publicacion->id_publicacion, 'estado' => 'En proceso']);

        Volt::test('mascotas.form', ['id' => $publicacion->id_mascota])
            ->set('estado', 'Adoptado')
            ->call('guardar');

        $this->assertDatabaseHas('publicacion', ['id_publicacion' => $publicacion->id_publicacion, 'estado' => 'Cerrada']);
    }

    public function test_se_pueden_editar_los_datos_de_una_mascota(): void
    {
        $publicacion = $this->crearPublicacion('Disponible');
        $this->actingAs($this->crearUsuario('Rescatista'));

        Volt::test('mascotas.form', ['id' => $publicacion->id_mascota])
            ->set('nombre', 'Nombre editado')
            ->set('color', 'Negro')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota, 'nombre' => 'Nombre editado', 'color' => 'Negro']);
    }

    // ---------------- Eliminar ----------------

    public function test_se_elimina_una_mascota_sin_solicitudes_junto_con_su_publicacion(): void
    {
        $publicacion = $this->crearPublicacion();

        app(MascotaService::class)->eliminar($publicacion->mascota);

        $this->assertDatabaseMissing('mascota', ['id_mascota' => $publicacion->id_mascota]);
        $this->assertDatabaseMissing('publicacion', ['id_publicacion' => $publicacion->id_publicacion]);
    }

    public function test_no_se_elimina_una_mascota_con_solicitudes(): void
    {
        $publicacion = $this->crearPublicacion();
        $this->crearSolicitud($this->crearUsuario(), $publicacion);

        try {
            app(MascotaService::class)->eliminar($publicacion->mascota);
            $this->fail('La mascota con solicitudes no debía poder eliminarse.');
        } catch (ReglaDeNegocioException $e) {
            $this->assertSame(409, $e->estado);
        }

        $this->assertDatabaseHas('mascota', ['id_mascota' => $publicacion->id_mascota]);
    }

    // ---------------- Listado ----------------

    public function test_el_listado_filtra_por_estado_y_busca_por_nombre(): void
    {
        $disponible = $this->crearPublicacion('Disponible', ['nombre' => 'Alfa'.uniqid()]);
        $adoptada = $this->crearPublicacion('Adoptado', ['nombre' => 'Beta'.uniqid()]);
        $this->actingAs($this->crearUsuario('Administrador'));

        Volt::test('mascotas.index')
            ->set('estado', 'Adoptado')
            ->assertSee($adoptada->mascota->nombre)
            ->assertDontSee($disponible->mascota->nombre);

        Volt::test('mascotas.index')
            ->set('buscar', $disponible->mascota->nombre)
            ->assertSee($disponible->mascota->nombre)
            ->assertDontSee($adoptada->mascota->nombre);
    }
}
