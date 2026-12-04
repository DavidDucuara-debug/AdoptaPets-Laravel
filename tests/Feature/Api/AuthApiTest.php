<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use CreaDatos;

    public function test_el_login_entrega_un_token(): void
    {
        $usuario = $this->crearUsuario();

        $this->postJson('/api/login', ['correo' => $usuario->email, 'password' => self::CLAVE])
            ->assertOk()
            ->assertJsonStructure(['token', 'nombre'])
            ->assertJsonPath('nombre', 'Prueba');
    }

    public function test_el_login_con_clave_incorrecta_responde_422(): void
    {
        $usuario = $this->crearUsuario();

        $this->postJson('/api/login', ['correo' => $usuario->email, 'password' => 'incorrecta1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('correo');
    }

    public function test_una_cuenta_inactiva_no_puede_iniciar_sesion_en_la_api(): void
    {
        $usuario = $this->crearUsuario('Adoptante', 'Inactivo');

        $this->postJson('/api/login', ['correo' => $usuario->email, 'password' => self::CLAVE])
            ->assertStatus(422);
    }

    public function test_el_login_exige_correo_y_clave(): void
    {
        $this->postJson('/api/login', [])->assertStatus(422)->assertJsonValidationErrors(['correo', 'password']);
    }

    public function test_el_registro_crea_la_cuenta_y_entrega_un_token(): void
    {
        $correo = 'api.'.Str::lower(Str::random(8)).'@correo.test';

        $this->postJson('/api/registro', [
            'nombre' => 'Laura Gómez',
            'correo' => $correo,
            'celular' => '3001112233',
            'password' => self::CLAVE,
        ])
            ->assertCreated()
            ->assertJsonStructure(['token', 'nombre'])
            ->assertJsonPath('nombre', 'Laura');

        $this->assertDatabaseHas('persona', ['correo_electronico' => $correo, 'nombre' => 'Laura', 'apellido' => 'Gómez']);
    }

    public function test_el_registro_rechaza_un_correo_repetido(): void
    {
        $existente = $this->crearUsuario();

        $this->postJson('/api/registro', [
            'nombre' => 'Otra Persona',
            'correo' => $existente->email,
            'celular' => '3001112233',
            'password' => self::CLAVE,
        ])->assertStatus(422)->assertJsonValidationErrors('correo');
    }

    public function test_el_registro_rechaza_contrasenas_debiles_y_nombres_incompletos(): void
    {
        $this->postJson('/api/registro', [
            'nombre' => 'Solonombre',
            'correo' => 'debil.'.Str::lower(Str::random(8)).'@correo.test',
            'celular' => '3001112233',
            'password' => 'corta',
        ])->assertStatus(422)->assertJsonValidationErrors(['nombre', 'password']);
    }

    public function test_las_rutas_protegidas_exigen_token(): void
    {
        $this->getJson('/api/perfil')->assertUnauthorized();
        $this->getJson('/api/solicitudes')->assertUnauthorized();
        $this->postJson('/api/solicitudes', [])->assertUnauthorized();
        $this->getJson('/api/admin/mascotas')->assertUnauthorized();
    }

    public function test_el_token_obtenido_en_el_login_da_acceso_y_el_logout_lo_invalida(): void
    {
        $usuario = $this->crearUsuario();

        $token = $this->postJson('/api/login', ['correo' => $usuario->email, 'password' => self::CLAVE])->json('token');

        $this->withToken($token)->getJson('/api/perfil')->assertOk();

        $this->withToken($token)->postJson('/api/logout')->assertOk()->assertJson(['ok' => true]);

        // Cada petición de prueba reutiliza la aplicación; se olvida el usuario ya autenticado.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/perfil')->assertUnauthorized();
    }

    public function test_el_token_de_una_cuenta_desactivada_deja_de_funcionar(): void
    {
        $usuario = $this->crearUsuario();

        $token = $this->postJson('/api/login', ['correo' => $usuario->email, 'password' => self::CLAVE])->json('token');

        $this->withToken($token)->getJson('/api/perfil')->assertOk();

        DB::table('usuario')->where('id_usuario', $usuario->id_usuario)->update(['estado' => 'Inactivo']);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/perfil')->assertUnauthorized();
    }

    public function test_se_consulta_y_se_actualiza_el_perfil(): void
    {
        $usuario = $this->crearUsuario();
        Sanctum::actingAs($usuario);

        $this->getJson('/api/perfil')
            ->assertOk()
            ->assertJsonPath('data.correo', $usuario->email)
            ->assertJsonPath('data.roles.0', 'Adoptante');

        $this->putJson('/api/perfil', [
            'nombre' => 'Nuevo',
            'apellido' => 'Nombre',
            'correo' => $usuario->email,
            'telefono' => '3107778899',
            'ciudad' => 'Cali',
        ])->assertOk()->assertJsonPath('data.ciudad', 'Cali');

        $this->assertDatabaseHas('persona', ['id_persona' => $usuario->id_persona, 'nombre' => 'Nuevo', 'ciudad' => 'Cali']);
    }

    public function test_el_perfil_rechaza_el_correo_de_otra_persona(): void
    {
        $otra = $this->crearUsuario();
        Sanctum::actingAs($this->crearUsuario());

        $this->putJson('/api/perfil', ['nombre' => 'A', 'apellido' => 'B', 'correo' => $otra->email])
            ->assertStatus(422)
            ->assertJsonValidationErrors('correo');
    }
}
