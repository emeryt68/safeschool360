<?php

namespace App\Modules\Auth;

use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use App\Modules\Audit\Audit;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Jednorazowe zaproszenia ważne 24 h; nowe unieważnia poprzednie (F-03). */
final class Invitations
{
    public static function issue(User $user, ?User $by = null): string
    {
        Invitation::where('user_id', $user->id)->whereNull('used_at')->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $token = Str::random(48);
        Invitation::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'created_by' => $by?->id,
            'expires_at' => now()->addHours(config('safeschool.invitation_ttl_hours')),
        ]);

        Mail::to($user->email)->send(new InvitationMail($user, route('invitation.show', $token)));
        Audit::log('account.invited', $user);

        return $token;
    }

    public static function find(string $token): ?Invitation
    {
        $inv = Invitation::with('user')->where('token_hash', hash('sha256', $token))->first();

        return $inv && $inv->isUsable() && $inv->user->status !== User::STATUS_BLOCKED ? $inv : null;
    }
}
