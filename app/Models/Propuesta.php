<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Propuesta extends Model
{
    /** @use HasFactory<\Database\Factories\PropuestaFactory> */
    use HasFactory;

    protected $fillable = ['participacion_id', 'descripcion', 'prioridad', 'observaciones'];

    public function participacion() { return $this->belongsTo(Participacion::class); }
}
