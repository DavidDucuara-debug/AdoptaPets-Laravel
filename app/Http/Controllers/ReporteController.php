<?php

namespace App\Http\Controllers;

use App\Models\Solicitud;
use App\Services\ReporteService;
use App\Support\XlsxWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    /** GET /reportes/exportar/{tipo}/{formato}?desde=&hasta=&estado=  (formato: pdf o xlsx) */
    public function exportar(Request $request, string $tipo, string $formato, ReporteService $servicio)
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'estado' => ['nullable', Rule::in(Solicitud::ESTADOS)],
        ]);

        $reporte = $servicio->generar($tipo, array_filter($filtros));
        $nombre = 'reporte-'.$tipo.'-'.now()->format('Ymd-His');

        if ($formato === 'pdf') {
            return Pdf::loadView('reportes.pdf', ['reporte' => $reporte, 'generado' => now()])
                ->setPaper('a4', 'portrait')
                ->download($nombre.'.pdf');
        }

        $ruta = (new XlsxWriter)->generar($reporte);

        return response()->download($ruta, $nombre.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
