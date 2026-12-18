<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\HistorialEstadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialEstado extends Model
{
    /** @use HasFactory<HistorialEstadoFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'historial_estados';

    protected $fillable = [
        'participacion_id', 'estado_id', 'usuario_id', 'observaciones', 'registrado_at',
    ];

    protected function casts(): array
    {
        return ['registrado_at' => 'datetime'];
    }

    public function participacion()
    {
        return $this->belongsTo(Participacion::class);
    }

    public function estado()
    {
        return $this->belongsTo(Estado::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
