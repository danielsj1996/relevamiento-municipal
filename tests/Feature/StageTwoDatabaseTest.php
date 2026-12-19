<?php

namespace Tests\Feature;

use App\Models\Adjunto;
use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\DatoContacto;
use App\Models\Estado;
use App\Models\HistorialEstado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\Problematica;
use App\Models\Propuesta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StageTwoDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_stage_two_relations_and_initial_catalogs(): void
    {
        $this->seed();

        $this->assertDatabaseCount('categorias', 16);
        $this->assertDatabaseCount('estados', 6);
        $this->assertDatabaseCount('municipios', 115);
        $this->assertSame(5, DB::table('localidades')->whereNull('codigo_postal')->count());
        $this->assertSame(3109, DB::table('localidades')->whereNotNull('codigo_postal')->count());
        $this->assertSame(0, DB::table('localidades')
            ->whereNotNull('codigo_postal')
            ->where(function ($query): void {
                $query->where('codigo_postal', '<', 4000)->orWhere('codigo_postal', '>', 5157);
            })
            ->count());
        $municipioInicialId = DB::table('municipios')
            ->where('codigo_oficial', 106)
            ->value('id');
        $tenantInicialId = DB::table('tenants')
            ->where('slug', 'banda-del-rio-sali')
            ->value('id');
        $this->assertSame(0, DB::table('tenant_localidades')
            ->join('localidades', 'localidades.id', '=', 'tenant_localidades.localidad_id')
            ->where('tenant_localidades.tenant_id', $tenantInicialId)
            ->whereNotNull('localidades.municipio_id')
            ->where('localidades.municipio_id', '<>', $municipioInicialId)
            ->count());
        $this->assertDatabaseCount('barrios', 17);

        $localidad = Localidad::create(['nombre' => 'Localidad de prueba', 'activa' => true]);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio de prueba',
            'activo' => true,
        ]);
        $categoria = Categoria::firstOrFail();
        $estado = Estado::where('nombre', 'Recibido')->firstOrFail();

        $participacion = Participacion::create([
            'modalidad' => 'problematica_y_propuesta',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $categoria->id,
            'estado_id' => $estado->id,
            'direccion_referencia' => 'Referencia sin domicilio exacto',
            'recibida_at' => now(),
        ]);

        $participacion->problematica()->create([
            'titulo' => 'Problema de prueba',
            'descripcion' => 'Descripción de prueba',
            'nivel_urgencia' => 'media',
        ]);
        $participacion->propuesta()->create([
            'descripcion' => 'Propuesta de prueba',
            'prioridad' => 'media',
        ]);
        $participacion->datosContacto()->create([
            'nombre_apellido' => 'Persona de prueba',
            'email' => 'prueba@example.com',
            'consentimiento_otorgado_at' => now(),
        ]);
        $participacion->adjuntos()->create([
            'nombre_original' => 'foto.jpg',
            'ruta' => 'participaciones/prueba/foto.jpg',
            'mime_type' => 'image/jpeg',
            'tamano' => 1024,
        ]);
        $participacion->historialEstados()->create([
            'estado_id' => $estado->id,
            'registrado_at' => now(),
        ]);

        $participacion->refresh();

        $this->assertInstanceOf(Localidad::class, $participacion->localidad);
        $this->assertInstanceOf(Barrio::class, $participacion->barrio);
        $this->assertInstanceOf(Problematica::class, $participacion->problematica);
        $this->assertInstanceOf(Propuesta::class, $participacion->propuesta);
        $this->assertInstanceOf(DatoContacto::class, $participacion->datosContacto);
        $this->assertInstanceOf(Adjunto::class, $participacion->adjuntos->first());
        $this->assertInstanceOf(HistorialEstado::class, $participacion->historialEstados->first());
    }
}
