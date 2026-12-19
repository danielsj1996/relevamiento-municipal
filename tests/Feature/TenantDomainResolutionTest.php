<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveTenant;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TenantDomainResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_legacy_host_resolves_the_default_tenant_and_clears_context_after_response(): void
    {
        Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        $middleware = $this->app->make(ResolveTenant::class);
        $request = Request::create('http://localhost/');
        $response = $middleware->handle($request, function (Request $request) {
            $tenant = $this->app->make(TenantContext::class)->tenant();
            $this->assertSame('banda-del-rio-sali', $tenant?->slug);
            $this->assertSame($tenant, $request->attributes->get('tenant'));

            return response('resolved');
        });

        $this->assertSame('resolved', $response->getContent());
        $this->assertNull($this->app->make(TenantContext::class)->tenant());
    }

    public function test_unknown_hosts_cannot_access_the_application(): void
    {
        $this->get('http://desconocido.example.test/')
            ->assertNotFound();
    }

    public function test_render_domain_resolves_the_default_tenant(): void
    {
        $this->get('https://relevamiento-municipal.onrender.com/')
            ->assertOk();
    }

    public function test_unverified_tenant_domains_are_not_resolved(): void
    {
        $tenant = Tenant::where('slug', 'banda-del-rio-sali')->firstOrFail();
        TenantDomain::create([
            'tenant_id' => $tenant->id,
            'host' => 'pendiente.example.test',
            'is_primary' => false,
        ]);

        $this->get('http://pendiente.example.test/')
            ->assertNotFound();
    }
}
