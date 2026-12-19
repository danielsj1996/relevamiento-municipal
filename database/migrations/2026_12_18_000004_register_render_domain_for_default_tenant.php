<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tenantId = DB::table('tenants')
            ->where('slug', 'banda-del-rio-sali')
            ->value('id');

        if ($tenantId === null) {
            throw new RuntimeException('The initial tenant must exist before its Render domain is registered.');
        }

        $now = now();

        DB::table('tenant_domains')->upsert(
            [[
                'tenant_id' => $tenantId,
                'host' => 'relevamiento-municipal.onrender.com',
                'is_primary' => true,
                'verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['host'],
            ['tenant_id', 'is_primary', 'verified_at', 'updated_at'],
        );
    }

    public function down(): void {}
};
