<x-layouts.app title="Nowe konto">
    <form method="POST" action="{{ route('admin.users.store') }}" class="card" novalidate>@csrf
        <div class="card-body">
            <div class="mb-3"><label class="form-label required" for="name">Imię i nazwisko</label>
                <input id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" @error('name') autofocus @enderror><x-field-error name="name"/></div>
            <div class="mb-3"><label class="form-label required" for="email">Służbowy e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" @error('email') autofocus @enderror><x-field-error name="email"/></div>
            <div class="mb-3"><label class="form-label" for="job_title">Stanowisko</label><input id="job_title" name="job_title" value="{{ old('job_title') }}" class="form-control"></div>
            <fieldset><legend class="form-label">Role</legend>
                @foreach (App\Enums\Role::cases() as $r)
                    <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r->value }}" @checked(in_array($r->value, old('roles', [])))><span class="form-check-label">{{ $r->label() }}</span></label>
                @endforeach
            </fieldset>
            <p class="small text-secondary mt-2 mb-0">Użytkownik otrzyma jednorazowe zaproszenie (24 h) do ustawienia hasła i MFA. Zakresy kategorii i grupy odbiorców ustawisz po utworzeniu konta.</p>
        </div>
        <div class="card-footer"><button class="btn btn-primary">Utwórz i wyślij zaproszenie</button></div>
    </form>
</x-layouts.app>
