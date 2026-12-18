<x-layouts.guest title="Konfiguracja MFA">
    <h1 class="h2 mb-3">Skonfiguruj weryfikację dwuetapową</h1>
    <p>Uwierzytelnianie dwuskładnikowe jest obowiązkowe. Zeskanuj kod w aplikacji (np. Microsoft Authenticator, Google Authenticator, Aegis) i wpisz 6-cyfrowy kod.</p>
    <div class="text-center my-3" aria-hidden="true">{!! $qr !!}</div>
    <p class="small text-secondary">Nie możesz zeskanować? Wpisz klucz ręcznie: <code class="user-select-all">{{ chunk_split($secret, 4, ' ') }}</code></p>
    <form method="POST" action="{{ route('mfa.setup') }}" novalidate>
        @csrf
        <label class="form-label" for="code">Kod z aplikacji</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="form-control @error('code') is-invalid @enderror" autofocus>
        <x-field-error name="code"/>
        <button class="btn btn-primary w-100 mt-3">Potwierdź</button>
    </form>
</x-layouts.guest>
