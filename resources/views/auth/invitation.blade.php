<x-layouts.guest title="Aktywacja konta">
    <h1 class="h2 mb-3">Witaj, {{ $user->name }}</h1>
    <p>Ustaw hasło do konta <strong>{{ $user->email }}</strong>. Minimum 12 znaków – najlepiej kilka słów, które łatwo zapamiętasz.</p>
    <form method="POST" action="{{ route('invitation.store', $token) }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="password">Hasło</label>
            <input id="password" name="password" type="password" minlength="12" maxlength="128" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" required autofocus>
            <x-field-error name="password"/>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Powtórz hasło</label>
            <input id="password_confirmation" name="password_confirmation" type="password" maxlength="128" autocomplete="new-password" class="form-control" required>
        </div>
        <button class="btn btn-primary w-100">Dalej: konfiguracja MFA</button>
    </form>
</x-layouts.guest>
