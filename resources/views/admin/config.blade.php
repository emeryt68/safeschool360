<x-layouts.app title="Słowniki i konfiguracja">
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card mb-3"><div class="card-header"><h3 class="card-title">Kategorie zgłoszeń</h3></div>
        <div class="table-responsive"><table class="table card-table table-vcenter">
            <thead><tr><th>Kategoria</th><th>Aktywna</th><th>Poufna</th><th>Zdjęcia</th><th>Grupa odbiorców</th><th>Retencja (dni)</th><th></th></tr></thead>
            <tbody>@foreach ($categories as $c)
                <tr>
                    <td>{{ $c->name }}</td>
                    <td><input form="cat-{{ $c->id }}" type="hidden" name="active" value="0"><input form="cat-{{ $c->id }}" class="form-check-input" type="checkbox" name="active" value="1" @checked($c->active) aria-label="Aktywna"></td>
                    <td><input form="cat-{{ $c->id }}" type="hidden" name="confidential" value="0"><input form="cat-{{ $c->id }}" class="form-check-input" type="checkbox" name="confidential" value="1" @checked($c->confidential) aria-label="Poufna"></td>
                    <td><input form="cat-{{ $c->id }}" type="hidden" name="photos_allowed" value="0"><input form="cat-{{ $c->id }}" class="form-check-input" type="checkbox" name="photos_allowed" value="1" @checked($c->photos_allowed) aria-label="Zdjęcia"></td>
                    <td><select form="cat-{{ $c->id }}" name="routing_group_id" class="form-select form-select-sm" aria-label="Grupa odbiorców"><option value="">— brak —</option>
                        @foreach ($groups as $g)<option value="{{ $g->id }}" @selected($c->routing_group_id === $g->id)>{{ $g->name }}</option>@endforeach</select></td>
                    <td><input form="cat-{{ $c->id }}" name="retention_days" type="number" min="30" max="3650" value="{{ $c->retention_days }}" class="form-control form-control-sm" style="width:6rem" aria-label="Retencja"></td>
                    <td class="text-nowrap">@if($c->confidential)<input form="cat-{{ $c->id }}" name="principal_approval" class="form-control form-control-sm mb-1" placeholder="Akceptacja dyrekcji (gdy jawna)" aria-label="Akceptacja dyrekcji">@endif
                        <form id="cat-{{ $c->id }}" method="POST" action="{{ route('admin.config.category', $c) }}" class="d-inline">@csrf @method('PUT')<button class="btn btn-sm btn-outline-primary">Zapisz</button></form></td>
                </tr>
            @endforeach</tbody>
        </table></div>
        <div class="card-footer small text-secondary">Zmiana kategorii poufnej na jawną nie zmienia poufności istniejących spraw. Okresy retencji ustala szkoła z IOD – automatyczne usuwanie jest wyłączone do czasu akceptacji polityki.</div>
    </div>

    <div class="card mb-3"><div class="card-header"><h3 class="card-title">Grupy odbiorców</h3></div>
        <div class="list-group list-group-flush">
            @foreach ($groups as $g)
                <form method="POST" action="{{ route('admin.config.groups.update', $g) }}" class="list-group-item d-flex gap-2 align-items-center flex-wrap">@csrf @method('PUT')
                    <input name="name" value="{{ $g->name }}" class="form-control form-control-sm w-auto flex-grow-1" aria-label="Nazwa grupy">
                    <span class="small text-secondary">członków: {{ $g->users_count }}</span>
                    <label class="form-check m-0"><input type="hidden" name="active" value="0"><input class="form-check-input" type="checkbox" name="active" value="1" @checked($g->active)><span class="form-check-label">aktywna</span></label>
                    <button class="btn btn-sm btn-outline-primary">Zapisz</button>
                </form>
            @endforeach
            <form method="POST" action="{{ route('admin.config.groups.store') }}" class="list-group-item d-flex gap-2">@csrf
                <input name="name" class="form-control form-control-sm" placeholder="Nazwa nowej grupy" aria-label="Nazwa nowej grupy"><button class="btn btn-sm btn-primary">Dodaj</button></form>
        </div>
    </div>

    <div class="card"><div class="card-header"><h3 class="card-title">Lokalizacje ({{ $locations->count() }})</h3></div>
        <div class="table-responsive" style="max-height: 480px"><table class="table card-table table-sm">
            <thead><tr><th>Kondygnacja</th><th>Kod</th><th>Nazwa</th><th>Typ</th><th>Aktywna</th><th></th></tr></thead>
            <tbody>@foreach ($locations as $l)
                <tr>
                    <td>{{ $l->floor->name }}</td><td>{{ $l->code }}</td>
                    <td><input form="loc-{{ $l->id }}" name="name" value="{{ $l->name }}" class="form-control form-control-sm" aria-label="Nazwa"></td>
                    <td class="small">{{ $l->typeLabel() }}</td>
                    <td><input form="loc-{{ $l->id }}" type="hidden" name="active" value="0"><input form="loc-{{ $l->id }}" class="form-check-input" type="checkbox" name="active" value="1" @checked($l->active) aria-label="Aktywna"></td>
                    <td><form id="loc-{{ $l->id }}" method="POST" action="{{ route('admin.config.location', $l) }}">@csrf @method('PUT')<button class="btn btn-sm btn-outline-primary">Zapisz</button></form></td></tr>
            @endforeach</tbody>
        </table></div>
    </div>
</x-layouts.app>
