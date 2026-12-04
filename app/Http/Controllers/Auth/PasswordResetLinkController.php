<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($request->string('identifier')->value());
        $query = User::query()->whereNotNull('email_verified_at');
        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? $query->where('email', mb_strtolower($identifier))->first()
            : $query->where('username', mb_strtolower($identifier))->first();

        if ($user) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', 'Si la cuenta existe y tiene un correo verificado, recibirás instrucciones para restablecer la contraseña.');
    }
}
