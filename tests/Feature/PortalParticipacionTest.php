<?php

namespace Tests\Feature;

use App\Models\Adjunto;
use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Participacion;
use Database\Seeders\CategoriaSeeder;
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

    public function test_category_seeder_omits_the_duplicate_streets_category(): void
    {
        $this->seed(CategoriaSeeder::class);

        $this->assertDatabaseMissing('categorias', ['nombre' => 'Calles y pavimentación']);
        $this->assertDatabaseHas('categorias', ['nombre' => 'Baches y mantenimiento vial']);
    }

    public function test_duplicate_category_merge_preserves_and_can_restore_participations(): void
    {
        $this->seed();

        $localidad = Localidad::create(['nombre' => 'Localidad de fusión', 'activa' => true]);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio de fusión',
            'activo' => true,
        ]);
        $removedCategory = Categoria::create(['nombre' => 'Calles y pavimentación', 'activa' => true]);
        $replacementCategory = Categoria::where('nombre', 'Baches y mantenimiento vial')->firstOrFail();
        $estado = Estado::where('nombre', 'Recibido')->firstOrFail();
        $participacion = Participacion::create([
            'modalidad' => 'propuesta',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $removedCategory->id,
            'estado_id' => $estado->id,
            'codigo_seguimiento' => 'MERGE1234567',
            'recibida_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_13_234500_merge_calles_pavimentacion_categoria.php');
        $migration->up();

        $this->assertDatabaseMissing('categorias', ['nombre' => 'Calles y pavimentación']);
        $this->assertDatabaseHas('participaciones', [
            'id' => $participacion->id,
            'categoria_id' => $replacementCategory->id,
        ]);

        $migration->down();

        $restoredCategory = Categoria::where('nombre', 'Calles y pavimentación')->firstOrFail();
        $this->assertDatabaseHas('participaciones', [
            'id' => $participacion->id,
            'categoria_id' => $restoredCategory->id,
        ]);
    }

    public function test_portal_content_is_split_between_home_participation_and_how_it_works(): void
    {
        $localidad = Localidad::create(['nombre' => 'Localidad de tarjetas', 'activa' => true]);
        Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio de tarjetas',
            'activo' => true,
        ]);
        $active = Categoria::create(['nombre' => 'Alumbrado público', 'activa' => true]);
        Categoria::create(['nombre' => 'Categoría archivada', 'activa' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Tu barrio tiene mucho')
            ->assertSee(asset('images/inicio.webp'), false)
            ->assertSee(route('participar'), false)
            ->assertSee('>Inicio</a>', false)
            ->assertSee('>Participar</a>', false)
            ->assertSee(route('como-funciona'), false)
            ->assertDontSee('Identificá y reportá')
            ->assertDontSee('Alumbrado público')
            ->assertDontSee('Categoría archivada');

        $this->get(route('participar', ['categoria_id' => $active->id]))
            ->assertOk()
            ->assertSee('Alumbrado público')
            ->assertSee(asset('images/categories/alumbrado-publico.webp'), false)
            ->assertDontSee('Categoría archivada')
            ->assertSee(route('participar', ['categoria_id' => $active->id]).'#formulario-participacion', false)
            ->assertSee('id="formulario-participacion"', false)
            ->assertSee('value="'.$active->id.'" selected', false);

        $this->get(route('participar'))
            ->assertOk()
            ->assertSee('Contanos qué necesita tu barrio o qué te gustaría mejorar.')
            ->assertSee('Seleccioná una tarjeta para abrir el formulario correspondiente.')
            ->assertDontSee('permanecen separados de la información estadística')
            ->assertDontSee('id="formulario-participacion"', false);

        $this->get('/como-funciona')
            ->assertOk()
            ->assertSee(asset('images/steps/identifica-y-reporta.webp'), false)
            ->assertSee(asset('images/steps/el-equipo-analiza.webp'), false)
            ->assertSee(asset('images/steps/segui-tu-estado.webp'), false)
            ->assertSee('Identificá y reportá')
            ->assertSee('El equipo la analiza')
            ->assertSee('Tu voz suma. Tus datos personales son opcionales.')
            ->assertDontSee('Alumbrado público');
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
        $participacion = Participacion::firstOrFail();
        $this->assertNotEmpty($participacion->codigo_seguimiento);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $participacion->codigo_seguimiento);
        $response->assertSessionHas('codigo_seguimiento', $participacion->codigo_seguimiento);

        $adjunto = Adjunto::firstOrFail();
        Storage::disk('local')->assertExists($adjunto->ruta);
    }

    public function test_tracking_code_opens_the_public_status_page(): void
    {
        $this->seed();

        $localidad = Localidad::create(['nombre' => 'Localidad seguimiento', 'activa' => true]);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio seguimiento',
            'activo' => true,
        ]);
        $participacion = Participacion::create([
            'modalidad' => 'propuesta',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => Categoria::firstOrFail()->id,
            'estado_id' => Estado::where('nombre', 'Recibido')->firstOrFail()->id,
            'codigo_seguimiento' => 'ABC123DEF456',
            'recibida_at' => now(),
        ]);

        $this->get('/seguimiento/ABC123DEF456')
            ->assertOk()
            ->assertSee('Estado actual')
            ->assertSee('Recibido')
            ->assertSee('ABC123DEF456');

        $this->get('/seguimiento')
            ->assertOk()
            ->assertSee('Consultar seguimiento');

        $this->post('/seguimiento', ['codigo_seguimiento' => 'ABC123DEF456'])
            ->assertRedirect('/seguimiento/ABC123DEF456');

        $this->get('/seguimiento/NOEXISTENTE')->assertNotFound();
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

    public function test_public_form_only_offers_localities_from_the_organizations_municipality(): void
    {
        $this->seed();
        $municipioAjeno = Municipio::where('codigo_oficial', 101)->firstOrFail();
        $localidadAjena = Localidad::create([
            'municipio_id' => $municipioAjeno->id,
            'codigo_postal' => 4124,
            'nombre' => 'Localidad de otro municipio',
            'activa' => true,
        ]);
        $barrioAjeno = Barrio::create([
            'localidad_id' => $localidadAjena->id,
            'nombre' => 'Barrio de otro municipio',
            'activo' => true,
        ]);

        $this->get('/participar')
            ->assertOk()
            ->assertDontSee('Localidad de otro municipio');

        $this->from('/participar')->post('/participar', [
            'modalidad' => 'propuesta',
            'localidad_id' => $localidadAjena->id,
            'barrio_id' => $barrioAjeno->id,
            'categoria_id' => Categoria::firstOrFail()->id,
            'descripcion_propuesta' => 'Propuesta en otro municipio.',
            'huella_envio' => hash('sha256', 'foreign-municipality-locality'),
        ])->assertRedirect('/participar')
            ->assertSessionHasErrors('localidad_id');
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
