<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SystemTenantResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_requires_explicit_force_and_leaves_existing_organizations_untouched(): void
    {
        $this->seed();

        $this->artisan('app:reset-tenant-environment')
            ->assertExitCode(1);

        $this->assertDatabaseHas('tenants', ['slug' => 'banda-del-rio-sali']);
        $this->assertDatabaseMissing('tenants', ['slug' => 'superadmin-system']);
    }

    public function test_reset_preserves_render_access_and_creates_a_hidden_superadmin_tenant(): void
    {
        $this->seed();
        $oldTenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $oldUser = $this->seedUser($oldTenant);

        config([
            'app.url' => 'https://relevamiento-municipal.onrender.com',
            'bootstrap-admin' => [
                'name' => 'Nuevo Superusuario',
                'username' => 'nuevo-super',
                'email' => 'nuevo-super@example.test',
                'password' => 'StrongPassword123!',
                'superadmin' => true,
            ],
        ]);

        $this->artisan('app:reset-tenant-environment', ['--force' => true])
            ->assertExitCode(0);

        $systemTenant = Tenant::withoutGlobalScopes()->where('is_system', true)->firstOrFail();
        $this->assertTrue($systemTenant->active);
        $this->assertNull($systemTenant->municipio_id);
        $this->assertDatabaseMissing('tenants', ['id' => $oldTenant->id]);
        $this->assertDatabaseMissing('users', ['id' => $oldUser->id]);
        $this->assertDatabaseHas('tenant_domains', [
            'tenant_id' => $systemTenant->id,
            'host' => 'relevamiento-municipal.onrender.com',
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'tenant_id' => $systemTenant->id,
            'username' => 'nuevo-super',
            'role' => 'consulta',
            'is_superadmin' => true,
        ]);
        $this->assertSame(1, Tenant::query()->count());
        $this->assertSame(0, DB::table('categorias')->count());
        $this->assertSame(0, DB::table('participaciones')->count());
        $this->assertSame(0, DB::table('barrios')->count());
        $this->assertSame(0, DB::table('localidades')->whereNull('municipio_id')->count());
        $this->assertGreaterThan(0, DB::table('localidades')->whereNotNull('municipio_id')->count());

        $this->get('https://relevamiento-municipal.onrender.com/login')->assertOk();

        $superadmin = User::withoutGlobalScopes()->where('username', 'nuevo-super')->firstOrFail();
        $this->actingAs($superadmin)
            ->get('https://relevamiento-municipal.onrender.com/superadmin/organizaciones')
            ->assertOk()
            ->assertDontSee('Administración del sistema');
    }

    private function seedUser(Tenant $tenant): User
    {
        $context = app(TenantContext::class);
        $context->set($tenant);

        try {
            return User::factory()->create();
        } finally {
            $context->clear();
        }
    }
}
