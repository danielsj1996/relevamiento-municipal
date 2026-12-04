<?php

namespace Tests\Feature;

use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMapaTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_is_restricted_to_authenticated_administrators(): void
    {
        $this->get('/admin/mapa')->assertRedirect('/login');
    }

    public function test_map_shows_aggregated_approximate_locations_without_personal_data(): void
    {
        $this->seed();
        $localidad = Localidad::create(['nombre' => 'Localidad mapa', 'activa' => true]);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio mapa',
            'activo' => true,
        ]);
        $categoria = Categoria::firstOrFail();
        $participacion = Participacion::create([
            'modalidad' => 'problematica',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $categoria->id,
            'estado_id' => Estado::where('nombre', 'Recibido')->firstOrFail()->id,
            'direccion_referencia' => 'Domicilio que no se debe exponer',
            'latitud' => '-26.83746',
            'longitud' => '-65.16073',
            'recibida_at' => now(),
        ]);
        $participacion->problematica()->create([
            'titulo' => 'Problema geolocalizado',
            'descripcion' => 'Descripción interna.',
        ]);
        $participacion->datosContacto()->create([
            'nombre_apellido' => 'Contacto privado',
            'email' => 'privado@example.com',
        ]);
        $segundaParticipacion = Participacion::create([
            'modalidad' => 'problematica',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $categoria->id,
            'estado_id' => Estado::where('nombre', 'Recibido')->firstOrFail()->id,
            'latitud' => '-26.83741',
            'longitud' => '-65.16070',
            'recibida_at' => now(),
        ]);
        $segundaParticipacion->problematica()->create([
            'titulo' => 'Otro problema cercano',
            'descripcion' => 'Descripción interna.',
        ]);

        $this->actingAs(User::factory()->create())
            ->get('/admin/mapa?localidad_id='.$localidad->id.'&barrio_id='.$barrio->id.'&categoria_id='.$categoria->id)
            ->assertOk()
            ->assertSee('"lat":-26.837', false)
            ->assertSee('"lng":-65.161', false)
            ->assertSee('"total":2', false)
            ->assertSee('agrupadas en 1 punto aproximado')
            ->assertDontSee('-26.83746')
            ->assertDontSee('Domicilio que no se debe exponer')
            ->assertDontSee('privado@example.com')
            ->assertDontSee('Contacto privado');
    }
}
