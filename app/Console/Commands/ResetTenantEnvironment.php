<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AdjuntoStorageService;
use App\Support\TenantContext;
use Database\Seeders\BootstrapAdminSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ResetTenantEnvironment extends Command
{
    protected $signature = 'app:reset-tenant-environment {--force : Confirm the permanent deletion of all tenant data}';

    protected $description = 'Delete all tenant organizations and data while preserving the Render domain for a new superadmin';

    public function handle(TenantContext $context, AdjuntoStorageService $adjuntoStorage): int
    {
        if (! $this->option('force')) {
            $this->error('This operation permanently deletes all organizations, users, and participation data. Re-run with --force after taking a database backup.');

            return self::FAILURE;
        }

        if (Tenant::query()->withoutGlobalScopes()->where('is_system', true)->exists()) {
            $this->error('A system tenant already exists; the one-time reset has already been performed.');

            return self::FAILURE;
        }

        $admin = Validator::make(config('bootstrap-admin'), [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            'superadmin' => ['required', 'accepted'],
        ])->validate();

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            $this->error('APP_URL must contain the public Render hostname before resetting the tenant data.');

            return self::FAILURE;
        }

        $adjuntoPaths = [];
        $tenant = DB::transaction(function () use ($context, $host, &$adjuntoPaths): Tenant {
            $now = now();
            $systemTenantId = DB::table('tenants')->insertGetId([
                'name' => 'Administración del sistema',
                'slug' => 'superadmin-system',
                'active' => true,
                'is_system' => true,
                'municipio_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $domain = DB::table('tenant_domains')->where('host', mb_strtolower($host))->first();
            if ($domain) {
                DB::table('tenant_domains')->where('id', $domain->id)->update([
                    'tenant_id' => $systemTenantId,
                    'is_primary' => true,
                    'verified_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('tenant_domains')->insert([
                    'tenant_id' => $systemTenantId,
                    'host' => mb_strtolower($host),
                    'is_primary' => true,
                    'verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $adjuntoPaths = DB::table('adjuntos')->pluck('ruta')->all();
            DB::table('notifications')->where('notifiable_type', User::class)->delete();
            DB::table('historial_roles')->delete();
            DB::table('participaciones')->delete();
            DB::table('categorias')->delete();
            DB::table('estados')->delete();
            DB::table('users')->delete();
            DB::table('tenant_localidades')->delete();
            DB::table('barrios')->delete();
            DB::table('localidades')->whereNull('municipio_id')->delete();
            DB::table('sessions')->delete();
            DB::table('password_reset_tokens')->delete();

            DB::table('tenant_domains')->where('tenant_id', '<>', $systemTenantId)->delete();
            DB::table('tenant_settings')->where('tenant_id', '<>', $systemTenantId)->delete();
            DB::table('tenants')->where('id', '<>', $systemTenantId)->delete();

            DB::table('tenant_settings')->insert([
                'tenant_id' => $systemTenantId,
                'public_name' => config('app.name'),
                'institution_name' => null,
                'primary_color' => '#174b65',
                'secondary_color' => '#28a6a6',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $systemTenant = Tenant::query()->withoutGlobalScopes()->findOrFail($systemTenantId);
            $context->set($systemTenant);

            try {
                app(BootstrapAdminSeeder::class)->run();
            } finally {
                $context->clear();
            }

            return $systemTenant;
        });

        $deleted = $adjuntoPaths === [] || Storage::disk($adjuntoStorage->diskName())->delete($adjuntoPaths);
        if (! $deleted) {
            $this->error('Tenant data was reset, but some stored attachments could not be removed from the configured filesystem disk.');

            return self::FAILURE;
        }

        $this->info('Tenant data reset successfully. The Render domain now resolves to the hidden system tenant.');
        $this->line('New superadmin: '.$admin['username'].' ('.$admin['email'].')');
        $this->line('System tenant ID: '.$tenant->id);

        return self::SUCCESS;
    }
}
