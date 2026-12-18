<x-layouts.guest title="Kody odzyskiwania">
    <h1 class="h2 mb-3">Zapisz kody odzyskiwania</h1>
    <p>Każdy kod działa jeden raz. Przechowuj je w bezpiecznym miejscu – nie pokażemy ich ponownie.</p>
    <ul class="list-unstyled font-monospace row g-2 mb-3">
        @foreach ($codes as $c)<li class="col-6">{{ $c }}</li>@endforeach
    </ul>
    <a href="{{ route('dashboard') }}" class="btn btn-primary w-100">Zapisałem kody – przejdź dalej</a>
</x-layouts.guest>
