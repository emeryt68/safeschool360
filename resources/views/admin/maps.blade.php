<x-layouts.app title="Mapy – wersje">
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @can('upload-maps')
        <form method="POST" action="{{ route('admin.maps.store') }}" enctype="multipart/form-data" class="card mb-3">@csrf
            <div class="card-header"><h3 class="card-title">Wgraj wersję roboczą</h3></div>
            <div class="card-body row g-2">
                <div class="col-md-3"><label class="form-label" for="floor_id">Kondygnacja</label><select id="floor_id" name="floor_id" class="form-select">@foreach ($floors as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label" for="svg">Plik SVG (oczyszczony)</label><input id="svg" type="file" name="svg" accept=".svg,image/svg+xml" class="form-control"></div>
                <div class="col-md-3"><label class="form-label" for="manifest">Manifest JSON</label><input id="manifest" type="file" name="manifest" accept=".json,application/json" class="form-control"></div>
                <div class="col-md-3"><label class="form-label" for="notes">Uwagi</label><input id="notes" name="notes" class="form-control"></div>
            </div>
            <div class="card-footer"><button class="btn btn-primary">Wgraj i zwaliduj</button>
                <span class="small text-secondary ms-2">Walidacja: bez skryptów, zdarzeń, foreignObject i zewnętrznych odwołań; unikalne ID; zgodność z manifestem.</span></div>
        </form>
    @endcan
    @foreach ($floors as $f)
        <div class="card mb-3"><div class="card-header"><h3 class="card-title">{{ $f->name }}</h3></div>
            <div class="table-responsive"><table class="table card-table table-vcenter">
                <thead><tr><th>Wersja</th><th>Stan</th><th>Suma kontrolna</th><th>Zatwierdził</th><th>Uwagi</th><th></th></tr></thead>
                <tbody>@foreach ($f->mapVersions as $mv)
                    <tr><td>v{{ $mv->version }}</td>
                        <td><span class="badge {{ ['draft' => 'bg-blue-lt', 'published' => 'bg-green-lt', 'archived' => 'bg-secondary-lt', 'rejected' => 'bg-red-lt'][$mv->state] }}">{{ ['draft' => 'robocza', 'published' => 'opublikowana', 'archived' => 'archiwalna', 'rejected' => 'odrzucona'][$mv->state] }}</span></td>
                        <td class="small font-monospace">{{ substr($mv->checksum, 0, 12) }}…</td>
                        <td class="small">{{ $mv->approver?->name }} @dt($mv->approved_at)</td>
                        <td class="small" style="white-space: pre-line">{{ $mv->notes }}</td>
                        <td class="text-nowrap">
                            <a href="{{ route('admin.maps.preview', $mv) }}" target="_blank" rel="noopener" class="btn btn-sm">Podgląd</a>
                            @can('approve-maps')
                                @if (in_array($mv->state, ['draft', 'archived']))
                                    <form method="POST" action="{{ route('admin.maps.publish', $mv) }}" class="d-inline">@csrf
                                        <label class="form-check form-check-inline small m-0"><input class="form-check-input" type="checkbox" name="confirm" value="1"><span class="form-check-label">porównano z dokumentacją</span></label>
                                        <button class="btn btn-sm btn-success">{{ $mv->state === 'archived' ? 'Przywróć' : 'Zatwierdź i publikuj' }}</button></form>
                                @endif
                                @if ($mv->state === 'draft')
                                    <form method="POST" action="{{ route('admin.maps.reject', $mv) }}" class="d-inline">@csrf<input name="reason" class="form-control form-control-sm d-inline-block w-auto" placeholder="Powód" aria-label="Powód odrzucenia"><button class="btn btn-sm btn-outline-danger">Odrzuć</button></form>
                                @endif
                            @endcan
                        </td></tr>
                @endforeach</tbody>
            </table></div>
        </div>
    @endforeach
</x-layouts.app>
