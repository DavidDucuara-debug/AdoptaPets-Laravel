@props(['url' => null, 'alt' => ''])

{{-- Si la imagen no carga (por ejemplo, las URLs de ejemplo del SQL), queda visible el marcador. --}}
<div {{ $attributes->class('relative shrink-0 overflow-hidden bg-zinc-100 dark:bg-zinc-800') }}>
    <div class="absolute inset-0 flex items-center justify-center text-zinc-400">
        <flux:icon.heart class="size-1/3 min-h-5 min-w-5" />
    </div>

    @if ($url)
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
    @endif
</div>
