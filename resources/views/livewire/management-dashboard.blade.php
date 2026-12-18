<div>
    <div class="card mb-3"><div class="card-body row g-2">
        <div class="col-md-4"><label class="form-label" for="m-cat">Kategoria</label>
            <select id="m-cat" class="form-select" wire:model.live="category"><option value="">Wszystkie w moim zakresie</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-6 col-md-4"><label class="form-label" for="m-from">Utworzone od</label><input id="m-from" type="date" class="form-control" wire:model.live="from"></div>
        <div class="col-6 col-md-4"><label class="form-label" for="m-to">Utworzone do</label><input id="m-to" type="date" class="form-control" wire:model.live="to"></div>
    </div></div>

    <div class="row row-cards mb-3">
        @foreach ($counters as $c)
            <div class="col-6 col-lg-3">
                <a class="card card-link text-reset" href="{{ route('incidents.index', array_filter(['scope' => 'coordinated', 'status' => $c['status'], 'category' => $category, 'from' => $from, 'to' => $to])) }}">
                    <div class="card-body"><div class="subheader">{{ $c['label'] }}</div><div class="h1 mb-0">{{ $c['count'] }}</div></div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Sprawy nieprzydzielone</h3></div>
        @if ($unassigned->isEmpty())
            <div class="empty"><p class="empty-title">Brak spraw oczekujących na przydział</p></div>
        @else
            <div class="table-responsive"><table class="table card-table table-vcenter">
                <thead><tr><th>Numer</th><th>Priorytet</th><th>Kategoria</th><th>Lokalizacja</th><th>Utworzono</th><th></th></tr></thead>
                <tbody>@foreach ($unassigned as $i)
                    <tr><td>{{ $i->number }}</td><td><span class="badge {{ $i->priority->badge() }}">{{ $i->priority->label() }}</span></td>
                        <td>{{ $i->category->name }}</td><td>{{ $i->location_snapshot['name'] }} ({{ $i->location_snapshot['code'] }})</td>
                        <td class="text-nowrap">@dt($i->created_at)</td>
                        <td><a href="{{ route('incidents.show', $i) }}" class="btn btn-sm btn-primary">Przydziel</a></td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
</div>
