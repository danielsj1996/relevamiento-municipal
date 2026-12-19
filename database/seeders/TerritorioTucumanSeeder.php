<?php

namespace Database\Seeders;

use App\Models\Municipio;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TerritorioTucumanSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('data/territorio-tucuman.json');
        $datos = json_decode(file_get_contents($ruta), true, flags: JSON_THROW_ON_ERROR);

        if (! isset($datos['municipios'], $datos['localidades'])) {
            throw new RuntimeException('El catálogo territorial oficial está incompleto.');
        }

        DB::transaction(function () use ($datos): void {
            $municipios = [];

            foreach ($datos['municipios'] as $fila) {
                $municipio = Municipio::updateOrCreate(
                    ['codigo_oficial' => $fila['codigo_oficial']],
                    ['nombre' => $fila['nombre']],
                );
                $municipios[$fila['codigo_oficial']] = $municipio->id;
            }

            $localidades = [];

            foreach ($datos['localidades'] as $fila) {
                $codigoMunicipio = $fila['codigo_municipio'];
                $codigoPostal = $fila['codigo_postal'];

                if (
                    ! isset($municipios[$codigoMunicipio])
                    || $codigoPostal < 4000
                    || $codigoPostal > 5157
                    || trim($fila['nombre']) === ''
                ) {
                    throw new RuntimeException('El catálogo territorial contiene una localidad inválida.');
                }

                $localidades[] = [
                    'municipio_id' => $municipios[$codigoMunicipio],
                    'codigo_postal' => $codigoPostal,
                    'nombre' => $fila['nombre'],
                    'activa' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($localidades, 500) as $lote) {
                DB::table('localidades')->upsert(
                    $lote,
                    ['municipio_id', 'codigo_postal', 'nombre'],
                    ['activa', 'updated_at'],
                );
            }

            $tenantId = app(TenantContext::class)->tenantId();
            $localidadIds = DB::table('localidades')
                ->whereIn('municipio_id', array_values($municipios))
                ->whereNotNull('codigo_postal')
                ->pluck('id');

            foreach ($localidadIds->chunk(500) as $lote) {
                DB::table('tenant_localidades')->insertOrIgnore(
                    $lote->map(fn (int $localidadId): array => [
                        'tenant_id' => $tenantId,
                        'localidad_id' => $localidadId,
                    ])->all(),
                );
            }
        });
    }
}
