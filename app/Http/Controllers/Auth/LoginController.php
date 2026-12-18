<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Auth\Mfa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Logowanie hasłem + obowiązkowe MFA (F-04, F-05). */
class LoginController extends Controller
{
    private const GENERIC = 'Nieprawidłowy adres e-mail lub hasło.';

    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:128']]);
        $key = 'login|'.Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Zbyt wiele prób. Spróbuj ponownie za '.RateLimiter::availableIn($key).' s.'])->status(429);
        }

        $user = User::where('email', Str::lower($data['email']))->first();
        $ok = $user && $user->password && Hash::check($data['password'], $user->password) && $user->isActive();

        if (! $ok) {
            RateLimiter::hit($key, 60);
            Audit::log('auth.login', $user?->email ? 'user:'.$user->id : null, 'failed', actorId: $user?->id);
            throw ValidationException::withMessages(['email' => self::GENERIC]);
        }

        RateLimiter::clear($key);
        $request->session()->put('login.id', $user->id);
        $request->session()->put('login.at', now()->timestamp);

        return $user->hasMfa()
            ? redirect()->route('login.mfa')
            : redirect()->route('mfa.setup'); // MFA zresetowane przez administratora
    }

    public function showMfa(Request $request)
    {
        abort_unless($this->pending($request), 404);

        return view('auth.mfa-challenge');
    }

    public function mfa(Request $request, Mfa $mfa)
    {
        $user = $this->pending($request);
        abort_unless($user && $user->hasMfa(), 404);

        $key = 'mfa|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Zbyt wiele prób. Spróbuj ponownie za '.RateLimiter::availableIn($key).' s.'])->status(429);
        }

        $code = (string) $request->input('code', '');
        $recovery = (string) $request->input('recovery_code', '');
        $valid = $recovery !== '' ? $mfa->useRecoveryCode($user, $recovery) : $mfa->verify($user->mfa_secret, $code);

        if (! $valid) {
            RateLimiter::hit($key, 60);
            Audit::log('auth.mfa', null, 'failed', actorId: $user->id);
            throw ValidationException::withMessages([$recovery !== '' ? 'recovery_code' : 'code' => 'Nieprawidłowy kod.']);
        }

        RateLimiter::clear($key);
        $this->complete($request, $user, $recovery !== '' ? 'recovery_code' : 'totp');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Audit::log('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Sygnał dla service workera: usuń procedury offline (F-18).
        return redirect()->route('login')->with('clear_offline', true);
    }

    public static function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('login.id');
        $at = $request->session()->get('login.at', 0);
        if (! $id || now()->timestamp - $at > 600) {
            return null;
        }
        $user = User::find($id);

        return $user && $user->isActive() ? $user : null;
    }

    private function pending(Request $request): ?User
    {
        return self::pendingUser($request);
    }

    public static function complete(Request $request, User $user, string $method): void
    {
        $request->session()->forget(['login.id', 'login.at']);
        Auth::login($user);
        $request->session()->regenerate(); // F-05: regeneracja ID
        $request->session()->put('auth.version', $user->auth_version);
        $request->session()->put('auth.started_at', now()->timestamp);
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::log('auth.login', null, 'ok', ['method' => $method]);
    }
}
