<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\AdjuntoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Adjunto extends Model
{
    /** @use HasFactory<AdjuntoFactory> */
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'participacion_id', 'nombre_original', 'ruta', 'mime_type', 'tamano', 'hash_archivo',
    ];

    protected function casts(): array
    {
        return ['tamano' => 'integer'];
    }

    public function participacion()
    {
        return $this->belongsTo(Participacion::class);
    }
}
