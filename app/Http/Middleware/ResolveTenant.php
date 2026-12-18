<?php

namespace App\Http\Middleware;

use App\Models\TenantDomain;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $domain = TenantDomain::query()
            ->with('tenant')
            ->where('host', mb_strtolower($request->getHost()))
            ->whereNotNull('verified_at')
            ->first();

        abort_unless($domain && $domain->tenant?->active, 404);

        $context = app(TenantContext::class);
        $context->set($domain->tenant);
        $request->attributes->set('tenant', $domain->tenant);

        try {
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
