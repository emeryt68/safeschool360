<div>
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6 col-md-2">
                    <label class="form-label" for="f-scope">Zakres</label>
                    <select id="f-scope" class="form-select" wire:model.live="scope">
                        <option value="">Wszystkie dostępne</option><option value="mine">Moje zgłoszenia</option><option value="assigned">Przydzielone mnie</option>@can('view-management')<option value="coordinated">Mój zakres koordynacji</option>@endcan
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="f-status">Status</label>
                    <select id="f-status" class="form-select" wire:model.live="status">
                        <option value="">Wszystkie</option>
                        @foreach (App\Enums\IncidentStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="f-cat">Kategoria</label>
                    <select id="f-cat" class="form-select" wire:model.live="category">
                        <option value="">Wszystkie</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="f-prio">Priorytet</label>
                    <select id="f-prio" class="form-select" wire:model.live="priority">
                        <option value="">Wszystkie</option>
                        @foreach (App\Enums\Priority::cases() as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="f-from">Od</label>
                    <input id="f-from" type="date" class="form-control @error('from') is-invalid @enderror" wire:model.live="from">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="f-to">Do</label>
                    <input id="f-to" type="date" class="form-control @error('to') is-invalid @enderror" wire:model.live="to">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Wyniki: {{ $total }}</h3>
            <div wire:loading class="ms-auto spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Ładowanie…</span></div>
        </div>
        @if ($incidents->isEmpty())
            <div class="empty"><p class="empty-title">Brak zgłoszeń</p><p class="empty-subtitle text-secondary">Zmień filtry lub zgłoś nowe zdarzenie.</p></div>
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Numer</th><th>Status</th><th>Priorytet</th><th>Kategoria</th><th>Lokalizacja</th><th>Realizator</th><th>Utworzono</th></tr></thead>
                    <tbody>
                    @foreach ($incidents as $i)
                        <tr wire:key="{{ $i->public_id }}">
                            <td><a href="{{ route('incidents.show', $i) }}">{{ $i->number }}</a></td>
                            <td><span class="badge {{ $i->status->badge() }}">{{ $i->status->icon() }} {{ $i->status->label() }}</span></td>
                            <td><span class="badge {{ $i->priority->badge() }}">{{ $i->priority->label() }}</span></td>
                            <td>{{ $i->category->name }}</td>
                            <td>{{ $i->location_snapshot['name'] ?? '' }} <span class="text-secondary">({{ $i->location_snapshot['code'] ?? '' }})</span></td>
                            <td>{{ $i->assignee?->name ?? '—' }}</td>
                            <td class="text-nowrap">@dt($i->created_at)</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $incidents->links() }}</div>
        @endif
    </div>
</div>
