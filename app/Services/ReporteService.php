<?php

namespace App\Services;

use App\Models\Solicitud;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Genera los reportes del sistema. Cada reporte es un arreglo con la misma forma
 * para que la pantalla, el PDF y el archivo de Excel (CSV) usen exactamente los mismos datos:
 *
 *   titulo, descripcion, columnas [['t' => texto, 'n' => numérica?]], filas [[…]], pie [...]|null
 */
class ReporteService
{
    public const TIPOS = ['adopciones', 'mascotas', 'solicitudes'];

    /** @param  array{desde?:string, hasta?:string, estado?:string}  $f */
    public function generar(string $tipo, array $f = []): array
    {
        return match ($tipo) {
            'adopciones' => $this->adopciones($f),
            'mascotas' => $this->mascotas(),
            'solicitudes' => $this->solicitudes($f),
        };
    }

    /** Adopciones finalizadas, agrupadas por mes y por especie. */
    private function adopciones(array $f): array
    {
        $registros = DB::table('historial_adopcion AS h')
            ->join('proceso_adopcion AS pa', 'pa.id_proceso', '=', 'h.id_proceso')
            ->join('solicitud_adopcion AS s', 's.id_solicitud', '=', 'pa.id_solicitud')
            ->join('publicacion AS p', 'p.id_publicacion', '=', 's.id_publicacion')
            ->join('mascota AS m', 'm.id_mascota', '=', 'p.id_mascota')
            ->whereNotNull('h.fecha_adopcion')
            ->when($f['desde'] ?? null, fn ($q, $d) => $q->whereDate('h.fecha_adopcion', '>=', $d))
            ->when($f['hasta'] ?? null, fn ($q, $d) => $q->whereDate('h.fecha_adopcion', '<=', $d))
            ->selectRaw("DATE_FORMAT(h.fecha_adopcion, '%Y-%m') AS mes, COUNT(*) AS total, SUM(m.especie = 'Perro') AS perros, SUM(m.especie = 'Gato') AS gatos")
            ->groupByRaw("DATE_FORMAT(h.fecha_adopcion, '%Y-%m')")
            ->orderBy('mes')
            ->get();

        $filas = $registros->map(fn ($r) => [
            ucfirst(Carbon::createFromFormat('!Y-m', $r->mes)->translatedFormat('F Y')),
            (int) $r->total,
            (int) $r->perros,
            (int) $r->gatos,
        ])->all();

        return [
            'titulo' => 'Adopciones por mes',
            'descripcion' => 'Adopciones finalizadas, por mes y especie. '.$this->filtros($f, false),
            'columnas' => [['t' => 'Mes', 'n' => false], ['t' => 'Adopciones', 'n' => true], ['t' => 'Perros', 'n' => true], ['t' => 'Gatos', 'n' => true]],
            'filas' => $filas,
            'pie' => $filas ? ['Total', array_sum(array_column($filas, 1)), array_sum(array_column($filas, 2)), array_sum(array_column($filas, 3))] : null,
        ];
    }

    /** Mascotas registradas, por especie y estado. */
    private function mascotas(): array
    {
        $registros = DB::table('mascota')
            ->selectRaw("COALESCE(especie, 'Sin especie') AS especie, SUM(estado = 'Disponible') AS disponibles, SUM(estado = 'En proceso') AS en_proceso, SUM(estado = 'Adoptado') AS adoptados, COUNT(*) AS total")
            ->groupByRaw("COALESCE(especie, 'Sin especie')")
            ->orderBy('especie')
            ->get();

        $filas = $registros->map(fn ($r) => [
            $r->especie,
            (int) $r->disponibles,
            (int) $r->en_proceso,
            (int) $r->adoptados,
            (int) $r->total,
        ])->all();

        return [
            'titulo' => 'Mascotas por estado y especie',
            'descripcion' => 'Estado actual de todas las mascotas registradas.',
            'columnas' => [['t' => 'Especie', 'n' => false], ['t' => 'Disponibles', 'n' => true], ['t' => 'En proceso', 'n' => true], ['t' => 'Adoptadas', 'n' => true], ['t' => 'Total', 'n' => true]],
            'filas' => $filas,
            'pie' => $filas ? ['Total', array_sum(array_column($filas, 1)), array_sum(array_column($filas, 2)), array_sum(array_column($filas, 3)), array_sum(array_column($filas, 4))] : null,
        ];
    }

    /** Detalle de solicitudes de adopción. */
    private function solicitudes(array $f): array
    {
        $registros = DB::table('solicitud_adopcion AS s')
            ->join('publicacion AS p', 'p.id_publicacion', '=', 's.id_publicacion')
            ->join('mascota AS m', 'm.id_mascota', '=', 'p.id_mascota')
            ->join('persona AS per', 'per.id_persona', '=', 's.id_adoptante')
            ->when($f['desde'] ?? null, fn ($q, $d) => $q->whereDate('s.fecha_solicitud', '>=', $d))
            ->when($f['hasta'] ?? null, fn ($q, $d) => $q->whereDate('s.fecha_solicitud', '<=', $d))
            ->when($f['estado'] ?? null, fn ($q, $e) => $q->where('s.estado', $e))
            ->orderByDesc('s.fecha_solicitud')
            ->select(
                's.id_solicitud',
                's.fecha_solicitud',
                's.estado',
                'm.nombre AS mascota',
                'm.especie',
                DB::raw("CONCAT(per.nombre, ' ', per.apellido) AS adoptante")
            )
            ->get();

        $filas = $registros->map(fn ($r) => [
            (int) $r->id_solicitud,
            Carbon::parse($r->fecha_solicitud)->format('d/m/Y'),
            $r->mascota,
            (string) $r->especie,
            $r->adoptante,
            (string) $r->estado,
        ])->all();

        return [
            'titulo' => 'Solicitudes de adopción',
            'descripcion' => 'Detalle de solicitudes, de la más reciente a la más antigua. '.$this->filtros($f, true),
            'columnas' => [['t' => 'N.º', 'n' => true], ['t' => 'Fecha', 'n' => false], ['t' => 'Mascota', 'n' => false], ['t' => 'Especie', 'n' => false], ['t' => 'Adoptante', 'n' => false], ['t' => 'Estado', 'n' => false]],
            'filas' => $filas,
            'pie' => $filas ? ['Total: '.count($filas).' solicitudes'] : null,
        ];
    }

    /** Texto que describe los filtros aplicados. */
    public function filtros(array $f, bool $conEstado): string
    {
        $partes = [];

        if (! empty($f['desde'])) {
            $partes[] = 'Desde '.Carbon::parse($f['desde'])->format('d/m/Y');
        }

        if (! empty($f['hasta'])) {
            $partes[] = 'Hasta '.Carbon::parse($f['hasta'])->format('d/m/Y');
        }

        if ($conEstado && ! empty($f['estado'])) {
            $partes[] = 'Estado: '.$f['estado'];
        }

        return $partes ? 'Filtros: '.implode(' · ', $partes).'.' : 'Sin filtros: todo el histórico.';
    }

    public static function estados(): array
    {
        return Solicitud::ESTADOS;
    }
}
