<?php

namespace Tests\Feature;

use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalParticipacionTest extends TestCase
{
        use RefreshDatabase;

        public function test_public_portal_pages_are_available(): void
    {
            $this->get('/')->assertOk();
            $this->get('/proyecto')->assertOk();
            $this->get('/estadisticas')->assertOk();
            $this->get('/como-funciona')->assertOk();
            $this->get('/preguntas-frecuentes')->assertOk();
            $this->get('/participar')->assertOk();
        }

        public function test_public_participation_is_persisted_separately(): void
        {
            Storage::fake('local');
            $this->seed();

            $localidad = Localidad::create(['nombre' => 'Localidad de prueba', 'activa' => true]);
            $barrio = Barrio::create([
                'localidad_id' => $localidad->id,
                'nombre' => 'Barrio de prueba',
                'activo' => true,
            ]);
            $categoria = Categoria::firstOrFail();
            Estado::where('nombre', 'Recibido')->firstOrFail();

            $huella = hash('sha256', 'public-participation-test');

            $response = $this->post('/participar', [
                'modalidad' => 'problematica_y_propuesta',
                'localidad_id' => $localidad->id,
                'barrio_id' => $barrio->id,
                'categoria_id' => $categoria->id,
                'direccion_referencia' => 'Referencia no exacta',
                'latitud' => '-26.83746',
                'longitud' => '-65.16073',
                'titulo' => 'Problema público',
                'descripcion_problematica' => 'Descripción detallada del problema',
                'nivel_urgencia' => 'alta',
                'descripcion_propuesta' => 'Descripción de la solución propuesta',
                'prioridad' => 'alta',
                'nombre_apellido' => 'Persona de prueba',
                'email' => 'persona@example.com',
                'consentimiento_privacidad' => '1',
                'adjuntos' => [
                    UploadedFile::fake()->create('prueba.jpg', 10, 'image/jpeg'),
                ],
                'huella_envio' => $huella,
            ]);

            $response->assertRedirect('/participar');
            $this->assertDatabaseHas('participaciones', [
                'modalidad' => 'problematica_y_propuesta',
                'huella_envio' => $huella,
                'latitud' => '-26.837',
                'longitud' => '-65.161',
            ]);
            $this->assertDatabaseHas('problematicas', ['titulo' => 'Problema público']);
            $this->assertDatabaseHas('propuestas', ['prioridad' => 'alta']);
            $this->assertDatabaseHas('datos_contacto', ['email' => 'persona@example.com']);
            $this->assertDatabaseCount('adjuntos', 1);

            $adjunto = \App\Models\Adjunto::firstOrFail();
            Storage::disk('local')->assertExists($adjunto->ruta);
        }

        public function test_coordinates_must_be_submitted_as_a_pair(): void
        {
            $this->seed();
            $localidad = Localidad::create(['nombre' => 'Localidad mapa', 'activa' => true]);
            $barrio = Barrio::create([
                'localidad_id' => $localidad->id,
                'nombre' => 'Barrio mapa',
                'activo' => true,
            ]);

            $this->from('/participar')->post('/participar', [
                'modalidad' => 'propuesta',
                'localidad_id' => $localidad->id,
                'barrio_id' => $barrio->id,
                'categoria_id' => Categoria::firstOrFail()->id,
                'descripcion_propuesta' => 'Propuesta con coordenada incompleta.',
                'latitud' => '-26.83746',
                'huella_envio' => hash('sha256', 'incomplete-coordinates'),
            ])->assertRedirect('/participar')
                ->assertSessionHasErrors('longitud');
        }

        public function test_barrio_must_belong_to_selected_localidad(): void
        {
            $this->seed();

            $localidadA = Localidad::create(['nombre' => 'Localidad A', 'activa' => true]);
            $localidadB = Localidad::create(['nombre' => 'Localidad B', 'activa' => true]);
            $barrioB = Barrio::create([
                'localidad_id' => $localidadB->id,
                'nombre' => 'Barrio B',
                'activo' => true,
            ]);
            $categoria = Categoria::firstOrFail();

            $response = $this->from('/participar')->post('/participar', [
                'modalidad' => 'propuesta',
                'localidad_id' => $localidadA->id,
                'barrio_id' => $barrioB->id,
                'categoria_id' => $categoria->id,
                'descripcion_propuesta' => 'Una propuesta válida',
                'huella_envio' => hash('sha256', 'mismatched-territory'),
            ]);

            $response->assertRedirect('/participar');
            $response->assertSessionHasErrors('barrio_id');
        }

        public function test_needs_are_saved_with_their_description(): void
        {
            $this->seed();

            $localidad = Localidad::create(['nombre' => 'Localidad necesidad', 'activa' => true]);
            $barrio = Barrio::create([
                'localidad_id' => $localidad->id,
                'nombre' => 'Barrio necesidad',
                'activo' => true,
            ]);

            $response = $this->post('/participar', [
                'modalidad' => 'necesidad',
                'localidad_id' => $localidad->id,
                'barrio_id' => $barrio->id,
                'categoria_id' => Categoria::firstOrFail()->id,
                'titulo' => 'Necesidad de prueba',
                'descripcion_problematica' => 'Descripción de la necesidad.',
                'huella_envio' => hash('sha256', 'need-description-test'),
            ]);

            $response->assertRedirect('/participar');
            $this->assertDatabaseHas('problematicas', [
                'titulo' => 'Necesidad de prueba',
                'descripcion' => 'Descripción de la necesidad.',
            ]);
        }
    }
