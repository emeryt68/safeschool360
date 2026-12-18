<x-layouts.guest title="Reset hasła">
    <h1 class="h2 mb-3">Reset hasła</h1>
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <label class="form-label" for="email">Służbowy adres e-mail</label>
        <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autofocus>
        <x-field-error name="email"/>
        <button class="btn btn-primary w-100 mt-3">Wyślij link</button>
    </form>
    <div class="text-center mt-3"><a href="{{ route('login') }}">Wróć do logowania</a></div>
</x-layouts.guest>
