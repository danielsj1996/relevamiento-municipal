<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barrio extends Model
{
    /** @use HasFactory<\Database\Factories\BarrioFactory> */
    use HasFactory;

    protected $fillable = ['localidad_id', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function localidad() { return $this->belongsTo(Localidad::class); }
    public function participaciones() { return $this->hasMany(Participacion::class); }
}
