<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ParticipacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Participacion extends Model
{
    /** @use HasFactory<ParticipacionFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'participaciones';

    protected $fillable = [
        'modalidad', 'localidad_id', 'barrio_id', 'categoria_id', 'estado_id',
        'direccion_referencia', 'latitud', 'longitud', 'observaciones_administrativas',
        'ip_hash', 'huella_envio', 'codigo_seguimiento', 'recibida_at',
    ];

    protected function casts(): array
    {
        return [
            'latitud' => 'decimal:7',
            'longitud' => 'decimal:7',
            'recibida_at' => 'datetime',
        ];
    }

    public function localidad()
    {
        return $this->belongsTo(Localidad::class);
    }

    public function barrio()
    {
        return $this->belongsTo(Barrio::class);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function estado()
    {
        return $this->belongsTo(Estado::class);
    }

    public function problematica()
    {
        return $this->hasOne(Problematica::class);
    }

    public function propuesta()
    {
        return $this->hasOne(Propuesta::class);
    }

    public function datosContacto()
    {
        return $this->hasOne(DatoContacto::class);
    }

    public function adjuntos()
    {
        return $this->hasMany(Adjunto::class);
    }

    public function historialEstados()
    {
        return $this->hasMany(HistorialEstado::class);
    }
}
