<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacion_estado_configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('estado_id')->unique()->constrained('estados')->cascadeOnDelete();
            $table->boolean('correo_habilitado')->default(true);
            $table->string('asunto', 200);
            $table->text('mensaje');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacion_estado_configuraciones');
    }
};
