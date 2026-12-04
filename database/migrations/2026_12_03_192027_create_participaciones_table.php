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
        Schema::create('participaciones', function (Blueprint $table) {
            $table->id();
            $table->string('modalidad');
            $table->foreignId('localidad_id')->constrained('localidades')->restrictOnDelete();
            $table->foreignId('barrio_id')->nullable()->constrained('barrios')->restrictOnDelete();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->foreignId('estado_id')->nullable()->constrained('estados')->restrictOnDelete();
            $table->string('direccion_referencia')->nullable();
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->text('observaciones_administrativas')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('recibida_at')->useCurrent();
            $table->timestamps();

            $table->index(['recibida_at', 'estado_id']);
            $table->index(['localidad_id', 'barrio_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participaciones');
    }
};
