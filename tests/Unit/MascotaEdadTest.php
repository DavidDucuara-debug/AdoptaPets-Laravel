<?php

namespace Tests\Unit;

use App\Models\Mascota;
use Carbon\Carbon;
use Tests\TestCase;

class MascotaEdadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_menos_de_un_ano_se_muestra_en_meses(): void
    {
        $this->assertSame('8 meses', (new Mascota(['fecha_nacimiento' => '2026-04-04']))->edad_texto);
    }

    public function test_un_solo_mes_va_en_singular(): void
    {
        $this->assertSame('1 mes', (new Mascota(['fecha_nacimiento' => '2026-11-04']))->edad_texto);
    }

    public function test_un_ano_va_en_singular(): void
    {
        $this->assertSame('1 año', (new Mascota(['fecha_nacimiento' => '2025-12-04']))->edad_texto);
    }

    public function test_varios_anos_van_en_plural(): void
    {
        $this->assertSame('5 años', (new Mascota(['fecha_nacimiento' => '2021-12-04']))->edad_texto);
    }

    public function test_sin_fecha_usa_la_edad_registrada(): void
    {
        $this->assertSame('4 años', (new Mascota(['edad' => 4]))->edad_texto);
        $this->assertSame('1 año', (new Mascota(['edad' => 1]))->edad_texto);
    }

    public function test_sin_datos_devuelve_nd(): void
    {
        $this->assertSame('N/D', (new Mascota)->edad_texto);
    }
}
