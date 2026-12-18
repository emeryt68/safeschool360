<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Auth\Invitations;
use App\Rules\StaffPassword;
use Illuminate\Http\Request;

/** Przyjęcie zaproszenia: ustawienie hasła, potem obowiązkowa konfiguracja MFA (F-03). */
class InvitationController extends Controller
{
    public function show(string $token)
    {
        $inv = Invitations::find($token);
        if (! $inv) {
            return response()->view('auth.invitation-invalid', [], 410);
        }

        return view('auth.invitation', ['token' => $token, 'user' => $inv->user]);
    }

    public function store(Request $request, string $token)
    {
        $inv = Invitations::find($token);
        if (! $inv) {
            return response()->view('auth.invitation-invalid', [], 410);
        }
        $request->validate(['password' => ['required', 'confirmed', new StaffPassword]]);

        $user = $inv->user;
        $user->forceFill([
            'password' => $request->input('password'),
            'status' => User::STATUS_ACTIVE,
            'mfa_secret' => null,
            'mfa_confirmed_at' => null,
            'recovery_code_hashes' => null,
        ])->save();
        $inv->forceFill(['used_at' => now()])->save();
        Audit::log('account.invitation_accepted', $user, actorId: $user->id);

        $request->session()->regenerate();
        $request->session()->put('login.id', $user->id);
        $request->session()->put('login.at', now()->timestamp);

        return redirect()->route('mfa.setup');
    }
}
