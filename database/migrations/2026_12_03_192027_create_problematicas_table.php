<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('problematicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participacion_id')->unique()->constrained('participaciones')->cascadeOnDelete();
            $table->string('titulo');
            $table->text('descripcion');
            $table->string('antiguedad')->nullable();
            $table->string('frecuencia')->nullable();
            $table->unsignedInteger('cantidad_personas_afectadas')->nullable();
            $table->string('nivel_urgencia')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('problematicas');
    }
};
