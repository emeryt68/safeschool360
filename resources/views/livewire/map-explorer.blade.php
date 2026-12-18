<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header flex-wrap gap-2">
                <ul class="nav nav-pills" role="tablist" aria-label="Kondygnacje">
                    @foreach ($floors as $f)
                        <li class="nav-item" role="presentation">
                            <button type="button" role="tab" class="nav-link {{ $floor?->id === $f->id ? 'active' : '' }}"
                                aria-selected="{{ $floor?->id === $f->id ? 'true' : 'false' }}" wire:click="setFloor({{ $f->level }})">{{ $f->name }}</button>
                        </li>
                    @endforeach
                </ul>
                <div class="ms-auto form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" id="listView" wire:model.live="listView">
                    <label class="form-check-label" for="listView">Widok listy</label>
                </div>
            </div>
            <div class="card-body">
                @if (! $mv)
                    <div class="empty"><p class="empty-title">Brak opublikowanej mapy tej kondygnacji</p></div>
                @elseif ($listView)
                    {{-- Lista dostępnych lokalizacji jako równoważna alternatywa dla mapy (F-06, N-01) --}}
                    <div class="list-group list-group-flush" role="list">
                        @foreach ($floorLocations->groupBy('type') as $type => $locs)
                            <div class="list-group-header">{{ App\Models\Location::TYPES[$type] ?? $type }}</div>
                            @foreach ($locs as $l)
                                <button type="button" role="listitem" wire:click="select('{{ $l->public_id }}')" class="list-group-item list-group-item-action d-flex {{ $selected === $l->public_id ? 'active' : '' }}">
                                    <span>{{ $l->name }} <span class="text-secondary">({{ $l->code }})</span></span>
                                    @if ($o = $open->get($l->id))<span class="badge bg-orange-lt ms-auto">● {{ $o->c }} otwarte</span>@endif
                                </button>
                            @endforeach
                        @endforeach
                    </div>
                @else
                    <div x-data="mapViewer" wire:key="map-{{ $mv->id }}">
                        <div class="ss-map" x-ref="viewport" tabindex="0" aria-label="Mapa: {{ $floor->name }}. Strzałki przesuwają, plus i minus powiększają, zero resetuje widok."
                             @wheel="wheel" @pointerdown="down" @pointermove="move" @pointerup="up" @pointercancel="up" @keydown="key">
                            <div class="ss-map-controls">
                                <button type="button" class="btn btn-sm btn-icon" @click="zoom(1.25)" aria-label="Powiększ">+</button>
                                <button type="button" class="btn btn-sm btn-icon" @click="zoom(0.8)" aria-label="Pomniejsz">−</button>
                                <button type="button" class="btn btn-sm" @click="reset()">Reset</button>
                                <span class="badge bg-white text-body align-self-center" x-text="Math.round(scale*100)+'%'" aria-live="polite"></span>
                            </div>
                            <div class="ss-map-inner" x-ref="inner" :style="{ transform }" wire:ignore.self>{!! $svg !!}</div>
                        </div>
                    </div>
                    <p class="small text-secondary mt-2 mb-0">Mapa orientacyjna – wersja {{ $mv->version }} zatwierdzona @dt($mv->approved_at). Nie zastępuje oficjalnych planów ewakuacji.
                        Obrys pomarańczowy: otwarte zgłoszenia, które możesz zobaczyć.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <label class="form-label" for="map-search">Szukaj sali lub pomieszczenia</label>
                <input id="map-search" type="search" class="form-control" placeholder="np. 107, biblioteka, sekretariat" wire:model.live.debounce.250ms="search" autocomplete="off">
                @if ($search !== '')
                    <div class="list-group list-group-flush mt-2" aria-live="polite">
                        @forelse ($results as $r)
                            <button type="button" wire:click="select('{{ $r->public_id }}')" class="list-group-item list-group-item-action">
                                {{ $r->name }} <span class="text-secondary">({{ $r->code }}, {{ $r->floor->name }})</span>
                            </button>
                        @empty
                            <div class="text-secondary small p-2">Brak wyników.</div>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>

        @if ($current)
            <div class="card" aria-live="polite">
                <div class="card-header"><h3 class="card-title">{{ $current->name }}</h3></div>
                <div class="card-body">
                    <dl class="row mb-3">
                        <dt class="col-5">Numer</dt><dd class="col-7">{{ $current->code }}</dd>
                        <dt class="col-5">Kondygnacja</dt><dd class="col-7">{{ $current->floor->name }}</dd>
                        <dt class="col-5">Typ</dt><dd class="col-7">{{ $current->typeLabel() }}</dd>
                    </dl>
                    @if ($currentIncidents->isNotEmpty())
                        <h4 class="h5">Otwarte zgłoszenia</h4>
                        <ul class="list-unstyled ss-marker-list">
                            @foreach ($currentIncidents as $i)
                                <li class="mb-1"><a href="{{ route('incidents.show', $i) }}">{{ $i->number }}</a>
                                    <span class="badge {{ $i->status->badge() }}">{{ $i->status->icon() }} {{ $i->status->label() }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    @can('create', App\Models\Incident::class)
                        <a href="{{ route('incidents.create', ['location' => $current->public_id]) }}" class="btn btn-primary w-100">Zgłoś zdarzenie w tym miejscu</a>
                    @endcan
                </div>
            </div>
        @else
            <div class="card"><div class="card-body text-secondary">Wybierz pomieszczenie na mapie, z listy lub wyszukiwarki.</div></div>
        @endif
    </div>
</div>
