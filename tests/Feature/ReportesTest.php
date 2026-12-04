<?php

namespace Tests\Feature;

use App\Models\Mascota;
use App\Services\ReporteService;
use ZipArchive;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class ReportesTest extends TestCase
{
    use CreaDatos;

    // ---------------- Permisos ----------------

    public function test_el_administrador_ve_la_pagina_de_reportes(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        $this->get('/reportes')
            ->assertOk()
            ->assertSee('Adopciones por mes')
            ->assertSee('Mascotas por estado y especie');
    }

    public function test_un_adoptante_no_puede_ver_los_reportes(): void
    {
        $this->actingAs($this->crearUsuario('Adoptante'));

        $this->get('/reportes')->assertForbidden();
        $this->get(route('reportes.exportar', ['tipo' => 'mascotas', 'formato' => 'pdf']))->assertForbidden();
    }

    public function test_un_veterinario_no_puede_ver_los_reportes(): void
    {
        $this->actingAs($this->crearUsuario('Veterinario'));

        $this->get('/reportes')->assertForbidden();
    }

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $this->get('/reportes')->assertRedirectToRoute('login');
    }

    // ---------------- Exportación ----------------

    public function test_se_descarga_un_reporte_en_pdf(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        $this->get(route('reportes.exportar', ['tipo' => 'mascotas', 'formato' => 'pdf']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_se_descarga_un_reporte_en_excel_que_es_un_xlsx_valido(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));
        $this->crearPublicacion();

        $respuesta = $this->get(route('reportes.exportar', ['tipo' => 'solicitudes', 'formato' => 'xlsx']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $zip = new ZipArchive;

        $this->assertTrue($zip->open($respuesta->baseResponse->getFile()->getPathname()) === true);
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
        $this->assertStringContainsString('Solicitudes de adopción', $zip->getFromName('xl/worksheets/sheet1.xml'));

        $zip->close();
    }

    public function test_el_rango_de_fechas_invertido_se_rechaza_al_exportar(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        $this->get(route('reportes.exportar', ['tipo' => 'adopciones', 'formato' => 'pdf', 'desde' => '2024-12-01', 'hasta' => '2024-01-01']))
            ->assertSessionHasErrors('hasta');
    }

    public function test_un_tipo_de_reporte_desconocido_responde_404(): void
    {
        $this->actingAs($this->crearUsuario('Administrador'));

        $this->get('/reportes/exportar/inventado/pdf')->assertNotFound();
        $this->get('/reportes/exportar/mascotas/docx')->assertNotFound();
    }

    // ---------------- Datos de los reportes ----------------

    public function test_el_reporte_de_mascotas_suma_todas_las_mascotas(): void
    {
        $this->crearPublicacion('Disponible');
        $this->crearPublicacion('Adoptado');

        $reporte = app(ReporteService::class)->generar('mascotas');

        $this->assertSame(Mascota::count(), $reporte['pie'][4]);
        $this->assertSame(array_sum(array_column($reporte['filas'], 4)), $reporte['pie'][4]);
    }

    public function test_el_reporte_de_adopciones_respeta_el_rango_de_fechas(): void
    {
        $reporte = app(ReporteService::class)->generar('adopciones', ['desde' => '2999-01-01', 'hasta' => '2999-12-31']);

        $this->assertSame([], $reporte['filas']);
        $this->assertNull($reporte['pie']);
    }

    public function test_el_reporte_de_solicitudes_filtra_por_estado(): void
    {
        $enRevision = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        $cancelada = $this->crearSolicitud($this->crearUsuario(), $this->crearPublicacion());
        $cancelada->update(['estado' => 'Cancelada']);

        $reporte = app(ReporteService::class)->generar('solicitudes', ['estado' => 'En revisión']);
        $ids = array_column($reporte['filas'], 0);

        $this->assertContains($enRevision->id_solicitud, $ids);
        $this->assertNotContains($cancelada->id_solicitud, $ids);
    }
}
