@props(['reporte', 'limite' => null])

@php
    $filas = $limite ? array_slice($reporte['filas'], 0, $limite) : $reporte['filas'];
    $columnas = $reporte['columnas'];
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="text-xs text-zinc-500">
            <tr class="border-b border-zinc-100 dark:border-zinc-800">
                @foreach ($columnas as $columna)
                    <th class="px-3 py-2 font-medium {{ $columna['n'] ? 'text-right' : '' }}">{{ $columna['t'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr class="border-t border-zinc-100 first:border-t-0 dark:border-zinc-800">
                    @foreach ($fila as $i => $celda)
                        <td class="px-3 py-2 {{ $columnas[$i]['n'] ? 'text-right tabular-nums' : '' }} {{ $i === 0 ? 'font-medium' : '' }}">{{ $celda }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columnas) }}" class="px-3 py-8 text-center text-zinc-500">No hay datos para los filtros seleccionados.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($reporte['pie'])
            <tfoot>
                <tr class="border-t-2 border-zinc-900 font-semibold dark:border-white">
                    @foreach ($reporte['pie'] as $i => $celda)
                        <td class="px-3 py-2 {{ isset($columnas[$i]) && $columnas[$i]['n'] ? 'text-right tabular-nums' : '' }}"
                            @if (count($reporte['pie']) === 1) colspan="{{ count($columnas) }}" @endif>{{ $celda }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</div>

@if ($limite && count($reporte['filas']) > $limite)
    <p class="mt-2 text-xs text-zinc-500">Mostrando {{ $limite }} de {{ count($reporte['filas']) }}. El archivo exportado incluye todos los registros.</p>
@endif
