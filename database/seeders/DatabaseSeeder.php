<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(TerritorioTucumanSeeder::class);

        if (Tenant::query()->withoutGlobalScopes()->where('is_system', true)->exists()) {
            $this->call(BootstrapAdminSeeder::class);

            return;
        }

        $this->call([
            CategoriaSeeder::class,
            EstadoSeeder::class,
            TerritorioSeeder::class,
            BootstrapAdminSeeder::class,
        ]);
    }
}
