<x-layouts.app title="Procedury – redakcja i historia">
    @can('publish-procedures')<div class="mb-3"><a href="{{ route('admin.procedures.create') }}" class="btn btn-primary">Nowa procedura</a></div>@endcan
    <div class="card"><div class="table-responsive"><table class="table card-table table-vcenter">
        <thead><tr><th>Tytuł</th><th>Kategoria</th><th>Widoczność</th><th>Opublikowana</th><th>Wersje</th></tr></thead>
        <tbody>@foreach ($procedures as $p)
            @php $pub = $p->versions->firstWhere('state', 'published'); @endphp
            <tr><td><a href="{{ route('admin.procedures.show', $p) }}">{{ $p->title }}</a></td><td>{{ $p->category }}</td>
                <td>{{ $p->visibility === 'all' ? 'wszyscy pracownicy' : 'kadra zarządzająca' }}</td>
                <td>{{ $pub ? 'v'.$pub->version : '—' }}</td><td>{{ $p->versions->count() }}</td></tr>
        @endforeach</tbody>
    </table></div></div>
</x-layouts.app>
