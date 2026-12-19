<?php

namespace Tests\Feature;

use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUserMunicipalityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_an_available_municipality_when_creating_a_user(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => User::ROLE_ADMINISTRADOR]);
        $municipio = Municipio::where('codigo_oficial', 106)->firstOrFail();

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

    public function test_superadmin_cannot_suspend_the_organization_serving_the_current_domain(): void
    {
        $this->seed();
        $tenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $superadmin = User::factory()->create(['is_superadmin' => true]);

        $this->actingAs($superadmin)
            ->from(route('superadmin.tenants.index'))
            ->patch(route('superadmin.tenants.toggle', $tenant))
            ->assertRedirect(route('superadmin.tenants.index'))
            ->assertSessionHasErrors('tenant');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'active' => true,
        ]);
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

    public function test_superadmin_creates_an_organization_with_all_localities_of_its_municipality(): void
    {
        $this->seed();
        $superadmin = User::factory()->create(['is_superadmin' => true]);
        $municipio = Municipio::where('codigo_oficial', 101)->firstOrFail();

        $this->actingAs($superadmin)
            ->post(route('superadmin.tenants.store'), [
                'name' => 'Organización Trancas',
                'slug' => 'organizacion-trancas',
                'host' => 'trancas.example.test',
                'public_name' => 'Portal Trancas',
                'municipio_id' => $municipio->id,
                'admin_name' => 'Administradora Trancas',
                'admin_username' => 'admin-trancas',
                'admin_email' => 'admin-trancas@example.test',
                'admin_password' => 'StrongPassword123!',
                'admin_password_confirmation' => 'StrongPassword123!',
            ])
            ->assertRedirect();

        $tenant = Tenant::where('slug', 'organizacion-trancas')->firstOrFail();
        $localidadIds = DB::table('localidades')
            ->where('municipio_id', $municipio->id)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertSame($municipio->id, $tenant->municipio_id);
        $this->assertSame(
            $localidadIds,
            DB::table('tenant_localidades')
                ->where('tenant_id', $tenant->id)
                ->whereIn('localidad_id', $localidadIds)
                ->orderBy('localidad_id')
                ->pluck('localidad_id')
                ->all(),
        );
        $this->assertSame(
            count($localidadIds),
            DB::table('tenant_localidades')
                ->where('tenant_id', $tenant->id)
                ->count(),
        );
        $this->assertDatabaseHas('users', [
            'username' => 'admin-trancas',
            'municipio_id' => $municipio->id,
            'tenant_id' => $tenant->id,
        ]);
    }
}
