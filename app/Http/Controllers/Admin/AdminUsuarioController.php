<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HistorialRol;
use App\Models\Municipio;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUsuarioController extends Controller
{
    public function index(): View
    {
        $municipioId = app(TenantContext::class)->tenant()?->municipio_id;

        return view('admin.usuarios.index', [
            'usuarios' => User::orderBy('name')->get(),
            'roles' => User::ROLE_LABELS,
            'municipios' => Municipio::query()
                ->when($municipioId !== null, fn ($query) => $query->whereKey($municipioId))
                ->whereHas('localidades')
                ->orderBy('nombre')
                ->get(),
            'historial' => HistorialRol::with(['usuario', 'actor'])
                ->latest('registrado_at')
                ->limit(20)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $municipioId = app(TenantContext::class)->tenant()?->municipio_id;
        $municipioIds = Municipio::query()
            ->when($municipioId !== null, fn ($query) => $query->whereKey($municipioId))
            ->whereHas('localidades')
            ->pluck('id')
            ->all();

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
            'municipio_id' => ['required', 'integer', Rule::in($municipioIds)],
            'confirmar_email' => ['required', 'accepted'],
        ]);

        DB::transaction(function () use ($datos, $request): void {
            $usuario = User::create([
                'name' => $datos['name'],
                'username' => $datos['username'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'role' => $datos['role'],
                'municipio_id' => $datos['municipio_id'],
            ]);
            $usuario->forceFill(['email_verified_at' => now()])->save();

            HistorialRol::create([
                'usuario_id' => $usuario->id,
                'actor_id' => $request->user()->id,
                'rol_anterior' => null,
                'rol_nuevo' => $usuario->role,
                'registrado_at' => now(),
            ]);
        });

        return redirect()->route('admin.usuarios.index')->with('usuario_creado', 'La cuenta administrativa fue creada.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $datos = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
        ]);

        if ($request->user()->is($user) && $datos['role'] !== User::ROLE_ADMINISTRADOR) {
            throw ValidationException::withMessages([
                'role' => 'No podés quitarte el rol de Administrador desde tu propia cuenta.',
            ]);
        }

        DB::transaction(function () use ($datos, $request, $user): void {
            $usuario = User::query()->lockForUpdate()->findOrFail($user->id);
            $rolAnterior = $usuario->role;

            if ($rolAnterior === $datos['role']) {
                return;
            }

            if (
                $rolAnterior === User::ROLE_ADMINISTRADOR
                && $datos['role'] !== User::ROLE_ADMINISTRADOR
                && User::where('role', User::ROLE_ADMINISTRADOR)->lockForUpdate()->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'Debe quedar al menos una cuenta Administrador activa.',
                ]);
            }

            $usuario->update(['role' => $datos['role']]);

            HistorialRol::create([
                'usuario_id' => $usuario->id,
                'actor_id' => $request->user()->id,
                'rol_anterior' => $rolAnterior,
                'rol_nuevo' => $usuario->role,
                'registrado_at' => now(),
            ]);
        });

        return redirect()->route('admin.usuarios.index')->with('rol_actualizado', 'El rol fue actualizado.');
    }
}
