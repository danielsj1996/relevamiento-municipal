<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('public_name');
            $table->string('institution_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('primary_color', 7)->default('#174b65');
            $table->string('secondary_color', 7)->default('#28a6a6');
            $table->string('cover_image_path')->nullable();
            $table->text('welcome_text')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_domains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('host')->unique();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'is_primary']);
        });

        $now = now();
        $tenantId = DB::table('tenants')->insertGetId([
            'name' => 'Banda del Río Salí',
            'slug' => 'banda-del-rio-sali',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tenant_settings')->insert([
            'tenant_id' => $tenantId,
            'public_name' => 'Relevamiento Vecinal',
            'institution_name' => 'Banda del Río Salí',
            'primary_color' => '#174b65',
            'secondary_color' => '#28a6a6',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (['localhost', '127.0.0.1', 'relevamiento-municipal.onrender.com'] as $index => $host) {
            DB::table('tenant_domains')->insert([
                'tenant_id' => $tenantId,
                'host' => $host,
                'is_primary' => $index === 2,
                'verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_domains');
        Schema::dropIfExists('tenant_settings');
        Schema::dropIfExists('tenants');
    }
};
