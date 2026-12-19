<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Municipio extends Model
{
    protected $fillable = ['codigo_oficial', 'nombre'];

    public function localidades(): HasMany
    {
        return $this->hasMany(Localidad::class);
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
