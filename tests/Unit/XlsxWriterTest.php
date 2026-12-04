<?php

namespace Tests\Unit;

use App\Support\XlsxWriter;
use DOMDocument;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class XlsxWriterTest extends TestCase
{
    private function reporte(array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Prueba & más',
            'descripcion' => 'Descripción del reporte',
            'columnas' => [['t' => 'Nombre', 'n' => false], ['t' => 'Total', 'n' => true]],
            'filas' => [['Ana <1>', 3], ['Luis', 5]],
            'pie' => ['Total', 8],
        ], $cambios);
    }

    public function test_genera_un_archivo_zip_con_las_partes_de_un_xlsx(): void
    {
        $ruta = (new XlsxWriter)->generar($this->reporte());
        $zip = new ZipArchive;

        $this->assertTrue($zip->open($ruta) === true);

        foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $parte) {
            $this->assertNotFalse($zip->locateName($parte), "Falta {$parte}");
        }

        $zip->close();
        unlink($ruta);
    }

    public function test_la_hoja_es_xml_valido_y_escapa_los_caracteres_especiales(): void
    {
        $ruta = (new XlsxWriter)->generar($this->reporte());
        $zip = new ZipArchive;
        $zip->open($ruta);
        $hoja = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($ruta);

        $this->assertTrue((new DOMDocument)->loadXML($hoja), 'La hoja debe ser XML bien formado.');
        $this->assertStringContainsString('Prueba &amp; más', $hoja);
        $this->assertStringContainsString('Ana &lt;1&gt;', $hoja);
    }

    public function test_los_numeros_se_guardan_como_numeros_y_el_pie_como_totales(): void
    {
        $ruta = (new XlsxWriter)->generar($this->reporte());
        $zip = new ZipArchive;
        $zip->open($ruta);
        $hoja = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($ruta);

        $this->assertStringContainsString('<v>3</v>', $hoja);
        $this->assertStringContainsString('<v>8</v>', $hoja);
        $this->assertStringContainsString('s="3"', $hoja, 'La fila de totales usa el estilo 3.');
    }

    public function test_un_reporte_sin_filas_ni_pie_tambien_se_genera(): void
    {
        $ruta = (new XlsxWriter)->generar($this->reporte(['filas' => [], 'pie' => null]));
        $zip = new ZipArchive;

        $this->assertTrue($zip->open($ruta) === true);
        $this->assertTrue((new DOMDocument)->loadXML($zip->getFromName('xl/worksheets/sheet1.xml')));

        $zip->close();
        unlink($ruta);
    }

    public function test_las_columnas_pasan_de_la_z_a_la_aa(): void
    {
        $columnas = array_map(fn ($i) => ['t' => 'C'.$i, 'n' => false], range(1, 28));
        $ruta = (new XlsxWriter)->generar($this->reporte(['columnas' => $columnas, 'filas' => [], 'pie' => null]));
        $zip = new ZipArchive;
        $zip->open($ruta);
        $hoja = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($ruta);

        $this->assertStringContainsString('r="Z4"', $hoja);
        $this->assertStringContainsString('r="AA4"', $hoja);
        $this->assertStringContainsString('r="AB4"', $hoja);
    }
}
