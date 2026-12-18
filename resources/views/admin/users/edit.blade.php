<x-layouts.app :title="$user->name">
    @php $canEdit = Gate::allows('manage-accounts'); $self = $user->is(auth()->user()); @endphp
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card">@csrf @method('PUT')
                <fieldset @disabled(! $canEdit || $self)>
                <div class="card-body">
                    <p class="text-secondary">{{ $user->email }} · {{ $user->job_title }}</p>
                    @if ($self)<div class="alert alert-info">Nie możesz zmieniać własnych uprawnień (rozdział obowiązków).</div>@endif
                    <h4>Role</h4>
                    @foreach (App\Enums\Role::cases() as $r)
                        <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r->value }}" @checked($user->hasRole($r->value))><span class="form-check-label">{{ $r->label() }}</span></label>
                    @endforeach
                    <h4 class="mt-3">Zakres koordynacji kategorii <span class="small text-secondary">(dyrekcja / koordynator)</span></h4>
                    @foreach ($categories as $c)
                        <label class="form-check"><input class="form-check-input" type="checkbox" name="grants[]" value="{{ $c->id }}" @checked($user->categoryGrants->contains('category_id', $c->id))>
                            <span class="form-check-label">{{ $c->name }} @if($c->confidential)<span class="badge bg-purple-lt">poufna</span>@endif</span></label>
                    @endforeach
                    <h4 class="mt-3">Grupy odbiorców <span class="small text-secondary">(realizator)</span></h4>
                    @foreach ($groups as $g)
                        <label class="form-check"><input class="form-check-input" type="checkbox" name="groups[]" value="{{ $g->id }}" @checked($user->routingGroups->contains($g))><span class="form-check-label">{{ $g->name }}</span></label>
                    @endforeach
                </div>
                @if ($canEdit && ! $self)<div class="card-footer"><button class="btn btn-primary">Zapisz uprawnienia</button>
                    <span class="small text-secondary ms-2">Zmiana unieważnia sesje użytkownika. Dostęp merytoryczny dla konta administratora wymaga zatwierdzenia dyrekcji.</span></div>@endif
                </fieldset>
            </form>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-body">
                <p>Status: <strong>{{ ['active' => 'aktywne', 'invited' => 'zaproszone', 'blocked' => 'zablokowane'][$user->status] }}</strong></p>
                <p class="small text-secondary">MFA: {{ $user->hasMfa() ? 'skonfigurowane' : 'nieskonfigurowane' }} · ostatnie logowanie: @dt($user->last_login_at)</p>
                @if ($canEdit && ! $self)
                    <div class="d-grid gap-2">
                        @if ($user->status !== 'blocked')
                            <form method="POST" action="{{ route('admin.users.action', [$user, 'block']) }}">@csrf<button class="btn btn-outline-danger w-100">Zablokuj konto</button></form>
                        @else
                            <form method="POST" action="{{ route('admin.users.action', [$user, 'unblock']) }}">@csrf<button class="btn btn-outline-success w-100">Odblokuj</button></form>
                        @endif
                        @if ($user->status === 'invited')
                            <form method="POST" action="{{ route('admin.users.action', [$user, 'reinvite']) }}">@csrf<button class="btn btn-outline-primary w-100">Wyślij ponownie zaproszenie</button></form>
                        @endif
                        @if ($user->hasMfa())
                            <form method="POST" action="{{ route('admin.users.action', [$user, 'reset-mfa']) }}">@csrf<button class="btn btn-outline-warning w-100">Resetuj MFA (po weryfikacji tożsamości)</button></form>
                        @endif
                    </div>
                @endif
            </div></div>
        </div>
    </div>
</x-layouts.app>
