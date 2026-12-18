<?php

namespace Tests\Feature;

use App\Models\Barrio;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Localidad;
use App\Models\Participacion;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_models_and_shared_geography_are_scoped_to_the_current_tenant(): void
    {
        $context = app(TenantContext::class);
        $initialTenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $otherTenant = Tenant::create([
            'name' => 'Organización de prueba',
            'slug' => 'organizacion-prueba',
        ]);

        $context->set($initialTenant);
        $initialCategory = Categoria::create(['nombre' => 'Categoría compartida']);
        $initialLocalidad = Localidad::create(['nombre' => 'Localidad inicial']);

        $context->set($otherTenant);
        $otherCategory = Categoria::create(['nombre' => 'Categoría compartida']);
        $otherLocalidad = Localidad::create(['nombre' => 'Localidad de prueba']);

        $this->assertSame($otherTenant->id, $otherCategory->tenant_id);
        $this->assertSame(
            [$otherCategory->id],
            Categoria::where('nombre', 'Categoría compartida')->pluck('id')->all(),
        );
        $this->assertNull(Categoria::find($initialCategory->id));
        $this->assertNull(Localidad::find($initialLocalidad->id));
        $this->assertNotNull(Localidad::find($otherLocalidad->id));
    }

    public function test_public_submission_cannot_use_another_tenants_category(): void
    {
        $context = app(TenantContext::class);
        $initialTenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $otherTenant = Tenant::create([
            'name' => 'Organización de prueba',
            'slug' => 'organizacion-prueba',
        ]);

        $context->set($otherTenant);
        $foreignCategory = Categoria::create(['nombre' => 'Categoría privada']);

        $context->set($initialTenant);
        $localidad = Localidad::create(['nombre' => 'Localidad habilitada']);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio habilitado',
        ]);

        $this->from('/participar')->post('/participar', [
            'modalidad' => 'propuesta',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $foreignCategory->id,
            'descripcion_propuesta' => 'Propuesta de prueba',
            'huella_envio' => hash('sha256', 'foreign-tenant-category'),
        ])->assertRedirect('/participar')
            ->assertSessionHasErrors('categoria_id');

        $this->assertDatabaseCount('participaciones', 0);
    }

    public function test_users_cannot_authenticate_from_another_tenants_host(): void
    {
        $context = app(TenantContext::class);
        $otherTenant = Tenant::create([
            'name' => 'Organización de prueba',
            'slug' => 'organizacion-prueba',
        ]);

        $context->set($otherTenant);
        User::factory()->create([
            'username' => 'usuario-otra-organizacion',
            'email' => 'usuario-otra-organizacion@example.test',
        ]);
        $context->clear();

        $this->post('http://localhost/login', [
            'username' => 'usuario-otra-organizacion',
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_loaded_records_cannot_be_deleted_after_switching_tenant_context(): void
    {
        $context = app(TenantContext::class);
        $initialTenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $otherTenant = Tenant::create([
            'name' => 'Organización de prueba',
            'slug' => 'organizacion-prueba',
        ]);

        $context->set($initialTenant);
        $category = Categoria::create(['nombre' => 'Categoría protegida']);
        $context->set($otherTenant);

        $this->expectException(\LogicException::class);

        $category->delete();
    }

    public function test_database_rejects_cross_tenant_participation_relations(): void
    {
        $context = app(TenantContext::class);
        $initialTenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $otherTenant = Tenant::create([
            'name' => 'Organización de prueba',
            'slug' => 'organizacion-prueba',
        ]);

        $context->set($otherTenant);
        $foreignCategory = Categoria::create(['nombre' => 'Categoría privada']);

        $context->set($initialTenant);
        $localidad = Localidad::create(['nombre' => 'Localidad habilitada']);
        $barrio = Barrio::create([
            'localidad_id' => $localidad->id,
            'nombre' => 'Barrio habilitado',
        ]);

        $this->expectException(QueryException::class);

        Participacion::create([
            'modalidad' => 'propuesta',
            'localidad_id' => $localidad->id,
            'barrio_id' => $barrio->id,
            'categoria_id' => $foreignCategory->id,
            'estado_id' => Estado::create(['nombre' => 'Recibido'])->id,
            'recibida_at' => now(),
        ]);
    }
}
