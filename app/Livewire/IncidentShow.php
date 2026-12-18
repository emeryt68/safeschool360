<?php

namespace App\Livewire;

use App\Enums\IncidentStatus;
use App\Enums\Priority;
use App\Livewire\Concerns\FocusesFirstError;
use App\Models\Incident;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Incidents\AttachmentService;
use App\Modules\Incidents\IncidentService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** F-11, F-12: szczegóły, historia, dozwolone akcje z kontrolą wersji. */
#[Layout('components.layouts.app')]
class IncidentShow extends Component
{
    use FocusesFirstError, WithFileUploads;

    #[Locked]
    public string $publicId;

    #[Locked]
    public int $version;

    public string $reason = '';

    public string $targetStatus = '';

    public ?int $assigneeId = null;

    public ?int $newPriority = null;

    public string $comment = '';

    public $photo = null;

    public ?string $conflict = null;

    public function mount(Incident $incident): void
    {
        $this->authorize('view', $incident); // 404 gdy brak widoczności
        $this->publicId = $incident->public_id;
        $this->version = $incident->version;
        $this->newPriority = $incident->priority->value;
        if ($incident->confidential) {
            Audit::log('incident.confidential_read', $incident); // F-22: odczyty poufnych spraw
        }
    }

    private function incident(): Incident
    {
        $i = Incident::where('public_id', $this->publicId)->firstOrFail();
        $this->authorize('view', $i);

        return $i;
    }

    private function run(callable $fn, string $ok): void
    {
        $this->conflict = null;
        try {
            $i = $fn($this->incident());
            if ($i instanceof Incident) {
                $this->version = $i->version;
            }
            $this->reset(['reason', 'targetStatus', 'comment', 'photo']);
            session()->flash('status', $ok);
        } catch (ConflictHttpException $e) {
            $this->conflict = $e->getMessage();
        }
    }

    public function take(IncidentService $svc): void
    {
        $this->run(fn ($i) => $svc->take(auth()->user(), $i, $this->version), 'Przyjęto zgłoszenie.');
    }

    public function changeStatus(IncidentService $svc): void
    {
        $this->validate(['targetStatus' => ['required', 'string'], 'reason' => ['nullable', 'string', 'max:2000']], ['targetStatus.required' => 'Wybierz nowy status.']);
        $target = IncidentStatus::tryFrom($this->targetStatus);
        if (! $target) {
            $this->addError('targetStatus', 'Niedozwolone przejście statusu.');

            return;
        }
        $this->run(fn ($i) => $svc->transition(auth()->user(), $i, $target, $this->reason, $this->version), 'Zmieniono status na: '.$target->label().'.');
    }

    public function assign(IncidentService $svc): void
    {
        $this->validate(['assigneeId' => ['required', 'integer'], 'reason' => ['nullable', 'string', 'max:2000']], ['assigneeId.required' => 'Wybierz realizatora.']);
        $this->run(fn ($i) => $svc->assign(auth()->user(), $i, $this->assigneeId, $this->reason, $this->version), 'Przydzielono zgłoszenie.');
    }

    public function changePriority(IncidentService $svc): void
    {
        $this->validate(['newPriority' => ['required', 'integer', 'between:1,4'], 'reason' => ['required', 'string', 'min:3', 'max:2000']], ['reason.required' => 'Podaj uzasadnienie zmiany priorytetu.']);
        $this->run(fn ($i) => $svc->changePriority(auth()->user(), $i, Priority::from($this->newPriority), $this->reason, $this->version), 'Zmieniono priorytet.');
    }

    public function addComment(IncidentService $svc): void
    {
        $this->validate(['comment' => ['required', 'string', 'min:2', 'max:2000']], ['comment.required' => 'Wpisz treść komentarza.']);
        $this->run(fn ($i) => $svc->comment(auth()->user(), $i, $this->comment), 'Dodano komentarz.');
    }

    public function uploadPhoto(AttachmentService $att): void
    {
        $this->validate(['photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:'.config('safeschool.attachments.max_kb')]]);
        $this->run(fn ($i) => $att->store(auth()->user(), $i, $this->photo), 'Dodano zdjęcie.');
    }

    public function refreshState(): void
    {
        $this->conflict = null;
        $this->version = $this->incident()->version;
    }

    public function render(IncidentService $svc)
    {
        $user = auth()->user();
        $i = $this->incident()->load(['location.floor', 'category', 'author', 'assignee', 'events.actor', 'comments.author', 'attachments']);
        $actions = Gate::getPolicyFor($i)->actionsFor($user, $i);
        $assignees = $actions['assign'] ? $svc->eligibleAssignees($i) : collect();
        $names = User::whereIn('id', $i->events->where('type', 'assignment')->flatMap(fn ($e) => [$e->old_value, $e->new_value])->filter())->pluck('name', 'id');

        return view('livewire.incident-show', compact('i', 'actions', 'assignees', 'names'))->title('Zgłoszenie '.$i->number);
    }
}
