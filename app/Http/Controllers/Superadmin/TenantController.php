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
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::query()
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
            'localidades' => Localidad::withoutGlobalScopes()
                ->where('activa', true)
                ->orderBy('nombre')
                ->get(),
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
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:tenants,slug'],
            'host' => ['required', 'string', 'max:255', 'unique:tenant_domains,host'],
            'public_name' => ['required', 'string', 'max:255'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'localidad_ids' => ['nullable', 'array'],
            'localidad_ids.*' => ['integer', Rule::exists('localidades', 'id')],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_municipio_id' => ['required', 'integer', Rule::exists('municipios', 'id')],
            'admin_username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $previousTenant = $context->tenant();

        $tenant = DB::transaction(function () use ($datos, $context, $previousTenant): Tenant {
            $tenant = Tenant::create([
                'name' => $datos['name'],
                'slug' => Str::lower($datos['slug']),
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

            if (! empty($datos['localidad_ids'])) {
                $tenant->localidades()->sync($datos['localidad_ids']);
            }

            $context->set($tenant);

            try {
                $this->seedTenantDefaults();

                $admin = User::create([
                    'name' => $datos['admin_name'],
                    'username' => $datos['admin_username'],
                    'email' => $datos['admin_email'],
                    'password' => $datos['admin_password'],
                    'role' => User::ROLE_ADMINISTRADOR,
                    'municipio_id' => $datos['admin_municipio_id'],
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
        $tenant->load(['domains', 'settings']);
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
                ->orderBy('nombre')
                ->get(),
            'municipios' => Municipio::with(['localidades' => fn ($query) => $query
                ->withoutGlobalScopes()
                ->where('activa', true)
                ->orderBy('nombre')])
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
        $datos = $request->validate([
            'municipio_id' => ['required', 'integer', Rule::exists('municipios', 'id')],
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

    public function toggle(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['active' => ! $tenant->active]);

        return back()->with(
            'tenant_actualizado',
            $tenant->active ? 'La organización fue habilitada.' : 'La organización fue suspendida.'
        );
    }

    public function destroy(Tenant $tenant, TenantContext $context): RedirectResponse
    {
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
        $datos = $request->validate([
            'localidad_ids' => ['nullable', 'array'],
            'localidad_ids.*' => ['integer', Rule::exists('localidades', 'id')],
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
}
