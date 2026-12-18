<x-layouts.app title="Audyt">
    <form method="GET" class="card mb-3"><div class="card-body row g-2">
        <div class="col-md-3"><label class="form-label" for="a-actor">Aktor</label><select id="a-actor" name="actor" class="form-select"><option value="">wszyscy</option>@foreach ($actors as $a)<option value="{{ $a->id }}" @selected(request('actor') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label" for="a-action">Operacja</label><select id="a-action" name="action" class="form-select"><option value="">wszystkie</option>@foreach ($actions as $a)<option @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label" for="a-obj">ID obiektu</label><input id="a-obj" name="object" value="{{ request('object') }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="a-from">Od</label><input id="a-from" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="a-to">Do</label><input id="a-to" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <div class="col-12"><button class="btn btn-primary">Filtruj</button></div>
    </div></form>
    <div class="card"><div class="table-responsive"><table class="table card-table table-sm">
        <thead><tr><th>Czas (UTC)</th><th>Aktor</th><th>Operacja</th><th>Obiekt</th><th>Wynik</th><th>Szczegóły</th></tr></thead>
        <tbody>@foreach ($logs as $l)
            <tr><td class="text-nowrap font-monospace small">{{ $l->created_at->utc()->format('Y-m-d H:i:s') }}</td><td>{{ $l->actor?->name ?? '—' }}</td>
                <td>{{ $l->action }}</td><td class="small">{{ $l->object_type }} {{ $l->object_id }}</td>
                <td><span class="badge {{ $l->result === 'ok' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ $l->result }}</span></td>
                <td class="small font-monospace">{{ $l->meta ? json_encode($l->meta, JSON_UNESCAPED_UNICODE) : '' }}</td></tr>
        @endforeach</tbody>
    </table></div><div class="card-footer">{{ $logs->links('pagination::bootstrap-5') }}</div></div>
</x-layouts.app>
