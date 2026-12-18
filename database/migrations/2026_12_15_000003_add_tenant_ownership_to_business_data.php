<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tenantTables = [
        'users',
        'categorias',
        'estados',
        'participaciones',
        'problematicas',
        'propuestas',
        'datos_contacto',
        'adjuntos',
        'historial_estados',
        'historial_roles',
        'notificacion_estado_configuraciones',
    ];

    public function up(): void
    {
        $tenantId = DB::table('tenants')
            ->where('slug', 'banda-del-rio-sali')
            ->value('id');

        if ($tenantId === null) {
            throw new RuntimeException('The initial tenant must exist before tenant ownership is added.');
        }

        Schema::create('tenant_localidades', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('localidad_id')->constrained('localidades')->restrictOnDelete();
            $table->primary(['tenant_id', 'localidad_id']);
        });

        DB::table('localidades')->orderBy('id')->pluck('id')->each(function ($localidadId) use ($tenantId): void {
            DB::table('tenant_localidades')->insert([
                'tenant_id' => $tenantId,
                'localidad_id' => $localidadId,
            ]);
        });

        foreach ($this->tenantTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('tenant_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('tenants')
                    ->restrictOnDelete();
            });

            DB::table($tableName)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('tenant_id')->nullable(false)->change();
            });
        }

        Schema::table('categorias', function (Blueprint $table): void {
            $table->dropUnique('categorias_nombre_unique');
            $table->unique(['tenant_id', 'nombre'], 'categorias_tenant_nombre_unique');
            $table->unique(['tenant_id', 'id'], 'categorias_tenant_id_id_unique');
        });

        Schema::table('estados', function (Blueprint $table): void {
            $table->dropUnique('estados_nombre_unique');
            $table->unique(['tenant_id', 'nombre'], 'estados_tenant_nombre_unique');
            $table->unique(['tenant_id', 'id'], 'estados_tenant_id_id_unique');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique(['tenant_id', 'id'], 'users_tenant_id_id_unique');
        });

        Schema::table('participaciones', function (Blueprint $table): void {
            $table->unique(['tenant_id', 'id'], 'participaciones_tenant_id_id_unique');
            $table->foreign(['tenant_id', 'localidad_id'], 'participaciones_tenant_localidad_foreign')
                ->references(['tenant_id', 'localidad_id'])
                ->on('tenant_localidades')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'categoria_id'], 'participaciones_tenant_categoria_foreign')
                ->references(['tenant_id', 'id'])
                ->on('categorias')
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'estado_id'], 'participaciones_tenant_estado_foreign')
                ->references(['tenant_id', 'id'])
                ->on('estados')
                ->restrictOnDelete();
        });

        Schema::table('barrios', function (Blueprint $table): void {
            $table->unique(['id', 'localidad_id'], 'barrios_id_localidad_id_unique');
        });

        Schema::table('participaciones', function (Blueprint $table): void {
            $table->foreign(['barrio_id', 'localidad_id'], 'participaciones_barrio_localidad_foreign')
                ->references(['id', 'localidad_id'])
                ->on('barrios')
                ->restrictOnDelete();
        });

        foreach (['problematicas', 'propuestas', 'datos_contacto', 'adjuntos', 'historial_estados'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->foreign(['tenant_id', 'participacion_id'], $tableName.'_tenant_participacion_foreign')
                    ->references(['tenant_id', 'id'])
                    ->on('participaciones')
                    ->cascadeOnDelete();
            });
        }

        Schema::table('historial_estados', function (Blueprint $table): void {
            $table->foreign(['tenant_id', 'estado_id'], 'historial_estados_tenant_estado_foreign')
                ->references(['tenant_id', 'id'])
                ->on('estados')
                ->restrictOnDelete();
        });

        Schema::table('notificacion_estado_configuraciones', function (Blueprint $table): void {
            $table->foreign(['tenant_id', 'estado_id'], 'notificacion_estado_configuraciones_tenant_estado_foreign')
                ->references(['tenant_id', 'id'])
                ->on('estados')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notificacion_estado_configuraciones', function (Blueprint $table): void {
            $table->dropForeign('notificacion_estado_configuraciones_tenant_estado_foreign');
        });

        Schema::table('historial_estados', function (Blueprint $table): void {
            $table->dropForeign('historial_estados_tenant_estado_foreign');
        });

        foreach (['problematicas', 'propuestas', 'datos_contacto', 'adjuntos', 'historial_estados'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropForeign($tableName.'_tenant_participacion_foreign');
            });
        }

        Schema::table('participaciones', function (Blueprint $table): void {
            $table->dropForeign('participaciones_barrio_localidad_foreign');
            $table->dropForeign('participaciones_tenant_estado_foreign');
            $table->dropForeign('participaciones_tenant_categoria_foreign');
            $table->dropForeign('participaciones_tenant_localidad_foreign');
            $table->dropUnique('participaciones_tenant_id_id_unique');
        });

        Schema::table('barrios', function (Blueprint $table): void {
            $table->dropUnique('barrios_id_localidad_id_unique');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_tenant_id_id_unique');
        });

        Schema::table('estados', function (Blueprint $table): void {
            $table->dropUnique('estados_tenant_id_id_unique');
            $table->dropUnique('estados_tenant_nombre_unique');
            $table->unique('nombre');
        });

        Schema::table('categorias', function (Blueprint $table): void {
            $table->dropUnique('categorias_tenant_id_id_unique');
            $table->dropUnique('categorias_tenant_nombre_unique');
            $table->unique('nombre');
        });

        foreach (array_reverse($this->tenantTables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('tenant_id');
            });
        }

        Schema::dropIfExists('tenant_localidades');
    }
};
