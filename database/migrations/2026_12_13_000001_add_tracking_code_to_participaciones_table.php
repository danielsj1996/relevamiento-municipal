<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participaciones', function (Blueprint $table) {
            $table->string('codigo_seguimiento', 32)->nullable()->unique()->after('huella_envio');
        });
    }

    public function down(): void
    {
        Schema::table('participaciones', function (Blueprint $table) {
            $table->dropUnique(['codigo_seguimiento']);
            $table->dropColumn('codigo_seguimiento');
        });
    }
};
