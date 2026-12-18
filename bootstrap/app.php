<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSessionValid;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [SecurityHeaders::class], append: [EnsureSessionValid::class]);
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());

        // Rozdz. 12: format błędu {code, message, errors, request_id}, bez stack trace.
        $exceptions->render(function (Throwable $e, Request $r) {
            if (! ($r->is('api/*') || $r->expectsJson())) {
                return null;
            }
            [$status, $code, $message] = match (true) {
                $e instanceof ValidationException => [422, 'validation_failed', 'Popraw zaznaczone pola.'],
                $e instanceof AuthenticationException => [401, 'unauthenticated', 'Brak aktywnej sesji.'],
                $e instanceof AuthorizationException => [403, 'forbidden', 'Brak uprawnień.'],
                $e instanceof ModelNotFoundException => [404, 'not_found', 'Nie znaleziono.'],
                $e instanceof ThrottleRequestsException => [429, 'too_many_requests', 'Zbyt wiele żądań.'],
                $e instanceof TokenMismatchException => [419, 'csrf', 'Sesja formularza wygasła. Odśwież stronę.'],
                $e instanceof HttpExceptionInterface => [$e->getStatusCode(), match ($e->getStatusCode()) {
                    403 => 'forbidden', 404 => 'not_found', 409 => 'conflict', 429 => 'too_many_requests', 503 => 'unavailable', default => 'error',
                }, $e->getMessage() ?: 'Błąd.'],
                default => [500, 'server_error', 'Wystąpił błąd serwera.'],
            };

            return response()->json([
                'code' => $code,
                'message' => $message,
                'errors' => $e instanceof ValidationException ? $e->errors() : (object) [],
                'request_id' => $r->attributes->get('request_id'),
            ], $status);
        });
    })->create();
