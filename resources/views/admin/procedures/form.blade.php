<x-layouts.app title="Nowa procedura">
    <form method="POST" action="{{ route('admin.procedures.store') }}" class="card" novalidate>@csrf
        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-md-6"><label class="form-label required" for="title">Tytuł</label><input id="title" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror"><x-field-error name="title"/></div>
                <div class="col-md-3"><label class="form-label required" for="category">Kategoria</label><input id="category" name="category" value="{{ old('category') }}" class="form-control @error('category') is-invalid @enderror"><x-field-error name="category"/></div>
                <div class="col-md-3"><label class="form-label" for="visibility">Widoczność</label><select id="visibility" name="visibility" class="form-select"><option value="all">wszyscy pracownicy</option><option value="management">kadra zarządzająca</option></select></div>
            </div>
            @include('admin.procedures._fields')
        </div>
        <div class="card-footer"><button class="btn btn-primary">Zapisz wersję roboczą</button></div>
    </form>
</x-layouts.app>
