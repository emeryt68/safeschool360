<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Auth\Mfa;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Konfiguracja TOTP – po przyjęciu zaproszenia albo po resecie MFA przez administratora.
 * Użytkownik nie jest jeszcze zalogowany (sesja zawiera login.id po weryfikacji hasła).
 */
class MfaSetupController extends Controller
{
    public function show(Request $request, Mfa $mfa)
    {
        $user = $this->user($request);
        $secret = $request->session()->get('mfa.secret') ?? tap($mfa->newSecret(), fn ($s) => $request->session()->put('mfa.secret', $s));

        return view('auth.mfa-setup', ['qr' => $mfa->qrSvg($user, $secret), 'secret' => $secret]);
    }

    public function store(Request $request, Mfa $mfa)
    {
        $user = $this->user($request);
        $secret = $request->session()->get('mfa.secret');
        if (! $secret || ! $mfa->verify($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'Nieprawidłowy kod. Sprawdź czas w telefonie i spróbuj ponownie.']);
        }

        $user->forceFill(['mfa_secret' => $secret, 'mfa_confirmed_at' => now()])->save();
        $codes = $mfa->regenerateRecoveryCodes($user);
        $request->session()->forget('mfa.secret');
        Audit::log('auth.mfa_enrolled', $user, actorId: $user->id);
        LoginController::complete($request, $user, 'mfa_setup');

        return redirect()->route('mfa.recovery')->with('recovery_codes', $codes);
    }

    public function recovery(Request $request)
    {
        $codes = $request->session()->get('recovery_codes');
        abort_unless($codes, 404);

        return view('auth.recovery-codes', ['codes' => $codes]);
    }

    private function user(Request $request): User
    {
        $user = LoginController::pendingUser($request);
        abort_unless($user && ! $user->hasMfa(), 404);

        return $user;
    }
}
