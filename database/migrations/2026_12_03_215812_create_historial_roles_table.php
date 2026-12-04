<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rol_anterior')->nullable();
            $table->string('rol_nuevo');
            $table->timestamp('registrado_at')->useCurrent();
            $table->timestamps();

            $table->index(['usuario_id', 'registrado_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_roles');
    }
};
