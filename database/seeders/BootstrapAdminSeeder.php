<?php

namespace Database\Seeders;

use App\Models\HistorialRol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class BootstrapAdminSeeder extends Seeder
{
    public function run(): void
    {
        $datos = config('bootstrap-admin');

        if (
            blank($datos['name'])
            && blank($datos['username'])
            && blank($datos['email'])
            && blank($datos['password'])
        ) {
            return;
        }

        $datos = Validator::make($datos, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            'superadmin' => ['required', 'boolean'],
        ])->validate();

        $usuarioExistente = User::where('username', $datos['username'])->first();
        if ($usuarioExistente) {
            $rolesPermitidos = $datos['superadmin']
                ? [User::ROLE_ADMINISTRADOR, User::ROLE_CONSULTA]
                : [User::ROLE_ADMINISTRADOR];

            if (! in_array($usuarioExistente->role, $rolesPermitidos, true)) {
                throw new RuntimeException('The bootstrap username already belongs to a non-administrator.');
            }

            $rolNuevo = $datos['superadmin']
                ? User::ROLE_CONSULTA
                : User::ROLE_ADMINISTRADOR;

            DB::transaction(function () use ($datos, $rolNuevo, $usuarioExistente): void {
                if ($datos['superadmin'] && ! $usuarioExistente->isSuperadmin()) {
                    $usuarioExistente->forceFill(['is_superadmin' => true])->save();
                }

                if ($usuarioExistente->role !== $rolNuevo) {
                    $rolAnterior = $usuarioExistente->role;
                    $usuarioExistente->update(['role' => $rolNuevo]);

                    HistorialRol::create([
                        'usuario_id' => $usuarioExistente->id,
                        'rol_anterior' => $rolAnterior,
                        'rol_nuevo' => $rolNuevo,
                        'registrado_at' => now(),
                    ]);
                }
            });

            return;
        }

        if (User::where('email', $datos['email'])->exists()) {
            throw new RuntimeException('The bootstrap email already belongs to another account.');
        }

        $rol = $datos['superadmin']
            ? User::ROLE_CONSULTA
            : User::ROLE_ADMINISTRADOR;

        DB::transaction(function () use ($datos, $rol): void {
            $usuario = User::create([
                'name' => $datos['name'],
                'username' => $datos['username'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'role' => $rol,
                'is_superadmin' => $datos['superadmin'],
            ]);
            $usuario->forceFill(['email_verified_at' => now()])->save();

            HistorialRol::create([
                'usuario_id' => $usuario->id,
                'rol_anterior' => null,
                'rol_nuevo' => $rol,
                'registrado_at' => now(),
            ]);
        });
    }
}
