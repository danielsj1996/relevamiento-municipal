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
        Schema::table('participaciones', function (Blueprint $table) {
            $table->string('huella_envio', 64)->nullable()->after('ip_hash');
            $table->index('huella_envio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('participaciones', function (Blueprint $table) {
            $table->dropIndex(['huella_envio']);
            $table->dropColumn('huella_envio');
        });
    }
};
