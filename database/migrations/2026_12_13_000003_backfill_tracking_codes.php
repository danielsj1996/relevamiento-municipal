<?php

use App\Models\Participacion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Participacion::query()
            ->whereNull('codigo_seguimiento')
            ->orWhere('codigo_seguimiento', '')
            ->eachById(function (Participacion $participacion): void {
                do {
                    $codigo = Str::upper(Str::random(12));
                } while (Participacion::where('codigo_seguimiento', $codigo)->exists());

                $participacion->update(['codigo_seguimiento' => $codigo]);
            });
    }

    public function down(): void
    {
    }
};
