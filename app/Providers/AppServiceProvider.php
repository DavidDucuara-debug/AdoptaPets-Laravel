<?php

namespace App\Providers;

use App\Auth\UsuarioUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('usuario', function ($app, array $config) {
            return new UsuarioUserProvider($app['hash'], $config['model']);
        });

        // Un token de la API solo es válido mientras la cuenta siga activa.
        Sanctum::authenticateAccessTokensUsing(
            fn ($accessToken, bool $esValido) => $esValido && $accessToken->tokenable?->estaActivo()
        );
    }
}
