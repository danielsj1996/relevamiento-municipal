<?php

namespace App\Support;

use App\Models\Tenant;
use LogicException;

class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function tenantId(): int
    {
        if ($this->tenant !== null) {
            return (int) $this->tenant->getKey();
        }

        if (! app()->runningInConsole()) {
            throw new LogicException('A tenant must be resolved before accessing tenant data.');
        }

        $tenantId = Tenant::query()
            ->withoutGlobalScopes()
            ->where('is_system', true)
            ->value('id');

        $tenantId ??= Tenant::query()
            ->withoutGlobalScopes()
            ->where('slug', 'banda-del-rio-sali')
            ->value('id');

        if ($tenantId === null) {
            throw new LogicException('The system tenant or initial tenant has not been configured.');
        }

        return (int) $tenantId;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }
}
