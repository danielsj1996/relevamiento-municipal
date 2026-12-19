<?php

namespace Database\Seeders;

use App\Models\Municipio;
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

            $municipioInicialId = $municipios[106] ?? null;
            if ($municipioInicialId === null) {
                throw new RuntimeException('The initial municipality for the default tenant is missing.');
            }

            $tenantId = DB::table('tenants')
                ->where('slug', 'banda-del-rio-sali')
                ->value('id');

            if ($tenantId === null) {
                return;
            }

            DB::table('tenants')
                ->where('id', $tenantId)
                ->whereNull('municipio_id')
                ->update(['municipio_id' => $municipioInicialId]);

            DB::table('users')
                ->where('tenant_id', $tenantId)
                ->whereNull('municipio_id')
                ->where('is_superadmin', false)
                ->update(['municipio_id' => $municipioInicialId]);

            $localidadesDeOtrosMunicipios = DB::table('tenant_localidades')
                ->join('localidades', 'localidades.id', '=', 'tenant_localidades.localidad_id')
                ->where('tenant_localidades.tenant_id', $tenantId)
                ->whereNotNull('localidades.municipio_id')
                ->where('localidades.municipio_id', '<>', $municipioInicialId)
                ->pluck('tenant_localidades.localidad_id');
            $localidadesConParticipaciones = DB::table('participaciones')
                ->where('tenant_id', $tenantId)
                ->whereIn('localidad_id', $localidadesDeOtrosMunicipios)
                ->distinct()
                ->pluck('localidad_id');
            $localidadesParaDesvincular = $localidadesDeOtrosMunicipios
                ->diff($localidadesConParticipaciones);

            foreach ($localidadesParaDesvincular->chunk(500) as $lote) {
                DB::table('tenant_localidades')
                    ->where('tenant_id', $tenantId)
                    ->whereIn('localidad_id', $lote)
                    ->delete();
            }

            $localidadIds = DB::table('localidades')
                ->where('municipio_id', $municipioInicialId)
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
