<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Estado extends Model
{
    /** @use HasFactory<\Database\Factories\EstadoFactory> */
    use HasFactory;

    protected $fillable = ['nombre', 'orden'];

    public function participaciones() { return $this->hasMany(Participacion::class); }
    public function historialEstados() { return $this->hasMany(HistorialEstado::class); }
}
