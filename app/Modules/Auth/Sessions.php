<?php

namespace App\Modules\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class Sessions
{
    /** Unieważnia wszystkie sesje i dostęp do kanałów użytkownika (blokada, reset hasła, zmiana uprawnień). */
    public static function revokeAll(User $user, ?string $exceptSessionId = null): void
    {
        $user->forceFill(['auth_version' => $user->auth_version + 1, 'remember_token' => null])->save();
        DB::table('sessions')->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($q) => $q->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
