<?php

namespace Database\Seeders;

use App\Models\Estado;
use App\Models\NotificacionEstadoConfiguracion;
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
            $estado = Estado::firstOrCreate(
                ['nombre' => $nombre],
                ['orden' => $orden + 1]
            );

            NotificacionEstadoConfiguracion::firstOrCreate(
                ['estado_id' => $estado->id],
                NotificacionEstadoConfiguracion::valoresPorDefecto(),
            );
        }
    }
}
