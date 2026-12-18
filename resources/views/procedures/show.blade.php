<x-layouts.app :title="$p->title">
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card"><div class="card-body procedure-content">{!! $v->content !!}</div></div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3"><div class="card-body">
                <dl class="mb-0">
                    <dt>Kategoria</dt><dd>{{ $p->category }}</dd>
                    <dt>Wersja</dt><dd>{{ $v->version }}</dd>
                    <dt>Obowiązuje od</dt><dd>{{ $v->effective_from?->format('d.m.Y') ?? '—' }}</dd>
                    <dt>Opublikowano</dt><dd>@dt($v->published_at)</dd>
                    <dt>Termin przeglądu</dt><dd>{{ $v->review_at?->format('d.m.Y') ?? '—' }}</dd>
                    <dt>Źródło</dt><dd>{{ $v->source }}</dd>
                </dl>
            </div></div>
            @if ($v->offline_allowed && $p->visibility === 'all')
                <div class="card" x-data="offlineProcedures('{{ route('procedures.show', $p, false) }}', {{ $v->version }}, true)"><div class="card-body">
                    <h3 class="card-title">Dostęp offline</h3>
                    <template x-if="!saved"><button class="btn btn-outline-primary w-100" @click="save" :disabled="busy">Zapisz na tym urządzeniu</button></template>
                    <template x-if="saved"><div>
                        <p class="small mb-2">Zapisano: <span x-text="savedAt"></span>. Wersja offline może być nieaktualna.</p>
                        <p class="small text-warning" x-show="stale">Dostępna jest nowsza wersja – zapisz ponownie.</p>
                        <button class="btn btn-sm btn-outline-primary" @click="save" :disabled="busy">Aktualizuj</button>
                        <button class="btn btn-sm btn-link" @click="remove">Usuń z urządzenia</button>
                    </div></template>
                    <p class="small text-danger mt-2 mb-0" x-show="error" x-text="error"></p>
                    <p class="small text-secondary mt-2 mb-0">Po wylogowaniu zapisane procedury są usuwane.</p>
                </div></div>
            @endif
        </div>
    </div>
</x-layouts.app>
