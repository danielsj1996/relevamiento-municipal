<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\HistorialRol;
use App\Models\Localidad;
use App\Models\Municipio;
use App\Models\NotificacionEstadoConfiguracion;
use App\Models\Participacion;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::query()
            ->where('is_system', false)
            ->with(['domains', 'settings'])
            ->orderByDesc('id')
            ->get()
            ->map(function (Tenant $tenant): Tenant {
                $tenant->setAttribute(
                    'users_count',
                    User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count()
                );
                $tenant->setAttribute(
                    'participaciones_count',
                    Participacion::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count()
                );

                return $tenant;
            });

        return view('superadmin.tenants.index', [
            'tenants' => $tenants,
        ]);
    }

    public function create(): View
    {
        return view('superadmin.tenants.create', [
            'municipios' => Municipio::with(['localidades' => fn ($query) => $query
                ->withoutGlobalScopes()
                ->where('activa', true)
                ->orderBy('nombre')])
                ->orderBy('nombre')
                ->get(),
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $municipioIds = Municipio::query()
            ->whereHas('localidades', fn ($query) => $query
                ->withoutGlobalScopes()
                ->where('activa', true))
            ->pluck('id')
            ->all();

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:tenants,slug'],
            'host' => ['required', 'string', 'max:255', 'unique:tenant_domains,host'],
            'public_name' => ['required', 'string', 'max:255'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'municipio_id' => ['required', 'integer', Rule::in($municipioIds)],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $localidadIds = Localidad::withoutGlobalScopes()
            ->where('municipio_id', $datos['municipio_id'])
            ->where('activa', true)
            ->pluck('id');

        if ($localidadIds->isEmpty()) {
            throw ValidationException::withMessages([
                'municipio_id' => 'El municipio seleccionado no tiene localidades oficiales habilitadas.',
            ]);
        }

        $previousTenant = $context->tenant();

        $tenant = DB::transaction(function () use ($datos, $context, $previousTenant, $localidadIds): Tenant {
            $tenant = Tenant::create([
                'name' => $datos['name'],
                'slug' => Str::lower($datos['slug']),
                'municipio_id' => $datos['municipio_id'],
                'active' => true,
            ]);

            $tenant->settings()->create([
                'public_name' => $datos['public_name'],
                'institution_name' => $datos['institution_name'] ?? $datos['name'],
                'primary_color' => '#174b65',
                'secondary_color' => '#28a6a6',
            ]);

            $tenant->domains()->create([
                'host' => mb_strtolower(trim($datos['host'])),
                'is_primary' => true,
                'verified_at' => now(),
            ]);

            $tenant->localidades()->sync($localidadIds);

            $context->set($tenant);

            try {
                $this->seedTenantDefaults();

                $admin = User::create([
                    'name' => $datos['admin_name'],
                    'username' => $datos['admin_username'],
                    'email' => $datos['admin_email'],
                    'password' => $datos['admin_password'],
                    'role' => User::ROLE_ADMINISTRADOR,
                    'municipio_id' => $datos['municipio_id'],
                ]);
                $admin->forceFill(['email_verified_at' => now()])->save();

                HistorialRol::create([
                    'usuario_id' => $admin->id,
                    'rol_anterior' => null,
                    'rol_nuevo' => User::ROLE_ADMINISTRADOR,
                    'registrado_at' => now(),
                ]);
            } finally {
                if ($previousTenant) {
                    $context->set($previousTenant);
                } else {
                    $context->clear();
                }
            }

            return $tenant;
        });

        return redirect()
            ->route('superadmin.tenants.show', $tenant)
            ->with('tenant_actualizado', 'La organización fue creada con su dominio, catálogos iniciales y usuario Administrador.');
    }

    public function show(Tenant $tenant): View
    {
        $this->ensureManageableTenant($tenant);

        $tenant->load(['domains', 'settings', 'municipio']);
        $tenant->setRelation(
            'localidades',
            Localidad::withoutGlobalScopes()
                ->whereHas('tenants', fn ($query) => $query->whereKey($tenant->id))
                ->get(),
        );

        return view('superadmin.tenants.show', [
            'tenant' => $tenant,
            'usuarios' => User::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->with('municipio')
                ->orderBy('name')
                ->get(),
            'participacionesCount' => Participacion::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->count(),
            'todasLocalidades' => Localidad::withoutGlobalScopes()
                ->where('activa', true)
                ->where(function ($query) use ($tenant): void {
                    if ($tenant->municipio_id !== null) {
                        $query->where('municipio_id', $tenant->municipio_id)
                            ->orWhereNull('municipio_id');
                    }
                })
                ->orderBy('nombre')
                ->get(),
            'municipios' => Municipio::with(['localidades' => fn ($query) => $query
                ->withoutGlobalScopes()
                ->where('activa', true)
                ->orderBy('nombre')])
                ->whereKey($tenant->municipio_id)
                ->orderBy('nombre')
                ->get(),
        ]);
    }

    public function updateUserMunicipio(
        Request $request,
        Tenant $tenant,
        int $userId,
        TenantContext $context,
    ): RedirectResponse {
        $this->ensureManageableTenant($tenant);

        $datos = $request->validate([
            'municipio_id' => $tenant->municipio_id === null
                ? ['required', 'integer', Rule::exists('municipios', 'id')]
                : ['required', 'integer', Rule::in([$tenant->municipio_id])],
        ]);

        $previousTenant = $context->tenant();
        $context->set($tenant);

        try {
            $user = User::query()->findOrFail($userId);
            $user->update(['municipio_id' => $datos['municipio_id']]);
        } finally {
            if ($previousTenant) {
                $context->set($previousTenant);
            } else {
                $context->clear();
            }
        }

        return back()->with('tenant_actualizado', 'El municipio del usuario fue actualizado.');
    }

    public function destroyUser(
        Request $request,
        Tenant $tenant,
        int $userId,
        TenantContext $context,
    ): RedirectResponse {
        $this->ensureManageableTenant($tenant);

        $previousTenant = $context->tenant();
        $context->set($tenant);

        try {
            DB::transaction(function () use ($request, $tenant, $userId): void {
                $user = User::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->lockForUpdate()
                    ->findOrFail($userId);

                if ($request->user()->is($user)) {
                    throw ValidationException::withMessages([
                        'usuario' => 'No podés eliminar la cuenta con la que estás operando.',
                    ]);
                }

                if (
                    $user->hasRole(User::ROLE_ADMINISTRADOR)
                    && User::withoutGlobalScopes()
                        ->where('tenant_id', $tenant->id)
                        ->where('role', User::ROLE_ADMINISTRADOR)
                        ->where('id', '<>', $user->id)
                        ->lockForUpdate()
                        ->count() === 0
                ) {
                    throw ValidationException::withMessages([
                        'usuario' => 'No podés eliminar el último Administrador de la organización.',
                    ]);
                }

                if (
                    $user->isSuperadmin()
                    && User::withoutGlobalScopes()
                        ->where('is_superadmin', true)
                        ->where('id', '<>', $user->id)
                        ->lockForUpdate()
                        ->count() === 0
                ) {
                    throw ValidationException::withMessages([
                        'usuario' => 'No podés eliminar el último Superusuario.',
                    ]);
                }

                $user->notifications()->delete();
                $user->delete();
            });
        } finally {
            if ($previousTenant) {
                $context->set($previousTenant);
            } else {
                $context->clear();
            }
        }

        return redirect()
            ->route('superadmin.tenants.show', $tenant)
            ->with('tenant_actualizado', 'La cuenta y sus notificaciones fueron eliminadas.');
    }

    public function toggle(Tenant $tenant): RedirectResponse
    {
        $this->ensureManageableTenant($tenant);

        if ($tenant->active && $tenant->id === app(TenantContext::class)->tenantId()) {
            return back()->withErrors([
                'tenant' => 'No podés suspender la organización que mantiene activo este dominio.',
            ]);
        }

        $tenant->update(['active' => ! $tenant->active]);

        return back()->with(
            'tenant_actualizado',
            $tenant->active ? 'La organización fue habilitada.' : 'La organización fue suspendida.'
        );
    }

    public function destroy(Tenant $tenant, TenantContext $context): RedirectResponse
    {
        $this->ensureManageableTenant($tenant);

        if ($tenant->id === $context->tenantId()) {
            return back()->withErrors([
                'tenant' => 'No podés eliminar la organización desde la que estás operando actualmente.',
            ]);
        }

        DB::transaction(function () use ($tenant): void {
            Participacion::withoutGlobalScopes()->where('tenant_id', $tenant->id)->delete();
            Categoria::withoutGlobalScopes()->where('tenant_id', $tenant->id)->delete();
            Estado::withoutGlobalScopes()->where('tenant_id', $tenant->id)->delete();
            HistorialRol::withoutGlobalScopes()->where('tenant_id', $tenant->id)->delete();
            User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->delete();
            $tenant->localidades()->detach();
            $tenant->delete();
        });

        return redirect()
            ->route('superadmin.tenants.index')
            ->with('tenant_actualizado', 'La organización y todos sus registros fueron eliminados.');
    }

    public function storeDomain(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->ensureManageableTenant($tenant);

        $datos = $request->validate([
            'host' => ['required', 'string', 'max:255', 'unique:tenant_domains,host'],
        ]);

        TenantDomain::create([
            'tenant_id' => $tenant->id,
            'host' => mb_strtolower(trim($datos['host'])),
            'is_primary' => false,
            'verified_at' => now(),
        ]);

        return back()->with('tenant_actualizado', 'El dominio fue agregado a la organización.');
    }

    public function syncLocalidades(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->ensureManageableTenant($tenant);

        $localidadIds = Localidad::withoutGlobalScopes()
            ->where('activa', true)
            ->where(function ($query) use ($tenant): void {
                if ($tenant->municipio_id !== null) {
                    $query->where('municipio_id', $tenant->municipio_id)
                        ->orWhereNull('municipio_id');
                }
            })
            ->pluck('id')
            ->all();

        $datos = $request->validate([
            'localidad_ids' => ['nullable', 'array'],
            'localidad_ids.*' => ['integer', Rule::in($localidadIds)],
        ]);

        $tenant->localidades()->sync($datos['localidad_ids'] ?? []);

        return back()->with('tenant_actualizado', 'Las localidades habilitadas fueron actualizadas.');
    }

    private function seedTenantDefaults(): void
    {
        $estados = [
            'Recibido', 'En análisis', 'Derivado',
            'En seguimiento', 'Finalizado', 'Desestimado',
        ];

        foreach ($estados as $orden => $nombre) {
            $estado = Estado::firstOrCreate(
                ['nombre' => $nombre],
                ['orden' => $orden + 1]
            );

            NotificacionEstadoConfiguracion::firstOrCreate(
                ['estado_id' => $estado->id],
                NotificacionEstadoConfiguracion::valoresPorDefecto(),
            );
        }

        $categorias = [
            'Alumbrado público', 'Baches y mantenimiento vial',
            'Recolección de residuos', 'Agua potable', 'Saneamiento',
            'Inundaciones y desagües', 'Transporte público', 'Seguridad y prevención',
            'Salud', 'Educación', 'Espacios verdes', 'Arbolado público',
            'Limpieza urbana', 'Obras públicas', 'Empleo', 'Otros',
        ];

        foreach ($categorias as $nombre) {
            Categoria::firstOrCreate(['nombre' => $nombre], ['activa' => true]);
        }
    }

    private function ensureManageableTenant(Tenant $tenant): void
    {
        abort_if($tenant->is_system, 404);
    }
}
