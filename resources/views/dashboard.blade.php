<x-layouts.app title="Start">
    <div class="row row-cards">
        <div class="col-12">
            <div class="card card-sm"><div class="card-body d-flex flex-wrap gap-2 align-items-center">
                <span class="me-auto">Dzień dobry, <strong>{{ auth()->user()->name }}</strong>.</span>
                @can('create', App\Models\Incident::class)
                    <a href="{{ route('incidents.create') }}" class="btn btn-primary">Zgłoś zdarzenie</a>
                    <a href="{{ route('incidents.create', ['help' => 1]) }}" class="btn btn-outline-danger">Poproś o pomoc</a>
                @endcan
                <a href="{{ route('map') }}" class="btn btn-outline-secondary">Mapa szkoły</a>
            </div></div>
        </div>
        @if ($queue)
            <div class="col-12"><div class="alert alert-info mb-0">W Twojej kolejce jest <strong>{{ $queue }}</strong> nowych zgłoszeń do przyjęcia. <a href="{{ route('incidents.index', ['status' => 'new']) }}" class="alert-link">Pokaż</a></div></div>
        @endif

        @if (auth()->user()->hasSubstantiveRole())
            <div class="col-lg-6">
                <div class="card h-100"><div class="card-header"><h3 class="card-title">Moje zgłoszenia</h3><a class="ms-auto" href="{{ route('incidents.index', ['scope' => 'mine']) }}">Wszystkie</a></div>
                    <x-incident-mini-list :items="$mine" empty="Nie masz jeszcze zgłoszeń."/></div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100"><div class="card-header"><h3 class="card-title">Przydzielone mnie</h3><a class="ms-auto" href="{{ route('incidents.index', ['scope' => 'assigned']) }}">Wszystkie</a></div>
                    <x-incident-mini-list :items="$assigned" empty="Brak przydzielonych spraw."/></div>
            </div>
        @endif
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-header"><h3 class="card-title">Nowe powiadomienia</h3><a class="ms-auto" href="{{ route('notifications.index') }}">Skrzynka</a></div>
                <div class="list-group list-group-flush">
                    @forelse ($notifications as $n)
                        <a href="{{ route('notifications.open', $n) }}" class="list-group-item list-group-item-action">{{ $n->label() }}@if($n->incident) – {{ $n->incident->number }}@endif <span class="text-secondary small d-block">@dt($n->created_at)</span></a>
                    @empty
                        <div class="list-group-item text-secondary">Brak nowych powiadomień.</div>
                    @endforelse
                </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-header"><h3 class="card-title">Procedury</h3><a class="ms-auto" href="{{ route('procedures.index') }}">Biblioteka</a></div>
                <div class="list-group list-group-flush">
                    @forelse ($procedures as $p)
                        <a href="{{ route('procedures.show', $p) }}" class="list-group-item list-group-item-action">{{ $p->title }} <span class="text-secondary small">· {{ $p->category }}</span></a>
                    @empty
                        <div class="list-group-item text-secondary">Brak opublikowanych procedur.</div>
                    @endforelse
                </div></div>
        </div>
    </div>
</x-layouts.app>
