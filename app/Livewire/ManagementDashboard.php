<?php

namespace App\Livewire;

use App\Enums\IncidentStatus;
use App\Models\Category;
use App\Models\Incident;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F-21: liczniki w zakresie dostępu (ta sama kwerenda co lista – licznik = wynik listy z tym samym filtrem),
 * zakres dat wg czasu utworzenia, kolejka spraw nieprzydzielonych.
 */
#[Layout('components.layouts.app', ['title' => 'Pulpit zarządzania'])]
class ManagementDashboard extends Component
{
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $category = '';

    public function render()
    {
        $user = auth()->user();
        $this->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'category' => ['nullable', 'integer']]);
        $filters = $this->only(['from', 'to', 'category']);
        $base = fn () => IncidentList::applyFilters(Incident::visibleTo($user), $filters + ['scope' => 'coordinated'], $user);

        $counters = [];
        foreach (IncidentStatus::counterGroups() as $label => $statuses) {
            $values = array_map(fn ($s) => $s->value, $statuses);
            $counters[] = ['label' => $label, 'count' => $base()->whereIn('status', $values)->count(), 'status' => implode(',', $values)];
        }
        $unassigned = $base()->whereNull('assignee_id')->whereIn('status', [IncidentStatus::New->value])
            ->with(['category', 'location'])->orderByDesc('priority')->oldest()->limit(50)->get();

        return view('livewire.management-dashboard', [
            'counters' => $counters,
            'unassigned' => $unassigned,
            'categories' => Category::whereIn('id', $user->coordinatedCategoryIds())->get(),
        ]);
    }
}
