<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class HistorialRol extends Model
{
    use BelongsToTenant;

    protected $table = 'historial_roles';

    protected $fillable = [
        'usuario_id',
        'actor_id',
        'rol_anterior',
        'rol_nuevo',
        'registrado_at',
    ];

    protected function casts(): array
    {
        return ['registrado_at' => 'datetime'];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
