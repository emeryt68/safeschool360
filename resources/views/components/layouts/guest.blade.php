<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (session('clear_offline'))<meta name="clear-offline" content="1">@endif
    <title>{{ $title ?? 'Logowanie' }} – {{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#1765a5">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <img src="/icons/icon-192.png" width="56" height="56" alt="">
            <div class="h2 mt-2 mb-0">{{ config('app.name') }}</div>
            <div class="text-secondary">V Liceum Ogólnokształcące w Poznaniu</div>
        </div>
        @if (session('status'))
            <div class="alert alert-info" role="status">{{ session('status') }}</div>
        @endif
        <div class="card card-md"><div class="card-body">{{ $slot }}</div></div>
        <p class="text-center text-secondary small mt-3">System nie jest systemem alarmowym. W sytuacji zagrożenia dzwoń pod numer 112.</p>
    </div>
</div>
@livewireScripts(['nonce' => Vite::cspNonce()])
</body>
</html>
