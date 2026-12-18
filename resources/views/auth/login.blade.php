<x-layouts.guest title="Logowanie">
    <h1 class="h2 text-center mb-4">Zaloguj się</h1>
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Służbowy adres e-mail</label>
            <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="username" required @error('email') autofocus aria-describedby="email-error" @enderror>
            <x-field-error name="email"/>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Hasło</label>
            <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required maxlength="128">
        </div>
        <button class="btn btn-primary w-100">Dalej</button>
    </form>
    <div class="text-center mt-3"><a href="{{ route('password.request') }}">Nie pamiętam hasła</a></div>
</x-layouts.guest>
