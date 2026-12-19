<?php

namespace Tests\Feature;

use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserMunicipalityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_an_available_municipality_when_creating_a_user(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);
        $municipio = Municipio::where('codigo_oficial', 101)->firstOrFail();

        $this->actingAs($admin)->post(route('admin.usuarios.store'), [
            'name' => 'Usuario de prueba',
            'username' => 'usuario-municipal',
            'email' => 'usuario-municipal@example.test',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
            'role' => User::ROLE_OPERADOR,
            'municipio_id' => $municipio->id,
            'confirmar_email' => '1',
        ])->assertRedirect(route('admin.usuarios.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'usuario-municipal',
            'municipio_id' => $municipio->id,
        ]);
    }

    public function test_admin_cannot_assign_a_municipality_not_enabled_for_their_tenant(): void
    {
        $this->seed();
        $initialTenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $otherTenant = Tenant::create([
            'name' => 'Otra organización',
            'slug' => 'otra-organizacion',
        ]);
        $municipio = Municipio::create([
            'codigo_oficial' => 999,
            'nombre' => 'Municipio sin acceso',
        ]);

        $context = app(TenantContext::class);
        $context->set($otherTenant);
        Localidad::create([
            'municipio_id' => $municipio->id,
            'codigo_postal' => 4001,
            'nombre' => 'Localidad privada',
        ]);
        $context->set($initialTenant);

        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);

        $this->actingAs($admin)->from(route('admin.usuarios.index'))
            ->post(route('admin.usuarios.store'), [
                'name' => 'Usuario de prueba',
                'username' => 'usuario-sin-acceso',
                'email' => 'usuario-sin-acceso@example.test',
                'password' => 'StrongPassword123!',
                'password_confirmation' => 'StrongPassword123!',
                'role' => User::ROLE_OPERADOR,
                'municipio_id' => $municipio->id,
                'confirmar_email' => '1',
            ])
            ->assertRedirect(route('admin.usuarios.index'))
            ->assertSessionHasErrors('municipio_id');
    }

    public function test_superadmin_can_change_a_users_municipality_in_another_tenant(): void
    {
        $this->seed();
        $initialTenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $otherTenant = Tenant::create([
            'name' => 'Otra organización',
            'slug' => 'otra-organizacion',
        ]);
        $municipio = Municipio::where('codigo_oficial', 101)->firstOrFail();
        $superadmin = User::factory()->create(['is_superadmin' => true]);

        $context = app(TenantContext::class);
        $context->set($otherTenant);
        $user = User::factory()->create([
            'name' => 'Usuario de otra organización',
            'municipio_id' => null,
        ]);
        $context->set($initialTenant);

        $this->actingAs($superadmin)
            ->patch(route('superadmin.tenants.users.municipio', [$otherTenant, $user->id]), [
                'municipio_id' => $municipio->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'tenant_id' => $otherTenant->id,
            'municipio_id' => $municipio->id,
        ]);
    }

    public function test_superadmin_can_open_the_organization_delete_action_from_the_list(): void
    {
        $this->seed();
        $superadmin = User::factory()->create(['is_superadmin' => true]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.tenants.index'))
            ->assertOk()
            ->assertSee('Eliminar organización');
    }

    public function test_superadmin_can_manage_territory_and_user_municipality_from_an_organization(): void
    {
        $this->seed();
        $tenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $superadmin = User::factory()->create(['is_superadmin' => true]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Habilitar todas las localidades')
            ->assertSee('Municipio de')
            ->assertSee('Superusuario · Administrador');
    }
}
