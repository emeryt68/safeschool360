<?php

namespace App\Http\Controllers;

use App\Modules\Audit\Audit;
use App\Modules\Auth\Mfa;
use App\Modules\Auth\Sessions;
use App\Rules\StaffPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** F-05: dane służbowe, preferencje powiadomień, zmiana hasła, urządzenia, wylogowanie. */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->user();

        return view('profile.show', [
            'u' => $u,
            'sessions' => DB::table('sessions')->where('user_id', $u->id)->orderByDesc('last_activity')->get(),
            'current' => $request->session()->getId(),
            'push' => $u->pushSubscriptions()->whereNull('revoked_at')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['push' => ['boolean']]);
        $request->user()->forceFill(['notification_prefs' => ['push' => (bool) ($data['push'] ?? false)]])->save();

        return back()->with('status', 'Zapisano preferencje.');
    }

    public function password(Request $request)
    {
        $request->validate(['current_password' => ['required', 'string'], 'password' => ['required', 'confirmed', new StaffPassword]]);
        $u = $request->user();
        if (! Hash::check($request->current_password, $u->password)) {
            throw ValidationException::withMessages(['current_password' => 'Aktualne hasło jest nieprawidłowe.']);
        }
        $u->forceFill(['password' => $request->password])->save();
        Sessions::revokeAll($u, $request->session()->getId());
        $request->session()->put('auth.version', $u->fresh()->auth_version);
        Audit::log('auth.password_changed', $u);

        return back()->with('status', 'Hasło zmienione. Pozostałe urządzenia zostały wylogowane.');
    }

    public function recoveryCodes(Request $request, Mfa $mfa)
    {
        $request->validate(['current_password' => ['required', 'string']]);
        if (! Hash::check($request->current_password, $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'Aktualne hasło jest nieprawidłowe.']);
        }
        $codes = $mfa->regenerateRecoveryCodes($request->user());
        Audit::log('auth.recovery_codes_regenerated', $request->user());

        return back()->with('recovery_codes', $codes);
    }

    public function destroySession(Request $request, string $session)
    {
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', $session)->where('id', '!=', $request->session()->getId())->delete();
        Audit::log('auth.device_disconnected');

        return back()->with('status', 'Urządzenie zostało wylogowane.');
    }

    public function destroyPush(Request $request, int $subscription)
    {
        $request->user()->pushSubscriptions()->whereKey($subscription)->delete();

        return back()->with('status', 'Usunięto subskrypcję powiadomień push.');
    }
}
