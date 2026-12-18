<div class="row justify-content-center">
    <div class="col-lg-8">
        @if ($created)
            <div class="alert alert-success" role="status" tabindex="-1" x-init="$el.focus()">
                <h3 class="alert-title">Zgłoszenie zapisane</h3>
                Numer <strong>{{ $created['number'] }}</strong>, status: <strong>{{ $created['status'] }}</strong>.
                Zgłoszenie trafiło do systemu – nie jest to potwierdzenie przybycia pomocy.
                <div class="mt-2"><a href="{{ $created['url'] }}" class="btn btn-sm btn-success">Zobacz zgłoszenie</a></div>
            </div>
        @endif

        <div wire:offline class="alert alert-warning" role="alert">
            Brak połączenia. Zgłoszenie <strong>nie zostało wysłane</strong>. Formularz pozostaje na tej karcie – po odzyskaniu sieci kliknij „Wyślij” ponownie.
            W razie pilnego zdarzenia stosuj kanały obowiązujące w szkole.
        </div>

        <form wire:submit="submit" class="card" novalidate
              x-data x-on:validation-failed.window="$nextTick(() => $el.querySelector('.is-invalid')?.focus())">
            <div class="card-body">
                @if ($help)
                    <div class="alert alert-info">Prośba o pomoc ma domyślnie priorytet <strong>P3 pilny</strong>. Wybierz kategorię i opisz sytuację.</div>
                @endif

                <div class="mb-3">
                    <label class="form-label required" for="locationSearch">Lokalizacja</label>
                    @if ($location)
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-blue-lt fs-5">{{ $location->name }} ({{ $location->code }}) – {{ $location->floor->name }}</span>
                            <button type="button" class="btn btn-sm btn-link" wire:click="$set('location_id', null)">Zmień</button>
                        </div>
                    @else
                        <input id="locationSearch" type="search" class="form-control @error('location_id') is-invalid @enderror" placeholder="Wpisz numer sali lub nazwę, np. 107, WC, sekretariat"
                               wire:model.live.debounce.250ms="locationSearch" autocomplete="off" aria-describedby="location_id-error">
                        @if ($locResults->isNotEmpty())
                            <div class="list-group mt-1">
                                @foreach ($locResults as $r)
                                    <button type="button" class="list-group-item list-group-item-action" wire:click="pickLocation('{{ $r->public_id }}')">{{ $r->name }} <span class="text-secondary">({{ $r->code }}, {{ $r->floor->name }})</span></button>
                                @endforeach
                            </div>
                        @endif
                        <div class="form-hint">Lub wybierz pomieszczenie na <a href="{{ route('map') }}">mapie</a>.</div>
                    @endif
                    <x-field-error name="location_id"/>
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label required">Kategoria</legend>
                    <div class="row g-2">
                        @foreach ($categories as $c)
                            <div class="col-sm-6">
                                <label class="form-selectgroup-item w-100">
                                    <input type="radio" name="category_id" value="{{ $c->id }}" class="form-selectgroup-input @error('category_id') is-invalid @enderror" wire:model.live="category_id">
                                    <span class="form-selectgroup-label d-flex">{{ $c->name }} @if($c->confidential)<span class="badge bg-purple-lt ms-auto">poufne</span>@endif</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <x-field-error name="category_id"/>
                </fieldset>

                <div class="mb-3">
                    <label class="form-label required" for="priority">Priorytet</label>
                    <select id="priority" class="form-select" wire:model.live="priority">
                        @foreach (App\Enums\Priority::cases() as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach
                    </select>
                    @if ($priority === 4)
                        <div class="alert alert-danger mt-2 mb-0" role="alert">
                            <strong>Zagrożenie życia lub zdrowia?</strong> Dzwoń pod numer <a href="tel:112" class="alert-link">112</a> i stosuj
                            <a href="{{ route('procedures.index') }}" class="alert-link">procedury szkoły</a>. Zgłoszenie możesz wysłać równolegle.
                        </div>
                    @endif
                </div>

                <div class="mb-3">
                    <label class="form-label required" for="description">Opis</label>
                    <textarea id="description" rows="4" maxlength="2000" class="form-control @error('description') is-invalid @enderror" wire:model="description" aria-describedby="description-hint description-error"></textarea>
                    <div class="form-hint" id="description-hint">10–2000 znaków. Nie podawaj nazwisk uczniów ani diagnoz.</div>
                    <x-field-error name="description"/>
                </div>

                @if ($photosAllowed)
                    <div class="mb-3">
                        <label class="form-label" for="photos">Zdjęcia (opcjonalnie, do 3 × 5 MB)</label>
                        <input id="photos" type="file" multiple accept="image/jpeg,image/png,image/webp" class="form-control @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror" wire:model="photos">
                        <x-field-error name="photos"/>
                        @foreach ($errors->get('photos.*') as $msgs)<div class="invalid-feedback d-block">{{ $msgs[0] }}</div>@endforeach
                    </div>
                @endif
            </div>
            <div class="card-footer d-flex align-items-center gap-2">
                <button class="btn btn-primary" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Wyślij zgłoszenie</span>
                    <span wire:loading wire:target="submit">Wysyłanie…</span>
                </button>
                <span class="text-secondary small">Autor, czas, numer i status nadaje system.</span>
            </div>
        </form>
    </div>
</div>
