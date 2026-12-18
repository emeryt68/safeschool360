<x-layouts.app title="Konta">
    <div class="card">
        <div class="card-header gap-2 flex-wrap">
            <form method="GET" class="d-flex gap-2"><label class="visually-hidden" for="uq">Szukaj</label>
                <input id="uq" name="q" value="{{ $q }}" type="search" class="form-control" placeholder="Imię, nazwisko lub e-mail"><button class="btn">Szukaj</button></form>
            @can('manage-accounts')<a href="{{ route('admin.users.create') }}" class="btn btn-primary ms-auto">Nowe konto</a>@endcan
        </div>
        <div class="table-responsive"><table class="table card-table table-vcenter">
            <thead><tr><th>Osoba</th><th>E-mail</th><th>Role</th><th>Status</th><th>Ostatnie logowanie</th></tr></thead>
            <tbody>@foreach ($users as $u)
                <tr><td><a href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a><div class="small text-secondary">{{ $u->job_title }}</div></td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->roles->map(fn ($r) => App\Enums\Role::from($r->name)->label())->join(', ') }}</td>
                    <td><span class="badge {{ ['active' => 'bg-green-lt', 'invited' => 'bg-blue-lt', 'blocked' => 'bg-red-lt'][$u->status] }}">{{ ['active' => 'aktywne', 'invited' => 'zaproszone', 'blocked' => 'zablokowane'][$u->status] }}</span></td>
                    <td>@dt($u->last_login_at)</td></tr>
            @endforeach</tbody>
        </table></div>
        <div class="card-footer">{{ $users->links('pagination::bootstrap-5') }}</div>
    </div>
</x-layouts.app>
