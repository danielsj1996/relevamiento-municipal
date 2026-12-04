<?php

namespace Tests\Feature;

use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\DatoContacto;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_exports_require_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/reportes/excel')->assertRedirect('/login');
        $this->get('/admin/reportes/pdf')->assertRedirect('/login');
    }

    public function test_public_statistics_are_aggregated_and_exclude_personal_data(): void
    {
        $participacion = $this->createParticipation();
        $participacion->datosContacto()->create([
            'nombre_apellido' => 'Dato confidencial',
            'email' => 'privado@example.com',
        ]);

        $response = $this->get('/estadisticas');

        $response->assertOk()
            ->assertSee('participaciones voluntarias')
            ->assertSee('Alumbrado público')
            ->assertSee('new window.Chart', false)
            ->assertDontSee('privado@example.com')
            ->assertDontSee('Dato confidencial')
            ->assertDontSee('-26.83746');
    }

    public function test_dashboard_filters_metrics_and_exports_reports_without_contact_data(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $participacion = $this->createParticipation();
        $participacion->datosContacto()->create([
            'nombre_apellido' => 'Dato confidencial',
            'email' => 'privado@example.com',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard?categoria_id='.$participacion->categoria_id)
            ->assertOk()
            ->assertSee('Dashboard de participación')
            ->assertSee('Problemáticas por categoría')
            ->assertSee('new window.Chart', false)
            ->assertSee('Alumbrado público')
            ->assertDontSee('privado@example.com');

        $csv = $this->actingAs($admin)->get('/admin/reportes/excel');
        $csv->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        ob_start();
        $csv->sendContent();
        $csvContent = ob_get_clean();
        $this->assertStringContainsString('Alumbrado público', $csvContent);
        $this->assertStringNotContainsString('privado@example.com', $csvContent);

        $pdf = $this->actingAs($admin)->get('/admin/reportes/pdf');
        $pdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());
    }

    public function test_neighborhood_filters_must_match_the_selected_locality(): void
    {
        $participacion = $this->createParticipation();
        $otraLocalidad = Localidad::create(['nombre' => 'Otra localidad', 'activa' => true]);
        $otroBarrio = Barrio::create([
            'localidad_id' => $otraLocalidad->id,
            'nombre' => 'Otro barrio',
            'activo' => true,
        ]);
        $admin = User::factory()->create();

        $this->get('/estadisticas?localidad_id='.$participacion->localidad_id.'&barrio_id='.$otroBarrio->id)
            ->assertRedirect()
            ->assertSessionHasErrors('barrio_id');

        $this->actingAs($admin)
            ->get('/dashboard?localidad_id='.$participacion->localidad_id.'&barrio_id='.$otroBarrio->id)
            ->assertRedirect()
            ->assertSessionHasErrors('barrio_id');

        $this->actingAs($admin)
            ->get('/admin/participaciones?localidad_id='.$participacion->localidad_id.'&barrio_id='.$otroBarrio->id)
            ->assertRedirect()
            ->assertSessionHasErrors('barrio_id');

        $this->get('/estadisticas?localidad_id='.$participacion->localidad_id.'&barrio_id='.$participacion->barrio_id)
            ->assertOk()
            ->assertSee('data-neighborhood-filter="barrio_id"', false)
            ->assertSee('data-localidad-id="'.$participacion->localidad_id.'"', false);
    }

    private function createParticipation(): Participacion
    {
        $this->seed();

        $localidad = Localidad::create(['nombre' => 'Localidad reportes', 'activa' => true]);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio reportes',
            'activo' => true,
        ]);
        $categoria = Categoria::where('nombre', 'Alumbrado público')->firstOrFail();
        $estado = Estado::where('nombre', 'Recibido')->firstOrFail();

        $participacion = Participacion::create([
            'modalidad' => 'problematica_y_propuesta',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $categoria->id,
            'estado_id' => $estado->id,
            'latitud' => '-26.83746',
            'longitud' => '-65.16073',
            'recibida_at' => now(),
        ]);

        $participacion->problematica()->create([
            'titulo' => 'Alumbrado insuficiente',
            'descripcion' => 'Falta de iluminación en el sector.',
        ]);
        $participacion->propuesta()->create([
            'descripcion' => 'Reparar luminarias.',
            'prioridad' => 'alta',
        ]);

        return $participacion;
    }
}
