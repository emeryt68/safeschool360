<x-layouts.app title="Procedury bezpieczeństwa">
    <form class="card mb-3" method="GET" role="search"><div class="card-body d-flex gap-2">
        <label class="visually-hidden" for="pq">Szukaj procedury</label>
        <input id="pq" name="q" type="search" value="{{ $q }}" class="form-control" placeholder="Szukaj po tytule lub kategorii">
        <button class="btn btn-primary">Szukaj</button>
    </div></form>
    @forelse ($procedures as $cat => $items)
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ $cat }}</h3></div>
            <div class="list-group list-group-flush">
                @foreach ($items as $p)
                    <a href="{{ route('procedures.show', $p) }}" class="list-group-item list-group-item-action d-flex flex-wrap gap-2">
                        <span>{{ $p->title }}</span>
                        <span class="ms-auto text-secondary small">wersja {{ $p->published->version }} · opublikowano @dt($p->published->published_at)</span>
                    </a>
                @endforeach
            </div>
        </div>
    @empty
        <div class="empty"><p class="empty-title">Brak procedur</p></div>
    @endforelse
</x-layouts.app>
