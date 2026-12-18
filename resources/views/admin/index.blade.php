<x-layouts.app title="Administracja">
    <div class="row row-cards">
        @can('view-accounts')<div class="col-md-4"><a href="{{ route('admin.users.index') }}" class="card card-link"><div class="card-body">
            <h3 class="card-title">Konta</h3><p class="text-secondary mb-0">Aktywne: {{ $users['active'] ?? 0 }} · zaproszone: {{ $users['invited'] ?? 0 }} · zablokowane: {{ $users['blocked'] ?? 0 }}</p></div></a></div>@endcan
        @can('manage-config')<div class="col-md-4"><a href="{{ route('admin.config') }}" class="card card-link"><div class="card-body">
            <h3 class="card-title">Słowniki i konfiguracja</h3><p class="text-secondary mb-0">Kategorie, grupy odbiorców, lokalizacje</p></div></a></div>@endcan
        <div class="col-md-4"><a href="{{ route('admin.maps.index') }}" class="card card-link"><div class="card-body">
            <h3 class="card-title">Mapy</h3><p class="text-secondary mb-0">Wersje robocze do zatwierdzenia: {{ $drafts }}</p></div></a></div>
        @can('view-procedure-history')<div class="col-md-4"><a href="{{ route('admin.procedures.index') }}" class="card card-link"><div class="card-body">
            <h3 class="card-title">Procedury</h3><p class="text-secondary mb-0">Redakcja, publikacja, historia</p></div></a></div>@endcan
        @can('view-audit')<div class="col-md-4"><a href="{{ route('admin.audit') }}" class="card card-link"><div class="card-body">
            <h3 class="card-title">Audyt</h3><p class="text-secondary mb-0">Rejestr operacji</p></div></a></div>@endcan
        @can('manage-config')<div class="col-md-4"><div class="card"><div class="card-body">
            <h3 class="card-title">Stan techniczny</h3>
            <p class="mb-0 small">Outbox zaległy &gt; 5 min: <strong>{{ $outboxPending }}</strong> · błędy końcowe: <strong>{{ $outboxFailed }}</strong> · failed_jobs: <strong>{{ $failedJobs }}</strong></p></div></div></div>@endcan
    </div>
</x-layouts.app>
