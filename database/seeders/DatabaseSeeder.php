<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Los datos base vienen de adopcion_mascotas.sql.
     * Aquí se agregan las mascotas de demostración del catálogo público.
     */
    public function run(): void
    {
        $this->call(MascotasDemoSeeder::class);
    }
}
