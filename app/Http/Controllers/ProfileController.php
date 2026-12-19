<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $eliminado = DB::transaction(function () use ($user): bool {
            if ($user->hasRole(User::ROLE_ADMINISTRADOR)) {
                $administradores = User::where('role', User::ROLE_ADMINISTRADOR)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id']);

                if ($administradores->count() <= 1) {
                    return false;
                }
            }

            if ($user->isSuperadmin()) {
                $superadmins = User::withoutGlobalScopes()
                    ->where('is_superadmin', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id']);

                if ($superadmins->count() <= 1) {
                    return false;
                }
            }

            Auth::logout();
            $user->delete();

            return true;
        });

        if (! $eliminado) {
            return Redirect::back()->withErrors([
                'password' => $user->isSuperadmin()
                    ? 'No se puede eliminar la última cuenta Superusuario.'
                    : 'No se puede eliminar la última cuenta Administrador.',
            ], 'userDeletion');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
