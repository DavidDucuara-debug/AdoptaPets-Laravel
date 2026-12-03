<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Genera un archivo .xlsx (Excel) a partir de un reporte, sin librerías externas.
 * Un .xlsx es un ZIP con varios XML; aquí se escriben los mínimos para que Excel,
 * LibreOffice y Google Sheets lo abran con título, encabezados con color y totales.
 */
class XlsxWriter
{
    private const TIPOS = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>
XML;

    private const RELACIONES = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>
XML;

    private const LIBRO = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Reporte" sheetId="1" r:id="rId1"/></sheets></workbook>
XML;

    private const RELACIONES_LIBRO = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>
XML;

    // Estilos: 0 normal · 1 título · 2 encabezado (blanco sobre negro) · 3 totales (negrita con línea superior)
    private const ESTILOS = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF18181B"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left/><right/><top style="thin"><color auto="1"/></top><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>
XML;

    /** Crea el archivo en una ruta temporal y la devuelve (quien la use debe borrarla). */
    public function generar(array $reporte): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');

        $zip = new ZipArchive;

        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo de Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::TIPOS);
        $zip->addFromString('_rels/.rels', self::RELACIONES);
        $zip->addFromString('xl/workbook.xml', self::LIBRO);
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::RELACIONES_LIBRO);
        $zip->addFromString('xl/styles.xml', self::ESTILOS);
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->hoja($reporte));
        $zip->close();

        return $ruta;
    }

    private function hoja(array $reporte): string
    {
        $columnas = $reporte['columnas'];
        $filas = [];
        $anchos = [];

        // Fila 1: título · fila 2: descripción · fila 3: en blanco · fila 4: encabezados
        $filas[] = [[$reporte['titulo'], 1]];
        $filas[] = [[$reporte['descripcion'], 0]];
        $filas[] = [];

        $encabezados = [];
        foreach ($columnas as $i => $columna) {
            $encabezados[] = [$columna['t'], 2];
            $anchos[$i] = mb_strlen($columna['t']);
        }
        $filas[] = $encabezados;

        foreach ($reporte['filas'] as $fila) {
            $celdas = [];
            foreach ($fila as $i => $valor) {
                $celdas[] = [$valor, 0];
                $anchos[$i] = max($anchos[$i] ?? 0, mb_strlen((string) $valor));
            }
            $filas[] = $celdas;
        }

        if ($reporte['pie']) {
            $celdas = [];
            foreach ($reporte['pie'] as $i => $valor) {
                $celdas[] = [$valor, 3];
            }
            $filas[] = $celdas;
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        $xml .= '<cols>';
        foreach ($columnas as $i => $columna) {
            $ancho = min(max(($anchos[$i] ?? 10) + 3, 12), 45);
            $xml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$ancho.'" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';

        foreach ($filas as $numero => $celdas) {
            $r = $numero + 1;
            $xml .= '<row r="'.$r.'">';

            foreach ($celdas as $i => [$valor, $estilo]) {
                $xml .= $this->celda($i, $r, $valor, $estilo);
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function celda(int $columna, int $fila, mixed $valor, int $estilo): string
    {
        $referencia = $this->letra($columna).$fila;
        $atributoEstilo = $estilo ? ' s="'.$estilo.'"' : '';

        if (is_int($valor) || is_float($valor)) {
            return '<c r="'.$referencia.'"'.$atributoEstilo.'><v>'.$valor.'</v></c>';
        }

        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $valor);
        $texto = htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$referencia.'"'.$atributoEstilo.' t="inlineStr"><is><t xml:space="preserve">'.$texto.'</t></is></c>';
    }

    /** 0 → A, 1 → B, … 25 → Z, 26 → AA */
    private function letra(int $indice): string
    {
        $letra = '';

        for ($n = $indice; $n >= 0; $n = intdiv($n, 26) - 1) {
            $letra = chr(65 + $n % 26).$letra;
        }

        return $letra;
    }
}
