<?php

use App\Http\Controllers\ReporteController;
use App\Models\Mascota;
use App\Models\Solicitud;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Sitio público: portada, catálogo y ficha de cada mascota disponible.
Volt::route('/', 'publico.inicio')->name('home');

Volt::route('mascotas-disponibles', 'publico.catalogo')->name('catalogo');

Volt::route('mascotas-disponibles/{id}', 'publico.mascota')
    ->whereNumber('id')
    ->name('catalogo.show');

Volt::route('dashboard', 'dashboard')
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');

    // Módulo de mascotas (CRUD). "crear" va antes que {id} para no confundirse con él.
    Volt::route('mascotas', 'mascotas.index')
        ->can('viewAny', Mascota::class)
        ->name('mascotas.index');

    Volt::route('mascotas/crear', 'mascotas.form')
        ->can('create', Mascota::class)
        ->name('mascotas.create');

    Volt::route('mascotas/{id}', 'mascotas.show')
        ->whereNumber('id')
        ->can('viewAny', Mascota::class)
        ->name('mascotas.show');

    Volt::route('mascotas/{id}/editar', 'mascotas.form')
        ->whereNumber('id')
        ->can('create', Mascota::class)
        ->name('mascotas.edit');

    // Módulo de solicitudes de adopción (CRUD + seguimiento del proceso).
    Volt::route('solicitudes', 'solicitudes.index')
        ->can('viewAny', Solicitud::class)
        ->name('solicitudes.index');

    Volt::route('solicitudes/crear', 'solicitudes.form')
        ->can('create', Solicitud::class)
        ->name('solicitudes.create');

    Volt::route('solicitudes/{id}', 'solicitudes.show')
        ->whereNumber('id')
        ->can('viewAny', Solicitud::class)
        ->name('solicitudes.show');

    Volt::route('solicitudes/{id}/editar', 'solicitudes.form')
        ->whereNumber('id')
        ->can('viewAny', Solicitud::class)
        ->name('solicitudes.edit');

    // Reportes (solo Administrador y Fundación; la regla está en AppServiceProvider).
    Volt::route('reportes', 'reportes.index')
        ->can('ver-reportes')
        ->name('reportes.index');

    Route::get('reportes/exportar/{tipo}/{formato}', [ReporteController::class, 'exportar'])
        ->whereIn('tipo', ['adopciones', 'mascotas', 'solicitudes'])
        ->whereIn('formato', ['pdf', 'xlsx'])
        ->can('ver-reportes')
        ->name('reportes.exportar');
});

require __DIR__.'/auth.php';
