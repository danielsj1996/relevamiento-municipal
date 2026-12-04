<?php

namespace Tests\Feature;

use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Adjunto;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_process_participations_without_viewing_contact_data(): void
    {
        $participacion = $this->createParticipation();
        $operator = User::factory()->create(['role' => User::ROLE_OPERADOR]);

        $this->actingAs($operator)
            ->get('/admin/participaciones/'.$participacion->id)
            ->assertOk()
            ->assertSee('Problema con contacto')
            ->assertDontSee('persona-privada@example.com')
            ->assertDontSee('Nombre confidencial');

        $this->actingAs($operator)
            ->patch('/admin/participaciones/'.$participacion->id.'/estado', [
                'estado_id' => Estado::where('nombre', 'En análisis')->firstOrFail()->id,
            ])
            ->assertRedirect('/admin/participaciones/'.$participacion->id);

        $this->assertDatabaseHas('participaciones', [
            'id' => $participacion->id,
            'estado_id' => Estado::where('nombre', 'En análisis')->firstOrFail()->id,
        ]);
    }

    public function test_consultation_role_is_limited_to_aggregated_views(): void
    {
        $participacion = $this->createParticipation();
        $consultation = User::factory()->create(['role' => User::ROLE_CONSULTA]);

        $this->actingAs($consultation)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Problema con contacto')
            ->assertDontSee('persona-privada@example.com');

        $this->actingAs($consultation)->get('/admin/mapa')->assertOk();
        $this->actingAs($consultation)->get('/admin/reportes/excel')->assertOk();
        $this->actingAs($consultation)->get('/admin/participaciones')->assertForbidden();
        $this->actingAs($consultation)->get('/admin/participaciones/'.$participacion->id)->assertForbidden();

        Storage::fake('local');
        Storage::disk('local')->put('adjuntos/prueba.pdf', 'contenido');
        $adjunto = Adjunto::create([
            'participacion_id' => $participacion->id,
            'nombre_original' => 'prueba.pdf',
            'ruta' => 'adjuntos/prueba.pdf',
            'mime_type' => 'application/pdf',
            'tamano' => 9,
        ]);
        $this->actingAs($consultation)->get('/admin/adjuntos/'.$adjunto->id.'/descargar')->assertForbidden();
    }

    private function createParticipation(): Participacion
    {
        $this->seed();
        $localidad = Localidad::create(['nombre' => 'Localidad roles', 'activa' => true]);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio roles',
            'activo' => true,
        ]);

        $participacion = Participacion::create([
            'modalidad' => 'problematica',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => Categoria::firstOrFail()->id,
            'estado_id' => Estado::where('nombre', 'Recibido')->firstOrFail()->id,
            'recibida_at' => now(),
        ]);
        $participacion->problematica()->create([
            'titulo' => 'Problema con contacto',
            'descripcion' => 'Descripción de prueba.',
        ]);
        $participacion->datosContacto()->create([
            'nombre_apellido' => 'Nombre confidencial',
            'email' => 'persona-privada@example.com',
        ]);

        return $participacion;
    }
}
