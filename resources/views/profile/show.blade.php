<x-layouts.app title="Profil">
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-header"><h3 class="card-title">Dane służbowe</h3></div><div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Imię i nazwisko</dt><dd class="col-7">{{ $u->name }}</dd>
                    <dt class="col-5">E-mail</dt><dd class="col-7">{{ $u->email }}</dd>
                    <dt class="col-5">Stanowisko</dt><dd class="col-7">{{ $u->job_title ?? '—' }}</dd>
                    <dt class="col-5">Role</dt><dd class="col-7">{{ $u->getRoleNames()->map(fn ($r) => App\Enums\Role::from($r)->label())->join(', ') }}</dd>
                </dl>
                <p class="small text-secondary mt-2 mb-0">Zmiany danych wykonuje administrator.</p>
            </div></div>

            <div class="card mb-3"><div class="card-header"><h3 class="card-title">Powiadomienia</h3></div><div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">@csrf @method('PUT')
                    <label class="form-check form-switch"><input type="hidden" name="push" value="0">
                        <input class="form-check-input" type="checkbox" name="push" value="1" @checked(($u->notification_prefs['push'] ?? true))>
                        <span class="form-check-label">Wysyłaj powiadomienia push na moje urządzenia</span></label>
                    <button class="btn btn-outline-primary btn-sm">Zapisz</button>
                </form>
                <hr>
                <button type="button" class="btn btn-primary" x-data @click="ssEnablePush($el)">Włącz push na tym urządzeniu</button>
                <p class="small mt-2 mb-0" data-push-status aria-live="polite"></p>
                <p class="small text-secondary mb-0">Powiadomienia push zawierają tylko ogólną informację. Czas dostarczenia zależy od urządzenia. Odmowa nie blokuje pracy w aplikacji.</p>
                <details class="mt-2"><summary class="small">Jak zainstalować aplikację?</summary>
                    <p class="small mb-1"><strong>Android (Chrome):</strong> menu ⋮ → „Zainstaluj aplikację”.</p>
                    <p class="small mb-0"><strong>iPhone/iPad (Safari):</strong> Udostępnij → „Do ekranu początkowego”. Push działa po uruchomieniu z ekranu początkowego (iOS 16.4+).</p>
                </details>
            </div></div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-header"><h3 class="card-title">Zmiana hasła</h3></div><div class="card-body">
                <form method="POST" action="{{ route('profile.password') }}" novalidate>@csrf @method('PUT')
                    <label class="form-label" for="current_password">Aktualne hasło</label>
                    <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                    <x-field-error name="current_password"/>
                    <label class="form-label mt-2" for="password">Nowe hasło (min. 12 znaków)</label>
                    <input id="password" type="password" name="password" maxlength="128" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                    <x-field-error name="password"/>
                    <label class="form-label mt-2" for="password_confirmation">Powtórz nowe hasło</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" maxlength="128" class="form-control" autocomplete="new-password">
                    <button class="btn btn-outline-primary mt-3">Zmień hasło</button>
                </form>
            </div></div>

            <div class="card mb-3"><div class="card-header"><h3 class="card-title">Weryfikacja dwuetapowa</h3></div><div class="card-body">
                <p class="mb-2">MFA włączone od @dt($u->mfa_confirmed_at). Pozostałe kody odzyskiwania: {{ count($u->recovery_code_hashes ?? []) }}.</p>
                @if (session('recovery_codes'))
                    <div class="alert alert-warning"><strong>Nowe kody (zapisz je teraz):</strong>
                        <ul class="list-unstyled font-monospace mb-0">@foreach (session('recovery_codes') as $c)<li>{{ $c }}</li>@endforeach</ul></div>
                @endif
                <form method="POST" action="{{ route('profile.recovery') }}" class="d-flex gap-2 flex-wrap" novalidate>@csrf
                    <label class="visually-hidden" for="rc_pass">Aktualne hasło</label>
                    <input id="rc_pass" type="password" name="current_password" placeholder="Aktualne hasło" class="form-control w-auto">
                    <button class="btn btn-outline-secondary">Wygeneruj nowe kody</button>
                </form>
                <p class="small text-secondary mt-2 mb-0">Zgubiony telefon? Skontaktuj się z administratorem – reset MFA wymaga weryfikacji tożsamości.</p>
            </div></div>

            <div class="card"><div class="card-header"><h3 class="card-title">Urządzenia i sesje</h3></div>
                <div class="list-group list-group-flush">
                    @foreach ($sessions as $s)
                        <div class="list-group-item d-flex gap-2 align-items-center">
                            <div class="small"><div>{{ \Illuminate\Support\Str::limit($s->user_agent, 70) }}</div>
                                <div class="text-secondary">Ostatnia aktywność: {{ \Carbon\CarbonImmutable::createFromTimestamp($s->last_activity)->timezone(config('safeschool.display_timezone'))->format('d.m.Y H:i') }}</div></div>
                            @if ($s->id === $current)<span class="badge bg-green-lt ms-auto">to urządzenie</span>
                            @else<form method="POST" action="{{ route('profile.sessions.destroy', $s->id) }}" class="ms-auto">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Odłącz</button></form>@endif
                        </div>
                    @endforeach
                    @foreach ($push as $p)
                        <div class="list-group-item d-flex gap-2 align-items-center small">Push: {{ \Illuminate\Support\Str::limit($p->device_label ?? 'urządzenie', 60) }}
                            <form method="POST" action="{{ route('profile.push.destroy', $p->id) }}" class="ms-auto">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Usuń</button></form></div>
                    @endforeach
                </div>
                <div class="card-footer"><form method="POST" action="{{ route('logout') }}" data-logout-form>@csrf<button class="btn btn-danger">Wyloguj</button></form></div>
            </div>
        </div>
    </div>
</x-layouts.app>
