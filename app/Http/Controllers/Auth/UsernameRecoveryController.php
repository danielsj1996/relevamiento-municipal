<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\UsernameReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class UsernameRecoveryController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-username');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::where('email', mb_strtolower($validated['email']))
            ->whereNotNull('email_verified_at')
            ->first();

        if ($user) {
            Notification::route('mail', $user->email)
                ->notify(new UsernameReminder($user->username));
        }

        return back()->with('status', 'Si existe una cuenta con ese correo verificado, recibirás un mensaje con tu usuario.');
    }
}
