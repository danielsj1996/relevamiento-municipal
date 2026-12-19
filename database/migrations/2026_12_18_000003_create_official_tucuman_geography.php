<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipios', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('codigo_oficial')->unique();
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::table('localidades', function (Blueprint $table): void {
            $table->dropUnique('localidades_nombre_unique');
            $table->foreignId('municipio_id')
                ->nullable()
                ->after('id')
                ->constrained('municipios')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('codigo_postal')->nullable()->after('municipio_id');
            $table->unique(
                ['municipio_id', 'codigo_postal', 'nombre'],
                'localidades_municipio_postal_nombre_unique',
            );
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('municipio_id')
                ->nullable()
                ->after('tenant_id')
                ->constrained('municipios')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('municipio_id');
        });

        Schema::table('localidades', function (Blueprint $table): void {
            $table->dropUnique('localidades_municipio_postal_nombre_unique');
            $table->dropConstrainedForeignId('municipio_id');
            $table->dropColumn('codigo_postal');
            $table->unique('nombre');
        });

        Schema::dropIfExists('municipios');
    }
};
