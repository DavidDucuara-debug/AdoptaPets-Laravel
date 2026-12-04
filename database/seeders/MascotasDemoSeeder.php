<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Agrega mascotas de demostración (las del boceto) para que el catálogo público se vea completo.
 * Es idempotente: si una mascota con ese nombre ya existe, no la duplica.
 */
class MascotasDemoSeeder extends Seeder
{
    public function run(): void
    {
        $fundacion = DB::table('fundacion')->value('id_fundacion');

        $mascotas = [
            [
                'nombre' => 'Leo', 'especie' => 'Perro', 'raza' => 'Criollo', 'sexo' => 'Macho',
                'nacimiento' => now()->subYears(5)->subMonths(2), 'tamano' => 'Mediano', 'color' => 'Café con blanco', 'peso' => 18.50,
                'titulo' => 'Leo, perro adulto',
                'descripcion' => 'Buen compañero, tranquilo y juguetón. Busca un hogar con rutinas claras.',
            ],
            [
                'nombre' => 'Nala', 'especie' => 'Gato', 'raza' => 'Criollo', 'sexo' => 'Hembra',
                'nacimiento' => now()->subMonths(8), 'tamano' => 'Pequeño', 'color' => 'Naranja', 'peso' => 3.20,
                'titulo' => 'Nala, gatita joven',
                'descripcion' => 'Energía moderada y muy sociable. Lista para un hogar con niños.',
            ],
            [
                'nombre' => 'Milo', 'especie' => 'Perro', 'raza' => 'Mestizo', 'sexo' => 'Macho',
                'nacimiento' => now()->subMonths(6), 'tamano' => 'Pequeño', 'color' => 'Negro', 'peso' => 6.80,
                'titulo' => 'Milo, cachorro juguetón',
                'descripcion' => 'Pequeño, activo y muy curioso. Necesita tiempo para jugar y pasear.',
            ],
            [
                'nombre' => 'Oliver', 'especie' => 'Gato', 'raza' => 'Europeo', 'sexo' => 'Macho',
                'nacimiento' => now()->subYears(2), 'tamano' => 'Mediano', 'color' => 'Gris', 'peso' => 4.60,
                'titulo' => 'Oliver, gato tranquilo',
                'descripcion' => 'Independiente y afectuoso. Disfruta de las siestas al sol.',
            ],
            [
                'nombre' => 'Canela', 'especie' => 'Perro', 'raza' => 'Labrador', 'sexo' => 'Hembra',
                'nacimiento' => now()->subYears(9), 'tamano' => 'Grande', 'color' => 'Dorado', 'peso' => 27.00,
                'titulo' => 'Canela, perrita senior',
                'descripcion' => 'Noble y amorosa. Busca un hogar para sus años dorados.',
            ],
        ];

        foreach ($mascotas as $m) {
            if (DB::table('mascota')->where('nombre', $m['nombre'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($m, $fundacion) {
                $idMascota = DB::table('mascota')->insertGetId([
                    'nombre' => $m['nombre'],
                    'especie' => $m['especie'],
                    'raza' => $m['raza'],
                    'edad' => $m['nacimiento']->age,
                    'sexo' => $m['sexo'],
                    'fecha_nacimiento' => $m['nacimiento']->toDateString(),
                    'tamano' => $m['tamano'],
                    'color' => $m['color'],
                    'peso' => $m['peso'],
                    'estado_salud' => 'Bueno',
                    'esterilizado' => 1,
                    'fecha_rescate' => now()->subMonths(3)->toDateString(),
                    'estado' => 'Disponible',
                    'id_fundacion' => $fundacion,
                ]);

                DB::table('publicacion')->insert([
                    'titulo' => $m['titulo'],
                    'descripcion' => $m['descripcion'],
                    'fecha_publicacion' => now(),
                    'estado' => 'Activa',
                    'id_mascota' => $idMascota,
                ]);
            });
        }
    }
}
