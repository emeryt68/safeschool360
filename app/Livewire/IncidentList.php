<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Incident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** F-12: paginacja 25, od najnowszych, filtry statusu, kategorii, priorytetu i okresu – tylko rekordy dostępne. */
#[Layout('components.layouts.app', ['title' => 'Zgłoszenia'])]
class IncidentList extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url]
    public string $status = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $priority = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $scope = '';

    public function updating($name): void
    {
        if ($name !== 'page') {
            $this->resetPage();
        }
    }

    public static function applyFilters(Builder $q, array $f, User $user): Builder
    {
        $tz = config('safeschool.display_timezone');

        return $q
            ->when($f['status'] ?? '', fn ($w, $s) => $w->whereIn('status', explode(',', $s)))
            ->when($f['category'] ?? '', fn ($w, $c) => $w->where('category_id', (int) $c))
            ->when($f['priority'] ?? '', fn ($w, $p) => $w->where('priority', (int) $p))
            ->when($f['from'] ?? '', fn ($w, $d) => $w->where('created_at', '>=', CarbonImmutable::parse($d, $tz)->startOfDay()->utc()))
            ->when($f['to'] ?? '', fn ($w, $d) => $w->where('created_at', '<=', CarbonImmutable::parse($d, $tz)->endOfDay()->utc()))
            ->when(($f['scope'] ?? '') === 'mine', fn ($w) => $w->where('author_id', $user->id))
            ->when(($f['scope'] ?? '') === 'assigned', fn ($w) => $w->where('assignee_id', $user->id))
            ->when(($f['scope'] ?? '') === 'coordinated', fn ($w) => $w->whereIn('category_id', $user->coordinatedCategoryIds()));
    }

    public function render()
    {
        $user = auth()->user();
        $this->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
            'status' => ['nullable', 'regex:/^[a-z_,]*$/'], 'category' => ['nullable', 'integer'], 'priority' => ['nullable', 'integer'],
        ]);
        $q = self::applyFilters(Incident::visibleTo($user), $this->only(['status', 'category', 'priority', 'from', 'to', 'scope']), $user);

        return view('livewire.incident-list', [
            'incidents' => $q->with(['category', 'location.floor', 'assignee'])->latest()->latest('id')->paginate(config('safeschool.incidents_per_page')),
            'total' => (clone $q)->count(),
            'categories' => Category::orderBy('id')->get(),
        ]);
    }
}
