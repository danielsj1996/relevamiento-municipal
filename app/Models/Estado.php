<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\EstadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Estado extends Model
{
    /** @use HasFactory<EstadoFactory> */
    use BelongsToTenant, HasFactory;

    protected $fillable = ['nombre', 'orden'];

    public function participaciones()
    {
        return $this->hasMany(Participacion::class);
    }

    public function historialEstados()
    {
        return $this->hasMany(HistorialEstado::class);
    }
}
