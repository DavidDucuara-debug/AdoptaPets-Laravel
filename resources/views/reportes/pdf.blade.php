<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $reporte['titulo'] }}</title>
    <style>
        @page { margin: 32px 36px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #18181b; }
        .marca { font-size: 13px; font-weight: bold; letter-spacing: 1px; color: #18181b; }
        h1 { font-size: 20px; margin: 18px 0 4px; }
        .desc { color: #52525b; margin: 0 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #18181b; color: #fff; text-align: left; padding: 7px 8px; font-size: 10px; }
        td { padding: 6px 8px; border-bottom: 1px solid #e4e4e7; }
        tr:nth-child(even) td { background: #fafafa; }
        .num { text-align: right; }
        tfoot td { font-weight: bold; border-top: 2px solid #18181b; background: #f4f4f5; }
        .vacio { text-align: center; color: #71717a; padding: 24px; }
        .pie { margin-top: 18px; color: #71717a; font-size: 9px; }
    </style>
</head>
<body>
    <div class="marca">ADOPTAPETS</div>
    <h1>{{ $reporte['titulo'] }}</h1>
    <p class="desc">{{ $reporte['descripcion'] }}</p>

    <table>
        <thead>
            <tr>
                @foreach ($reporte['columnas'] as $columna)
                    <th class="{{ $columna['n'] ? 'num' : '' }}">{{ $columna['t'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($reporte['filas'] as $fila)
                <tr>
                    @foreach ($fila as $i => $celda)
                        <td class="{{ $reporte['columnas'][$i]['n'] ? 'num' : '' }}">{{ $celda }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td class="vacio" colspan="{{ count($reporte['columnas']) }}">No hay datos para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
        @if ($reporte['pie'])
            <tfoot>
                <tr>
                    @foreach ($reporte['pie'] as $i => $celda)
                        <td class="{{ isset($reporte['columnas'][$i]) && $reporte['columnas'][$i]['n'] ? 'num' : '' }}"
                            @if (count($reporte['pie']) === 1) colspan="{{ count($reporte['columnas']) }}" @endif>{{ $celda }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>

    <p class="pie">Generado el {{ $generado->translatedFormat('d \d\e F \d\e Y, H:i') }} · ADOPTAPETS</p>
</body>
</html>
