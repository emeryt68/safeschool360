<x-layouts.app :title="$procedure->title">
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card mb-3"><div class="card-header"><h3 class="card-title">Historia publikacji (tylko do odczytu)</h3></div>
        <div class="list-group list-group-flush">
            @foreach ($procedure->versions as $v)
                <div class="list-group-item">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <strong>v{{ $v->version }}</strong><span class="badge bg-secondary-lt">{{ $v->stateLabel() }}</span>
                        <span class="small text-secondary">źródło: {{ $v->source }} · od {{ $v->effective_from?->format('d.m.Y') }} · przegląd {{ $v->review_at?->format('d.m.Y') }}
                            @if($v->published_at) · opublikował(a) {{ $v->approver?->name }} @dt($v->published_at)@endif
                            @if($v->withdrawn_at) · wycofano @dt($v->withdrawn_at): „{{ $v->withdraw_reason }}”@endif</span>
                        @can('publish-procedures')
                            @if ($v->state === 'draft')
                                <form method="POST" action="{{ route('admin.procedures.publish', $v) }}" class="ms-auto">@csrf<button class="btn btn-sm btn-success">Zatwierdź i opublikuj</button></form>
                            @elseif ($v->state === 'published')
                                <form method="POST" action="{{ route('admin.procedures.withdraw', $v) }}" class="ms-auto d-flex gap-1">@csrf
                                    <input name="reason" class="form-control form-control-sm" placeholder="Powód wycofania" aria-label="Powód wycofania"><button class="btn btn-sm btn-outline-danger">Wycofaj</button></form>
                            @endif
                        @endcan
                    </div>
                    <details class="mt-1"><summary class="small">Treść</summary><div class="procedure-content border rounded p-2 mt-1">{!! $v->content !!}</div></details>
                </div>
            @endforeach
        </div>
    </div>
    @can('publish-procedures')
        <form method="POST" action="{{ route('admin.procedures.versions.store', $procedure) }}" class="card" novalidate>@csrf
            <div class="card-header"><h3 class="card-title">Nowa wersja robocza</h3></div>
            <div class="card-body">@include('admin.procedures._fields', ['content' => $procedure->versions->first()?->content, 'source' => ''])</div>
            <div class="card-footer"><button class="btn btn-primary">Zapisz wersję roboczą</button></div>
        </form>
    @endcan
</x-layouts.app>
