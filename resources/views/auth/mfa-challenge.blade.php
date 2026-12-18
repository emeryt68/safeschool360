<x-layouts.guest title="Weryfikacja dwuetapowa">
    <h1 class="h2 text-center mb-3">Weryfikacja dwuetapowa</h1>
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <form method="POST" action="{{ route('login.mfa') }}" novalidate>
            @csrf
            <div class="mb-3" x-show="!recovery">
                <label class="form-label" for="code">Kod z aplikacji uwierzytelniającej</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="form-control @error('code') is-invalid @enderror" autofocus>
                <x-field-error name="code"/>
            </div>
            <div class="mb-3" x-show="recovery" x-cloak>
                <label class="form-label" for="recovery_code">Kod odzyskiwania</label>
                <input id="recovery_code" name="recovery_code" autocomplete="off" class="form-control @error('recovery_code') is-invalid @enderror">
                <x-field-error name="recovery_code"/>
            </div>
            <button class="btn btn-primary w-100">Zaloguj</button>
        </form>
        <button type="button" class="btn btn-link w-100 mt-2" @click="recovery = !recovery" x-text="recovery ? 'Użyj kodu z aplikacji' : 'Użyj kodu odzyskiwania'">Użyj kodu odzyskiwania</button>
    </div>
</x-layouts.guest>
