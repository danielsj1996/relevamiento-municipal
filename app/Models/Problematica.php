<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Problematica extends Model
{
    /** @use HasFactory<\Database\Factories\ProblematicaFactory> */
    use HasFactory;

    protected $fillable = [
        'participacion_id', 'titulo', 'descripcion', 'antiguedad', 'frecuencia',
        'cantidad_personas_afectadas', 'nivel_urgencia',
    ];

    protected function casts(): array
    {
        return ['cantidad_personas_afectadas' => 'integer'];
    }

    public function participacion() { return $this->belongsTo(Participacion::class); }
}
