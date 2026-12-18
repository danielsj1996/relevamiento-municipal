<?php

namespace App\Models;

use Database\Factories\BarrioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barrio extends Model
{
    /** @use HasFactory<BarrioFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope('tenant_localidad', function (Builder $builder): void {
            $builder->whereHas('localidad');
        });
    }

    protected $fillable = ['localidad_id', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function localidad()
    {
        return $this->belongsTo(Localidad::class);
    }

    public function participaciones()
    {
        return $this->hasMany(Participacion::class);
    }
}
