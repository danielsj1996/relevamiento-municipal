<?php

namespace App\Models;

use App\Support\TenantContext;
use Database\Factories\LocalidadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

class Localidad extends Model
{
    /** @use HasFactory<LocalidadFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope('tenant_localidad', function (Builder $builder): void {
            if (app()->runningInConsole() && ! Schema::hasTable('tenant_localidades')) {
                return;
            }

            $tenantId = app(TenantContext::class)->tenantId();

            $builder->whereHas('tenants', fn (Builder $query) => $query->whereKey($tenantId));
        });

        static::created(function (Localidad $localidad): void {
            if (app()->runningInConsole() && ! Schema::hasTable('tenant_localidades')) {
                return;
            }

            $localidad->tenants()->syncWithoutDetaching([
                app(TenantContext::class)->tenantId(),
            ]);
        });
    }

    protected $table = 'localidades';

    protected $fillable = ['municipio_id', 'codigo_postal', 'nombre', 'activa'];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    public function barrios()
    {
        return $this->hasMany(Barrio::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    public function participaciones()
    {
        return $this->hasMany(Participacion::class);
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_localidades');
    }
}
