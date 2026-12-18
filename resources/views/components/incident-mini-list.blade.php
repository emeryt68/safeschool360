@props(['items', 'empty'])
<div class="list-group list-group-flush">
    @forelse ($items as $i)
        <a href="{{ route('incidents.show', $i) }}" class="list-group-item list-group-item-action d-flex flex-wrap gap-2 align-items-center">
            <strong>{{ $i->number }}</strong>
            <span class="badge {{ $i->status->badge() }}">{{ $i->status->icon() }} {{ $i->status->label() }}</span>
            <span class="text-secondary small">{{ $i->category->name }} · {{ $i->location_snapshot['name'] ?? '' }}</span>
        </a>
    @empty
        <div class="list-group-item text-secondary">{{ $empty }}</div>
    @endforelse
</div>
