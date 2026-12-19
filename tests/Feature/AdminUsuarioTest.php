<?php

namespace Tests\Feature;

use App\Models\Municipio;
use App\Models\User;
use Database\Seeders\TerritorioTucumanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_a_user_with_a_role_and_audit_entry(): void
    {
        $this->seed(TerritorioTucumanSeeder::class);
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);
        $municipio = Municipio::where('codigo_oficial', 101)->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/usuarios', [
                'name' => 'Usuario de consulta',
                'username' => 'consulta-prueba',
                'email' => 'consulta@example.com',
                'password' => 'StrongPassword123!',
                'password_confirmation' => 'StrongPassword123!',
                'role' => User::ROLE_CONSULTA,
                'municipio_id' => $municipio->id,
                'confirmar_email' => '1',
            ])
            ->assertRedirect('/admin/usuarios');

        $usuario = User::where('username', 'consulta-prueba')->firstOrFail();
        $this->assertSame(User::ROLE_CONSULTA, $usuario->role);
        $this->assertSame($municipio->id, $usuario->municipio_id);
        $this->assertNotNull($usuario->email_verified_at);
        $this->assertNotSame('StrongPassword123!', $usuario->password);
        $this->assertDatabaseHas('historial_roles', [
            'usuario_id' => $usuario->id,
            'actor_id' => $admin->id,
            'rol_anterior' => null,
            'rol_nuevo' => User::ROLE_CONSULTA,
        ]);
    }

    public function test_role_changes_are_audited_and_an_administrator_cannot_demote_themself(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERADOR]);

        $this->actingAs($admin)
            ->patch('/admin/usuarios/'.$operator->id.'/rol', ['role' => User::ROLE_CONSULTA])
            ->assertRedirect('/admin/usuarios');

        $this->assertDatabaseHas('historial_roles', [
            'usuario_id' => $operator->id,
            'actor_id' => $admin->id,
            'rol_anterior' => User::ROLE_OPERADOR,
            'rol_nuevo' => User::ROLE_CONSULTA,
        ]);

        $this->from('/admin/usuarios')
            ->actingAs($admin)
            ->patch('/admin/usuarios/'.$admin->id.'/rol', ['role' => User::ROLE_OPERADOR])
            ->assertRedirect('/admin/usuarios')
            ->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_ADMINISTRADOR, $admin->fresh()->role);
    }

    public function test_only_administrators_can_manage_user_roles(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERADOR]);
        $otherUser = User::factory()->create(['role' => User::ROLE_CONSULTA]);

        $this->actingAs($operator)
            ->get('/admin/usuarios')
            ->assertForbidden();

        $this->actingAs($operator)
            ->patch('/admin/usuarios/'.$otherUser->id.'/rol', ['role' => User::ROLE_OPERADOR])
            ->assertForbidden();
    }

    public function test_user_management_page_has_a_specific_browser_title(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);

        $this->actingAs($admin)
            ->get('/admin/usuarios')
            ->assertOk()
            ->assertSee('<title>Usuarios y permisos | Relevamiento Vecinal</title>', false);
    }

    public function test_database_seeding_creates_the_bootstrap_administrator_only_once(): void
    {
        config([
            'bootstrap-admin.name' => 'Administrador de despliegue',
            'bootstrap-admin.username' => 'admin-despliegue',
            'bootstrap-admin.email' => 'admin-despliegue@example.com',
            'bootstrap-admin.password' => 'StrongPassword123!',
            'bootstrap-admin.superadmin' => false,
        ]);

        $this->seed();

        $admin = User::where('username', 'admin-despliegue')->firstOrFail();
        $passwordHash = $admin->password;

        config([
            'bootstrap-admin.password' => 'AnotherStrongPassword456!',
            'bootstrap-admin.superadmin' => true,
        ]);
        $this->seed();

        $this->assertSame(User::ROLE_ADMINISTRADOR, $admin->fresh()->role);
        $this->assertSame($passwordHash, $admin->fresh()->password);
        $this->assertTrue($admin->fresh()->isSuperadmin());
        $this->assertDatabaseCount('historial_roles', 1);
    }
}
