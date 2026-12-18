<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * F-03/F-05: konto aktywne, wersja uwierzytelnienia zgodna (blokada / reset / zmiana
 * uprawnień unieważnia sesję), maksymalny czas sesji 12 h. Bezczynność 30 min
 * realizuje SESSION_LIFETIME.
 */
class EnsureSessionValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user) {
            $started = (int) $request->session()->get('auth.started_at', 0);
            $expired = now()->timestamp - $started > config('safeschool.session_absolute_hours') * 3600;
            $stale = (int) $request->session()->get('auth.version', -1) !== (int) $user->auth_version;

            if (! $user->isActive() || $stale || $expired || ! $user->hasMfa()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['code' => 'unauthenticated', 'message' => 'Sesja wygasła.', 'errors' => (object) [], 'request_id' => $request->attributes->get('request_id')], 401);
                }

                return redirect()->route('login')->with('status', 'Sesja wygasła. Zaloguj się ponownie.');
            }
        }

        return $next($request);
    }
}
