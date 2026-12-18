<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\PropuestaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Propuesta extends Model
{
    /** @use HasFactory<PropuestaFactory> */
    use BelongsToTenant, HasFactory;

    protected $fillable = ['participacion_id', 'descripcion', 'prioridad', 'observaciones'];

    public function participacion()
    {
        return $this->belongsTo(Participacion::class);
    }
}
