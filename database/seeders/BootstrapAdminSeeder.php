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
            if (! $usuarioExistente->hasRole(User::ROLE_ADMINISTRADOR)) {
                throw new RuntimeException('The bootstrap username already belongs to a non-administrator.');
            }

            if ($datos['superadmin'] && ! $usuarioExistente->isSuperadmin()) {
                $usuarioExistente->forceFill(['is_superadmin' => true])->save();
            }

            return;
        }

        if (User::where('email', $datos['email'])->exists()) {
            throw new RuntimeException('The bootstrap email already belongs to another account.');
        }

        DB::transaction(function () use ($datos): void {
            $usuario = User::create([
                'name' => $datos['name'],
                'username' => $datos['username'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'role' => User::ROLE_ADMINISTRADOR,
                'is_superadmin' => $datos['superadmin'],
            ]);
            $usuario->forceFill(['email_verified_at' => now()])->save();

            HistorialRol::create([
                'usuario_id' => $usuario->id,
                'rol_anterior' => null,
                'rol_nuevo' => User::ROLE_ADMINISTRADOR,
                'registrado_at' => now(),
            ]);
        });
    }
}
