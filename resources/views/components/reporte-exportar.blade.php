@props(['tipo', 'filtros' => []])

<div class="flex gap-2">
    <flux:button size="sm" icon="arrow-down-tray" :href="route('reportes.exportar', ['tipo' => $tipo, 'formato' => 'pdf'] + $filtros)">PDF</flux:button>
    <flux:button size="sm" icon="arrow-down-tray" :href="route('reportes.exportar', ['tipo' => $tipo, 'formato' => 'xlsx'] + $filtros)">Excel</flux:button>
</div>
