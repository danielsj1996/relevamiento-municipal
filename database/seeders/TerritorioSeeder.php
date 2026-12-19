<?php

namespace Database\Seeders;

use App\Models\Barrio;
use App\Models\Localidad;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TerritorioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! DB::table('tenants')->where('slug', 'banda-del-rio-sali')->exists()) {
            return;
        }

        $territorios = [
            'La Banda del Río Salí' => [
                'Barrio Aeropuerto',
                'Barrio Santa Clara',
                'Barrio 60 Viviendas II',
                'Barrio 200 Viviendas',
                'Barrio Nuestra Señora del Valle',
                'Barrio El Palomar',
                'Barrio San Antonio',
                'Ingenio Concepción',
                'Centro / Casco Urbano',
            ],
            'Lastenia' => [
                'Villa Lastenia',
                'Ex Ingenio Lastenia',
                'Barrio 4 de Junio',
                'Barrio Santo Cristo',
            ],
            'San Juan' => [
                'Barrio Ingenio San Juan',
            ],
            'Pozo del Alto' => [
                'Zona Pozo del Alto (Única)',
            ],
            'Estación Pacará' => [
                'Estación Pacará',
                'Pacará Pintado',
            ],
        ];

        foreach ($territorios as $nombreLocalidad => $nombresBarrios) {
            $localidad = Localidad::firstOrCreate(
                ['nombre' => $nombreLocalidad],
                ['activa' => true]
            );

            foreach ($nombresBarrios as $nombreBarrio) {
                Barrio::firstOrCreate(
                    [
                        'localidad_id' => $localidad->id,
                        'nombre' => $nombreBarrio,
                    ],
                    ['activo' => true]
                );
            }
        }
    }
}
