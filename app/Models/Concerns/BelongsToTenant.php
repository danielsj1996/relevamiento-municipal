<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use LogicException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            if (
                app()->runningInConsole()
                && ! Schema::hasColumn($builder->getModel()->getTable(), 'tenant_id')
            ) {
                return;
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('tenant_id'),
                app(TenantContext::class)->tenantId(),
            );
        });

        static::creating(function (Model $model): void {
            $tenantId = app(TenantContext::class)->tenantId();
            $assignedTenantId = $model->getAttribute('tenant_id');

            if ($assignedTenantId !== null && (int) $assignedTenantId !== $tenantId) {
                throw new LogicException('A record cannot be created for a different tenant.');
            }

            $model->setAttribute('tenant_id', $tenantId);
        });

        static::updating(function (Model $model): void {
            if ((int) $model->getOriginal('tenant_id') !== app(TenantContext::class)->tenantId()) {
                throw new LogicException('A record cannot be updated outside its tenant.');
            }

            if ((int) $model->getAttribute('tenant_id') !== (int) $model->getOriginal('tenant_id')) {
                throw new LogicException('A record cannot be moved to a different tenant.');
            }
        });

        static::deleting(function (Model $model): void {
            if ((int) $model->getOriginal('tenant_id') !== app(TenantContext::class)->tenantId()) {
                throw new LogicException('A record cannot be deleted outside its tenant.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
