<?php

namespace Tests\Unit;

use App\Models\Mascota;
use App\Services\MascotaService;
use PHPUnit\Framework\TestCase;

class MascotaServiceTest extends TestCase
{
    public function test_no_hay_errores_con_origen_y_edad(): void
    {
        $this->assertSame([], (new MascotaService)->errores(['id_fundacion' => 1, 'edad' => 2]));
    }

    public function test_exige_rescatista_o_fundacion(): void
    {
        $errores = (new MascotaService)->errores(['edad' => 2]);

        $this->assertSame(['id_rescatista'], array_keys($errores));
    }

    public function test_acepta_solo_rescatista(): void
    {
        $this->assertSame([], (new MascotaService)->errores(['id_rescatista' => 5, 'edad' => 2]));
    }

    public function test_exige_edad_o_fecha_de_nacimiento(): void
    {
        $errores = (new MascotaService)->errores(['id_fundacion' => 1]);

        $this->assertSame(['edad'], array_keys($errores));
    }

    public function test_acepta_solo_fecha_de_nacimiento(): void
    {
        $this->assertSame([], (new MascotaService)->errores(['id_fundacion' => 1, 'fecha_nacimiento' => '2023-01-01']));
    }

    public function test_una_edad_de_cero_es_valida(): void
    {
        $this->assertSame([], (new MascotaService)->errores(['id_fundacion' => 1, 'edad' => 0]));
        $this->assertSame([], (new MascotaService)->errores(['id_fundacion' => 1, 'edad' => '0']));
    }

    public function test_los_textos_vacios_cuentan_como_ausentes(): void
    {
        $errores = (new MascotaService)->errores(['id_rescatista' => '', 'id_fundacion' => '', 'edad' => '', 'fecha_nacimiento' => '']);

        $this->assertEqualsCanonicalizing(['id_rescatista', 'edad'], array_keys($errores));
    }

    public function test_las_reglas_cubren_los_campos_de_la_mascota(): void
    {
        $reglas = MascotaService::reglas();

        foreach (['nombre', 'especie', 'sexo', 'tamano', 'estado_salud', 'estado', 'fecha_nacimiento', 'id_fundacion'] as $campo) {
            $this->assertArrayHasKey($campo, $reglas);
        }

        $this->assertContains('required', $reglas['nombre']);
    }

    public function test_el_estado_de_la_publicacion_sigue_al_de_la_mascota(): void
    {
        $this->assertSame('Activa', Mascota::ESTADO_PUBLICACION['Disponible']);
        $this->assertSame('En proceso', Mascota::ESTADO_PUBLICACION['En proceso']);
        $this->assertSame('Cerrada', Mascota::ESTADO_PUBLICACION['Adoptado']);
        $this->assertEqualsCanonicalizing(Mascota::ESTADOS, array_keys(Mascota::ESTADO_PUBLICACION));
    }
}
