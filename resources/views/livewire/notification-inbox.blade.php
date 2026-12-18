<div class="card">
    <div class="card-header flex-wrap gap-2">
        <div class="btn-group" role="group" aria-label="Filtr">
            @foreach (['' => 'Wszystkie', 'unread' => 'Nieprzeczytane', 'read' => 'Przeczytane'] as $k => $l)
                <button type="button" class="btn {{ $filter === $k ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="$set('filter', '{{ $k }}')" aria-pressed="{{ $filter === $k ? 'true' : 'false' }}">{{ $l }}</button>
            @endforeach
        </div>
        <button class="btn btn-link ms-auto" wire:click="markAllRead">Oznacz wszystkie jako przeczytane</button>
    </div>
    @if ($items->isEmpty())
        <div class="empty"><p class="empty-title">Brak powiadomień</p></div>
    @else
        <div class="list-group list-group-flush" aria-live="polite">
            @foreach ($items as $n)
                <a href="{{ route('notifications.open', $n) }}" class="list-group-item list-group-item-action d-flex gap-2 {{ $n->read_at ? '' : 'fw-bold' }}" wire:key="{{ $n->public_id }}">
                    <span aria-hidden="true">{{ $n->read_at ? '○' : '●' }}</span>
                    <span>{{ $n->label() }}@if($n->incident) – {{ $n->incident->number }}@endif
                        <span class="visually-hidden">{{ $n->read_at ? '(przeczytane)' : '(nieprzeczytane)' }}</span></span>
                    <span class="ms-auto text-secondary small fw-normal text-nowrap">@dt($n->created_at)</span>
                </a>
            @endforeach
        </div>
        <div class="card-footer">{{ $items->links() }}</div>
    @endif
    <p class="small text-secondary p-3 mb-0">Oznaczenie jako przeczytane nie oznacza przyjęcia zgłoszenia.</p>
</div>
