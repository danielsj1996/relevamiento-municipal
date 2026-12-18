<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REMOVED_CATEGORY = 'Calles y pavimentación';

    private const REPLACEMENT_CATEGORY = 'Baches y mantenimiento vial';

    private const BACKUP_TABLE = 'categoria_calles_pavimentacion_participaciones_backup';

    public function up(): void
    {
        $removedCategory = DB::table('categorias')
            ->where('nombre', self::REMOVED_CATEGORY)
            ->first();

        if (! $removedCategory) {
            return;
        }

        $replacementCategoryId = DB::table('categorias')
            ->where('nombre', self::REPLACEMENT_CATEGORY)
            ->value('id');

        if (! $replacementCategoryId) {
            throw new RuntimeException('Cannot merge categories: the replacement category does not exist.');
        }

        if (Schema::hasTable(self::BACKUP_TABLE)) {
            if (DB::table(self::BACKUP_TABLE)->exists()) {
                throw new RuntimeException('Cannot merge categories: the participation backup table is not empty.');
            }

            Schema::dropIfExists(self::BACKUP_TABLE);
        }

        Schema::create(self::BACKUP_TABLE, function (Blueprint $table): void {
            $table->unsignedBigInteger('participacion_id')->primary();
        });

        DB::transaction(function () use ($removedCategory, $replacementCategoryId): void {
            $participationIds = DB::table('participaciones')
                ->where('categoria_id', $removedCategory->id)
                ->select('id');

            DB::table(self::BACKUP_TABLE)->insertUsing(['participacion_id'], $participationIds);

            DB::table('participaciones')
                ->where('categoria_id', $removedCategory->id)
                ->update(['categoria_id' => $replacementCategoryId]);

            DB::table('categorias')
                ->where('id', $removedCategory->id)
                ->delete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::BACKUP_TABLE)) {
            return;
        }

        $categoryId = DB::table('categorias')
            ->where('nombre', self::REMOVED_CATEGORY)
            ->value('id');

        if (! $categoryId) {
            $category = [
                'nombre' => self::REMOVED_CATEGORY,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('categorias', 'tenant_id')) {
                $category['tenant_id'] = DB::table('tenants')
                    ->where('slug', 'banda-del-rio-sali')
                    ->value('id');
            }

            $categoryId = DB::table('categorias')->insertGetId($category);
        }

        DB::transaction(function () use ($categoryId): void {
            $participationIds = DB::table(self::BACKUP_TABLE)->select('participacion_id');

            DB::table('participaciones')
                ->whereIn('id', $participationIds)
                ->update(['categoria_id' => $categoryId]);
        });

        Schema::dropIfExists(self::BACKUP_TABLE);
    }
};
