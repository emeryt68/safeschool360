<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** F-23, F-25: CSP, no-store dla odpowiedzi prywatnych, identyfikator żądania. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('request_id', (string) Str::ulid());
        Vite::useCspNonce();

        $response = $next($request);
        $h = $response->headers;
        $nonce = Vite::cspNonce();
        $ws = config('broadcasting.connections.reverb.options.host') ? ' ws: wss:' : '';
        $dev = app()->environment('local') ? ' http://localhost:5173 ws://localhost:5173' : '';

        $h->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'{$dev}", // unsafe-eval: Alpine/Livewire
            "style-src 'self' 'unsafe-inline'{$dev}",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'{$ws}{$dev}",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]));
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'same-origin');
        $h->set('Permissions-Policy', 'geolocation=(), camera=(), microphone=()');
        $h->set('X-Request-Id', $request->attributes->get('request_id'));
        if ($request->isSecure() && config('app.hsts')) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->user() || $request->is('login*', 'invitation/*', 'reset-password/*', 'mfa/*')) {
            $h->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
