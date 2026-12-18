<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $cloacasRows = DB::table('categorias')->where('nombre', 'Cloacas')->get();

        foreach ($cloacasRows as $row) {
            $existsSaneamiento = DB::table('categorias')
                ->where('tenant_id', $row->tenant_id)
                ->where('nombre', 'Saneamiento')
                ->exists();

            if (! $existsSaneamiento) {
                DB::table('categorias')
                    ->where('id', $row->id)
                    ->update(['nombre' => 'Saneamiento', 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        $saneamientoRows = DB::table('categorias')->where('nombre', 'Saneamiento')->get();

        foreach ($saneamientoRows as $row) {
            $existsCloacas = DB::table('categorias')
                ->where('tenant_id', $row->tenant_id)
                ->where('nombre', 'Cloacas')
                ->exists();

            if (! $existsCloacas) {
                DB::table('categorias')
                    ->where('id', $row->id)
                    ->update(['nombre' => 'Cloacas', 'updated_at' => now()]);
            }
        }
    }
};
