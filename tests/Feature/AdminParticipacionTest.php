<?php

namespace Tests\Feature;

use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\User;
use App\Notifications\CambioEstadoParticipacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminParticipacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_require_authentication(): void
    {
        $this->get('/admin/participaciones')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_can_filter_view_and_change_state(): void
    {
        Notification::fake();
        $this->seed();
        $admin = User::factory()->create();

        $localidad = Localidad::create(['nombre' => 'Localidad administrativa', 'activa' => true]);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio administrativo',
            'activo' => true,
        ]);
        $categoria = Categoria::firstOrFail();
        $recibido = Estado::where('nombre', 'Recibido')->firstOrFail();
        $analisis = Estado::where('nombre', 'En análisis')->firstOrFail();

        $participacion = Participacion::create([
            'modalidad' => 'problematica',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $categoria->id,
            'estado_id' => $recibido->id,
            'direccion_referencia' => 'Referencia administrativa',
            'recibida_at' => now(),
        ]);
        $participacion->problematica()->create([
            'titulo' => 'Problema administrativo de prueba',
            'descripcion' => 'Descripción administrativa',
        ]);
        $participacion->datosContacto()->create([
            'email' => 'vecino@example.com',
            'consentimiento_otorgado_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/participaciones?buscar=administrativo')
            ->assertOk()
            ->assertSee('Problema administrativo de prueba');

        $this->actingAs($admin)
            ->get('/admin/participaciones/'.$participacion->id)
            ->assertOk()
            ->assertSee('Problema administrativo de prueba')
            ->assertSee('Recibido');

        $this->actingAs($admin)
            ->patch('/admin/participaciones/'.$participacion->id.'/estado', [
                'estado_id' => $analisis->id,
                'observaciones' => 'Se inició el análisis.',
            ])
            ->assertRedirect('/admin/participaciones/'.$participacion->id);

        $this->assertDatabaseHas('participaciones', [
            'id' => $participacion->id,
            'estado_id' => $analisis->id,
        ]);
        $this->assertDatabaseHas('historial_estados', [
            'participacion_id' => $participacion->id,
            'estado_id' => $analisis->id,
            'usuario_id' => $admin->id,
            'observaciones' => 'Se inició el análisis.',
        ]);
        Notification::assertSentOnDemand(
            CambioEstadoParticipacion::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'vecino@example.com'
        );
    }
}
