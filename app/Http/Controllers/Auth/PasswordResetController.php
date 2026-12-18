<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Auth\Sessions;
use App\Rules\StaffPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Reset hasła jednorazowym linkiem ważnym 30 min; reset unieważnia sesje (F-04). */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        $key = 'reset|'.$request->ip();
        if (! RateLimiter::tooManyAttempts($key, 5)) {
            RateLimiter::hit($key, 60);
            $user = User::where('email', Str::lower($request->email))->where('status', User::STATUS_ACTIVE)->first();
            if ($user) {
                Password::broker()->sendResetLink(['email' => $user->email]);
                Audit::log('auth.reset_requested', $user, actorId: $user->id);
            }
        }

        // Komunikat nie ujawnia istnienia konta.
        return back()->with('status', 'Jeśli konto istnieje i jest aktywne, wysłaliśmy link do zmiany hasła. Link jest ważny 30 minut.');
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', new StaffPassword],
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                if (! $user->isActive()) {
                    return;
                }
                $user->forceFill(['password' => $password])->save();
                Sessions::revokeAll($user);
                Audit::log('auth.password_reset', $user, actorId: $user->id);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Hasło zostało zmienione. Zaloguj się ponownie.')
            : back()->withErrors(['email' => 'Link jest nieprawidłowy lub wygasł.']);
    }
}
