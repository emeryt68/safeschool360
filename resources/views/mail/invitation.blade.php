<x-mail::message>
# Zaproszenie do {{ config('app.name') }}

Dzień dobry {{ $user->name }},

administrator utworzył dla Ciebie konto w szkolnej aplikacji do zgłaszania zdarzeń. Link jest jednorazowy i ważny 24 godziny.

<x-mail::button :url="$url">Aktywuj konto</x-mail::button>

Jeśli nie spodziewasz się tej wiadomości, zignoruj ją.
</x-mail::message>
