<?php

namespace Database\Seeders;

use App\Models\Estado;
use Illuminate\Database\Seeder;

class EstadoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $estados = [
            'Recibido', 'En análisis', 'Derivado',
            'En seguimiento', 'Finalizado', 'Desestimado',
        ];

        foreach ($estados as $orden => $nombre) {
            Estado::updateOrCreate(
                ['nombre' => $nombre],
                ['orden' => $orden + 1]
            );
        }
    }
}
