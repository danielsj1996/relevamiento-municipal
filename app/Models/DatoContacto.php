<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\DatoContactoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatoContacto extends Model
{
    /** @use HasFactory<DatoContactoFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'datos_contacto';

    protected $fillable = [
        'participacion_id', 'nombre_apellido', 'telefono', 'email',
        'consentimiento_otorgado_at',
    ];

    protected function casts(): array
    {
        return ['consentimiento_otorgado_at' => 'datetime'];
    }

    public function participacion()
    {
        return $this->belongsTo(Participacion::class);
    }
}
