<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-950">
        <div class="flex min-h-svh flex-col items-center justify-center gap-8 p-6 md:p-10">
            <a href="{{ route('home') }}" class="flex items-center gap-2" wire:navigate>
                <x-app-logo-icon class="size-8 text-zinc-900 dark:text-white" />
                <span class="text-lg font-semibold tracking-wide text-zinc-900 dark:text-white">ADOPTAPETS</span>
            </a>

            <div class="w-full max-w-sm rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>

            <a href="{{ route('home') }}" wire:navigate class="text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white">Volver al sitio</a>
        </div>
        @fluxScripts
    </body>
</html>
