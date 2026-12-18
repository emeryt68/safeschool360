<x-layouts.guest title="Nowe hasło">
    <h1 class="h2 mb-3">Ustaw nowe hasło</h1>
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label class="form-label" for="email">Adres e-mail</label>
            <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $email) }}" required>
            <x-field-error name="email"/>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Nowe hasło (min. 12 znaków)</label>
            <input id="password" name="password" type="password" minlength="12" maxlength="128" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" required>
            <x-field-error name="password"/>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Powtórz hasło</label>
            <input id="password_confirmation" name="password_confirmation" type="password" maxlength="128" class="form-control" required>
        </div>
        <button class="btn btn-primary w-100">Zmień hasło</button>
    </form>
</x-layouts.guest>
