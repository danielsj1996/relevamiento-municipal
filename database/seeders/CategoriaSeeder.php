<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categorias = [
            'Alumbrado público', 'Calles y pavimentación',
            'Baches y mantenimiento vial', 'Recolección de residuos',
            'Agua potable', 'Cloacas', 'Inundaciones y desagües',
            'Transporte público', 'Seguridad y prevención', 'Salud',
            'Educación', 'Espacios verdes', 'Arbolado público',
            'Limpieza urbana', 'Obras públicas', 'Empleo', 'Otros',
        ];

        foreach ($categorias as $nombre) {
            Categoria::updateOrCreate(['nombre' => $nombre], ['activa' => true]);
        }
    }
}
