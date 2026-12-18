@php
    $evLabel = function ($e) use ($names) {
        return match ($e->type) {
            'created' => 'Utworzono zgłoszenie',
            'status' => 'Status: '.App\Enums\IncidentStatus::from($e->old_value ?? 'new')->label().' → '.App\Enums\IncidentStatus::from($e->new_value)->label(),
            'priority' => 'Priorytet: P'.$e->old_value.' → P'.$e->new_value,
            'assignment' => 'Przydział: '.($e->old_value ? ($names[$e->old_value] ?? '—') : '—').' → '.($names[$e->new_value] ?? '—'),
            'comment' => 'Dodano komentarz',
            default => $e->type,
        };
    };
@endphp
<div class="row g-3">
    <div class="col-lg-8">
        @if ($conflict)
            <div class="alert alert-warning" role="alert">{{ $conflict }} <button type="button" wire:click="refreshState" class="btn btn-sm btn-warning ms-2">Odśwież</button></div>
        @endif
        @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif

        <div class="card mb-3">
            <div class="card-header flex-wrap gap-2">
                <h3 class="card-title">{{ $i->number }}</h3>
                <span class="badge {{ $i->status->badge() }}">{{ $i->status->icon() }} {{ $i->status->label() }}</span>
                <span class="badge {{ $i->priority->badge() }}">{{ $i->priority->label() }}</span>
                @if ($i->confidential)<span class="badge bg-purple-lt">Poufne</span>@endif
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-4">Kategoria</dt><dd class="col-sm-8">{{ $i->category->name }}</dd>
                    <dt class="col-sm-4">Lokalizacja</dt><dd class="col-sm-8">{{ $i->location_snapshot['name'] }} ({{ $i->location_snapshot['code'] }}), {{ $i->location_snapshot['floor'] }}
                        @if ($i->location->active)<a class="ms-1" href="{{ route('map', ['floor' => $i->location->floor->level, 'loc' => $i->location->public_id]) }}">pokaż na mapie</a>@endif</dd>
                    <dt class="col-sm-4">Zgłaszający</dt><dd class="col-sm-8">{{ $i->author->name }}</dd>
                    <dt class="col-sm-4">Realizator</dt><dd class="col-sm-8">{{ $i->assignee?->name ?? 'nieprzydzielone' }}</dd>
                    <dt class="col-sm-4">Utworzono</dt><dd class="col-sm-8">@dt($i->created_at)</dd>
                </dl>
                <h4 class="h5">Opis</h4>
                <p class="mb-0" style="white-space: pre-line">{{ $i->description }}</p>
            </div>
        </div>

        @if ($i->attachments->isNotEmpty())
            <div class="card mb-3"><div class="card-header"><h3 class="card-title">Zdjęcia</h3></div>
                <div class="card-body d-flex flex-wrap gap-2">
                    @foreach ($i->attachments as $a)
                        <a href="{{ route('attachments.show', $a) }}" target="_blank" rel="noopener"><img src="{{ route('attachments.show', $a) }}" alt="Zdjęcie do zgłoszenia {{ $loop->iteration }}" style="max-width: 160px; max-height: 120px" class="rounded border"></a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Komentarze</h3></div>
            <div class="card-body">
                @forelse ($i->comments as $c)
                    <div class="mb-3"><strong>{{ $c->author->name }}</strong> <span class="text-secondary small">@dt($c->created_at)</span>
                        <div style="white-space: pre-line">{{ $c->body }}</div></div>
                @empty
                    <p class="text-secondary">Brak komentarzy.</p>
                @endforelse
                @if ($actions['comment'])
                    <form wire:submit="addComment" novalidate x-data x-on:validation-failed.window="$nextTick(() => $el.querySelector('.is-invalid')?.focus())">
                        <label class="form-label" for="comment">Dodaj komentarz</label>
                        <textarea id="comment" class="form-control @error('comment') is-invalid @enderror" rows="2" maxlength="2000" wire:model="comment"></textarea>
                        <x-field-error name="comment"/>
                        <button class="btn btn-outline-primary mt-2" wire:loading.attr="disabled">Dodaj</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Historia</h3></div>
            <div class="card-body">
                <ul class="ss-history p-0 mb-0 ps-3">
                    @foreach ($i->events as $e)
                        <li><span class="text-secondary small">@dt($e->created_at)</span> · <strong>{{ $e->actor?->name ?? 'system' }}</strong><br>{{ $evLabel($e) }}
                            @if ($e->reason)<div class="text-secondary">„{{ $e->reason }}”</div>@endif</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card" x-data x-on:validation-failed.window="$nextTick(() => $el.querySelector('.is-invalid')?.focus())">
            <div class="card-header"><h3 class="card-title">Działania</h3></div>
            <div class="card-body">
                @php $any = $actions['take'] || $actions['assign'] || $actions['transitions'] || $actions['change_priority'] || $actions['attach']; @endphp
                @unless ($any)<p class="text-secondary mb-0">Brak dostępnych działań. @if($i->status->isTerminal()) Sprawa jest zakończona – w razie potrzeby utwórz nowe zgłoszenie. @endif</p>@endunless

                @if ($actions['take'])
                    <button class="btn btn-primary w-100 mb-3" wire:click="take" wire:loading.attr="disabled">Przyjmij zgłoszenie</button>
                @endif

                @if ($actions['transitions'])
                    <form wire:submit="changeStatus" class="mb-3" novalidate>
                        <label class="form-label" for="targetStatus">Zmień status</label>
                        <select id="targetStatus" class="form-select @error('targetStatus') is-invalid @enderror" wire:model="targetStatus">
                            <option value="">— wybierz —</option>
                            @foreach ($actions['transitions'] as $t)<option value="{{ $t }}">{{ App\Enums\IncidentStatus::from($t)->label() }}</option>@endforeach
                        </select>
                        <x-field-error name="targetStatus"/>
                        <label class="form-label mt-2" for="reason">Uzasadnienie / opis działań</label>
                        <textarea id="reason" class="form-control @error('reason') is-invalid @enderror" rows="2" maxlength="2000" wire:model="reason"></textarea>
                        <x-field-error name="reason"/>
                        <button class="btn btn-outline-primary w-100 mt-2" wire:loading.attr="disabled">Zapisz status</button>
                    </form>
                @endif

                @if ($actions['assign'])
                    <form wire:submit="assign" class="mb-3" novalidate>
                        <label class="form-label" for="assigneeId">Przydziel realizatora</label>
                        <select id="assigneeId" class="form-select @error('assigneeId') is-invalid @enderror" wire:model="assigneeId">
                            <option value="">— wybierz —</option>
                            @foreach ($assignees as $a)<option value="{{ $a->id }}">{{ $a->name }}{{ $a->job_title ? ' – '.$a->job_title : '' }}</option>@endforeach
                        </select>
                        <x-field-error name="assigneeId"/>
                        @if ($i->assignee_id)<div class="form-hint">Zmiana przydziału wymaga uzasadnienia (pole wyżej lub poniżej).</div>
                            <textarea class="form-control mt-1" rows="2" wire:model="reason" aria-label="Uzasadnienie zmiany przydziału"></textarea>@endif
                        <button class="btn btn-outline-primary w-100 mt-2" wire:loading.attr="disabled">Przydziel</button>
                    </form>
                @endif

                @if ($actions['change_priority'])
                    <form wire:submit="changePriority" class="mb-3" novalidate>
                        <label class="form-label" for="newPriority">Priorytet</label>
                        <select id="newPriority" class="form-select" wire:model="newPriority">
                            @foreach (App\Enums\Priority::cases() as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach
                        </select>
                        <textarea class="form-control mt-1 @error('reason') is-invalid @enderror" rows="2" placeholder="Uzasadnienie" wire:model="reason" aria-label="Uzasadnienie zmiany priorytetu"></textarea>
                        <button class="btn btn-outline-secondary w-100 mt-2" wire:loading.attr="disabled">Zmień priorytet</button>
                    </form>
                @endif

                @if ($actions['attach'])
                    <form wire:submit="uploadPhoto" novalidate>
                        <label class="form-label" for="photo">Dodaj zdjęcie (JPEG/PNG/WebP, 5 MB)</label>
                        <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('photo') is-invalid @enderror" wire:model="photo">
                        <x-field-error name="photo"/>
                        <button class="btn btn-outline-secondary w-100 mt-2" wire:loading.attr="disabled">Wyślij zdjęcie</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
