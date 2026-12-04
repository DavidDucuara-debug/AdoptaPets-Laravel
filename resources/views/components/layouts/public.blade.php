<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <header class="sticky top-0 z-30 border-b border-zinc-200 bg-white/90 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/90" x-data="{ abierto: false }">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5">
                <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2">
                    <x-app-logo-icon class="size-7 text-zinc-900 dark:text-white" />
                    <span class="text-[15px] font-semibold tracking-wide">ADOPTAPETS</span>
                </a>

                <nav class="hidden items-center gap-8 text-sm font-medium md:flex">
                    <a href="{{ route('catalogo') }}" wire:navigate class="{{ request()->routeIs('catalogo*') ? 'text-zinc-900 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-white' }}">Mascotas disponibles</a>
                    <a href="{{ route('home') }}#como-funciona" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-white">Cómo funciona</a>
                </nav>

                <div class="hidden items-center gap-2 md:flex">
                    @auth
                        <x-menu-usuario-publico />
                    @else
                        <flux:button :href="route('login')">Iniciar sesión</flux:button>
                        <flux:button variant="primary" :href="route('register')">Registrarse</flux:button>
                    @endauth
                </div>

                <button type="button" class="flex size-10 items-center justify-center rounded-full border border-zinc-300 md:hidden dark:border-zinc-700" x-on:click="abierto = !abierto" x-bind:aria-expanded="abierto" aria-label="Abrir o cerrar el menú">
                    <flux:icon.bars-2 x-show="!abierto" class="size-5" />
                    <flux:icon.x-mark x-show="abierto" x-cloak class="size-5" />
                </button>
            </div>

            <div x-show="abierto" x-cloak class="border-t border-zinc-200 px-5 py-4 md:hidden dark:border-zinc-800">
                <nav class="flex flex-col gap-1 text-sm font-medium">
                    <a href="{{ route('catalogo') }}" wire:navigate class="rounded-lg px-2 py-2.5">Mascotas disponibles</a>
                    <a href="{{ route('home') }}#como-funciona" class="rounded-lg px-2 py-2.5">Cómo funciona</a>
                </nav>
                <div class="mt-3 flex flex-col gap-2">
                    @auth
                        @if (auth()->user()->esPersonal())
                            <flux:button variant="primary" :href="route('dashboard')">Ir al panel</flux:button>
                        @endif
                        @can('viewAny', \App\Models\Solicitud::class)
                            <flux:button :href="route('solicitudes.index')">{{ auth()->user()->esPersonal() ? 'Solicitudes' : 'Mis solicitudes' }}</flux:button>
                        @endcan
                        <flux:button :href="route('settings.profile')">Mi perfil</flux:button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <flux:button type="submit" class="w-full">Cerrar sesión</flux:button>
                        </form>
                    @else
                        <flux:button :href="route('login')">Iniciar sesión</flux:button>
                        <flux:button variant="primary" :href="route('register')">Registrarse</flux:button>
                    @endauth
                </div>
            </div>
        </header>

        <main>
            @if (session('exito') || session('error'))
                <div class="mx-auto max-w-6xl px-5 pt-5">
                    <x-flash />
                </div>
            @endif

            {{ $slot }}
        </main>

        {{-- Franja de cierre y pie de página --}}
        <footer class="bg-zinc-900 text-zinc-300">
            <div class="mx-auto max-w-6xl px-5 py-14">
                <div class="grid gap-10 md:grid-cols-2">
                    <div>
                        <h2 class="max-w-md text-2xl font-semibold leading-snug text-white md:text-3xl">¿Estás listo para recibir a un nuevo compañero?</h2>
                        <p class="mt-3 max-w-md text-sm text-zinc-400">Nuestro equipo te acompaña en cada paso, desde la elección hasta el seguimiento posterior a la adopción.</p>
                        <a href="{{ route('solicitudes.create') }}" class="mt-6 inline-flex h-11 items-center rounded-full bg-white px-6 text-sm font-semibold text-zinc-900 hover:bg-zinc-200">Solicitar adopción</a>
                    </div>

                    <div class="grid grid-cols-2 gap-8 text-sm sm:grid-cols-3">
                        <div>
                            <p class="mb-3 font-semibold text-white">Adopción</p>
                            <ul class="space-y-2">
                                <li><a href="{{ route('catalogo') }}" class="hover:text-white">Mascotas disponibles</a></li>
                                <li><a href="{{ route('home') }}#como-funciona" class="hover:text-white">Cómo funciona</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="mb-3 font-semibold text-white">Tu cuenta</p>
                            <ul class="space-y-2">
                                <li><a href="{{ route('login') }}" class="hover:text-white">Iniciar sesión</a></li>
                                <li><a href="{{ route('register') }}" class="hover:text-white">Registrarse</a></li>
                                <li><a href="{{ route('solicitudes.create') }}" class="hover:text-white">Solicitar adopción</a></li>
                            </ul>
                        </div>
                        <div>
                            <p class="mb-3 font-semibold text-white">Contacto</p>
                            <ul class="space-y-2 text-zinc-400">
                                <li>WhatsApp</li>
                                <li>Correo</li>
                                <li>Redes sociales</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-800 pt-6 text-xs text-zinc-500">
                    <div class="flex items-center gap-2 text-zinc-300">
                        <x-app-logo-icon class="size-5" />
                        <span class="font-semibold tracking-wide">ADOPTAPETS</span>
                        <span class="font-normal text-zinc-500">Una plataforma cálida y confiable para encontrar a tu próximo compañero de vida.</span>
                    </div>
                    <p>© {{ now()->year }} ADOPTAPETS. Todos los derechos reservados.</p>
                </div>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
