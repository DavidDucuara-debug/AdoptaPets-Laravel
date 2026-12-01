<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ReiniciarClaves extends Command
{
    protected $signature = 'usuarios:reiniciar-claves {clave=Adopta123 : Contraseña que tendrán todos los usuarios}';

    protected $description = 'Asigna una contraseña conocida a todos los usuarios (solo para desarrollo y pruebas)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Este comando no se puede ejecutar en producción.');

            return self::FAILURE;
        }

        $clave = (string) $this->argument('clave');

        $total = DB::table('usuario')->update(['contrasena' => Hash::make($clave)]);

        $this->info("Contraseña actualizada en {$total} usuarios: {$clave}");

        return self::SUCCESS;
    }
}
