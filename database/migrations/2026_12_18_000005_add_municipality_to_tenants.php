<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->foreignId('municipio_id')
                ->nullable()
                ->after('slug')
                ->constrained('municipios')
                ->restrictOnDelete();
        });

        $defaultTenantId = DB::table('tenants')
            ->where('slug', 'banda-del-rio-sali')
            ->value('id');
        $bandaDelRioSaliId = DB::table('municipios')
            ->where('codigo_oficial', 106)
            ->value('id');

        if ($defaultTenantId !== null && $bandaDelRioSaliId !== null) {
            DB::table('tenants')
                ->where('id', $defaultTenantId)
                ->update(['municipio_id' => $bandaDelRioSaliId]);

            DB::table('users')
                ->where('tenant_id', $defaultTenantId)
                ->whereNull('municipio_id')
                ->where('is_superadmin', false)
                ->update(['municipio_id' => $bandaDelRioSaliId]);
        }

        foreach (DB::table('tenants')->whereNull('municipio_id')->pluck('id') as $tenantId) {
            $municipioId = DB::table('users')
                ->where('tenant_id', $tenantId)
                ->where('role', 'administrador')
                ->whereNotNull('municipio_id')
                ->orderBy('id')
                ->value('municipio_id');

            if ($municipioId !== null) {
                DB::table('tenants')
                    ->where('id', $tenantId)
                    ->update(['municipio_id' => $municipioId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('municipio_id');
        });
    }
};
