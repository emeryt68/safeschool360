@php
    $u = auth()->user();
    $unread = $u->inbox()->whereNull('read_at')->count();
    $nav = [
        ['dashboard', 'Start', '⌂', true],
        ['map', 'Mapa', '◫', true],
        ['incidents.index', 'Zgłoszenia', '☰', $u->hasSubstantiveRole()],
        ['procedures.index', 'Procedury', '▤', true],
        ['notifications.index', 'Powiadomienia', '✉', true],
        ['management', 'Zarządzanie', '▦', Gate::allows('view-management')],
        ['admin.index', 'Administracja', '⚙', Gate::allows('view-admin')],
        ['profile', 'Profil', '☺', true],
    ];
@endphp
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ $u->id }}">
    @if (config('safeschool.vapid.public_key'))<meta name="vapid-key" content="{{ config('safeschool.vapid.public_key') }}">@endif
    <title>{{ $title ?? 'Start' }} – {{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#1765a5">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles(['nonce' => Vite::cspNonce()])
</head>
<body>
<a href="#main" class="skip-link">Przejdź do treści</a>
<div class="alert alert-warning m-0 rounded-0 ss-offline-banner d-none" data-offline-banner role="status">
    Brak połączenia z siecią. Zgłoszenia nie zostaną wysłane, dopóki nie wrócisz online.
</div>
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg d-none d-lg-flex" data-bs-theme="dark" aria-label="Menu główne">
        <div class="container-fluid">
            <h1 class="navbar-brand navbar-brand-autodark"><a href="{{ route('dashboard') }}" class="text-reset text-decoration-none">{{ config('app.name') }}</a></h1>
            <div class="navbar-collapse collapse show">
                <ul class="navbar-nav pt-lg-3">
                    @foreach ($nav as [$route, $label, $ico, $show])
                        @if ($show)
                            <li class="nav-item {{ request()->routeIs($route.'*') ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route($route) }}" @if(request()->routeIs($route.'*')) aria-current="page" @endif>
                                    <span class="nav-link-icon" aria-hidden="true">{{ $ico }}</span>
                                    <span class="nav-link-title">{{ $label }}</span>
                                    @if ($route === 'notifications.index')
                                        <span class="badge bg-red text-red-fg ms-auto {{ $unread ? '' : 'd-none' }}" data-inbox-count>{{ $unread ?: '' }}</span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
                <div class="mt-auto p-3 text-white-50 small">
                    {{ $u->name }}<br>
                    <form method="POST" action="{{ route('logout') }}" data-logout-form class="mt-2">@csrf
                        <button class="btn btn-sm btn-outline-light w-100">Wyloguj</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div class="page-wrapper">
        <header class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md">
                        <h2 class="page-title">{{ $title ?? 'Start' }}</h2>
                    </div>
                    <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                        @can('create', App\Models\Incident::class)
                            <a href="{{ route('incidents.create') }}" class="btn btn-primary">Zgłoś zdarzenie</a>
                            <a href="{{ route('incidents.create', ['help' => 1]) }}" class="btn btn-outline-danger">Poproś o pomoc</a>
                        @endcan
                        <a href="{{ route('notifications.index') }}" class="btn btn-icon d-lg-none position-relative" aria-label="Powiadomienia">
                            ✉<span class="badge bg-red badge-notification {{ $unread ? '' : 'd-none' }}" data-inbox-count>{{ $unread ?: '' }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </header>
        <main id="main" class="page-body" tabindex="-1">
            <div class="container-xl">
                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                {{ $slot }}
            </div>
        </main>
    </div>
</div>

<nav class="ss-bottom-nav" aria-label="Nawigacja dolna">
    @foreach ([['dashboard', 'Start', '⌂'], ['map', 'Mapa', '◫'], ['incidents.index', 'Zgłoszenia', '☰'], ['procedures.index', 'Procedury', '▤'], ['profile', 'Profil', '☺']] as [$route, $label, $ico])
        <a href="{{ route($route) }}" class="{{ request()->routeIs($route.'*') ? 'active' : '' }}" @if(request()->routeIs($route.'*')) aria-current="page" @endif>
            <span class="ico" aria-hidden="true">{{ $ico }}</span>{{ $label }}
        </a>
    @endforeach
</nav>
@livewireScripts(['nonce' => Vite::cspNonce()])
</body>
</html>
