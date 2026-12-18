<?php

namespace Tests\Feature;

use App\Models\Estado;
use App\Models\NotificacionEstadoConfiguracion;
use App\Models\Participacion;
use App\Models\User;
use App\Notifications\CambioEstadoParticipacion;
use App\Notifications\NuevaParticipacionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminNotificacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_public_status_emails_and_templates(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);
        $estados = Estado::orderBy('id')->get();
        $configuraciones = [];

        foreach ($estados as $estado) {
            $configuraciones[$estado->id] = [
                'correo_habilitado' => $estado->nombre === 'Finalizado' ? '0' : '1',
                'asunto' => 'Novedad: {{estado_nuevo}}',
                'mensaje' => 'Estado: {{estado_nuevo}}. Seguimiento: {{url_seguimiento}}',
            ];
        }

        $this->actingAs($admin)
            ->get('/admin/notificaciones/configuracion')
            ->assertOk()
            ->assertSee('Preferencias de correo por estado')
            ->assertSee('{{estado_nuevo}}');

        $this->actingAs($admin)
            ->patch('/admin/notificaciones/configuracion', ['estados' => $configuraciones])
            ->assertRedirect('/admin/notificaciones/configuracion');

        $finalizado = $estados->firstWhere('nombre', 'Finalizado');
        $this->assertDatabaseHas('notificacion_estado_configuraciones', [
            'estado_id' => $finalizado->id,
            'correo_habilitado' => false,
            'asunto' => 'Novedad: {{estado_nuevo}}',
        ]);
    }

    public function test_disabled_status_does_not_send_public_email_and_enabled_template_is_used(): void
    {
        $this->seed();
        $finalizado = Estado::where('nombre', 'Finalizado')->firstOrFail();
        $recibido = Estado::where('nombre', 'Recibido')->firstOrFail();

        NotificacionEstadoConfiguracion::updateOrCreate(
            ['estado_id' => $finalizado->id],
            [
                'correo_habilitado' => false,
                'asunto' => 'Novedad',
                'mensaje' => 'Estado: {{estado_nuevo}}',
            ],
        );
        NotificacionEstadoConfiguracion::updateOrCreate(
            ['estado_id' => $recibido->id],
            [
                'correo_habilitado' => true,
                'asunto' => 'Novedad: {{estado_nuevo}}',
                'mensaje' => 'Estado: {{estado_anterior}} → {{estado_nuevo}}',
            ],
        );

        $participacion = new Participacion([
            'codigo_seguimiento' => 'ABC123DEF456',
        ]);
        $destinatario = User::factory()->make();
        $disabledEmail = new CambioEstadoParticipacion($participacion, 'En análisis', $finalizado);
        $enabledEmail = new CambioEstadoParticipacion($participacion, 'En análisis', $recibido);

        $this->assertSame([], $disabledEmail->via($destinatario));
        $this->assertSame(['mail'], $enabledEmail->via($destinatario));
        $mail = $enabledEmail->toMail($destinatario);
        $this->assertSame('Novedad: Recibido', $mail->subject);
        $this->assertContains('Estado: En análisis → Recibido', $mail->introLines);
    }

    public function test_users_can_only_read_their_own_notifications(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);
        $otherUser = User::factory()->create(['role' => User::ROLE_OPERADOR]);
        $ownNotification = $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => NuevaParticipacionNotification::class,
            'data' => ['mensaje' => 'Nueva participación recibida.'],
        ]);
        $otherNotification = $otherUser->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => NuevaParticipacionNotification::class,
            'data' => ['mensaje' => 'Notificación privada de otro usuario.'],
        ]);

        $this->actingAs($admin)
            ->get('/admin/notificaciones')
            ->assertOk()
            ->assertSee('Nueva participación recibida.')
            ->assertDontSee('Notificación privada de otro usuario.');

        $this->actingAs($admin)
            ->patch('/admin/notificaciones/'.$ownNotification->id.'/leer')
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch('/admin/notificaciones/'.$otherNotification->id.'/leer')
            ->assertNotFound();

        $this->assertNotNull($ownNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_only_administrators_can_change_notification_settings(): void
    {
        $this->seed();
        $operator = User::factory()->create(['role' => User::ROLE_OPERADOR]);

        $this->actingAs($operator)
            ->get('/admin/notificaciones/configuracion')
            ->assertForbidden();
    }
}
