<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Localidad extends Model
{
    /** @use HasFactory<\Database\Factories\LocalidadFactory> */
    use HasFactory;

    protected $table = 'localidades';

    protected $fillable = ['nombre', 'activa'];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    public function barrios() { return $this->hasMany(Barrio::class); }
    public function participaciones() { return $this->hasMany(Participacion::class); }
}
