<?php

namespace App\Policies;

use App\Enums\IncidentStatus;
use App\Enums\Role;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * F-01: domyślnie odmowa. Brak widoczności → 404 (nie ujawnia istnienia obiektu).
 * Każda metoda sprawdza aktywność konta, rolę, przypisanie i zakres kategorii.
 */
class IncidentPolicy
{
    public function create(User $user): bool
    {
        return $user->isActive() && $user->hasRoleEnum(Role::Teacher, Role::Handler, Role::Principal, Role::Coordinator);
    }

    public function view(User $user, Incident $incident): Response
    {
        return $incident->isVisibleTo($user) ? Response::allow() : Response::denyAsNotFound();
    }

    public function coordinates(User $user, Incident $incident): bool
    {
        return in_array($incident->category_id, $user->coordinatedCategoryIds(), true);
    }

    public function isAssignee(User $user, Incident $incident): bool
    {
        return $user->isActive() && $user->hasRoleEnum(Role::Handler, Role::Principal, Role::Coordinator)
            && $incident->assignee_id === $user->id;
    }

    /** Przejęcie atomowe Nowe → Przyjęte przez uprawnionego realizatora. */
    public function take(User $user, Incident $incident): bool
    {
        return $incident->status === IncidentStatus::New && $incident->assignee_id === null
            && (in_array($incident->category_id, $user->handledCategoryIds(), true) || $this->coordinates($user, $incident));
    }

    public function assign(User $user, Incident $incident): bool
    {
        return $incident->status->isOpen() && $incident->status !== IncidentStatus::Resolved && $this->coordinates($user, $incident);
    }

    public function changePriority(User $user, Incident $incident): bool
    {
        return $incident->status->isOpen() && $this->coordinates($user, $incident);
    }

    public function transition(User $user, Incident $incident, IncidentStatus $target): bool
    {
        $rule = $incident->status->transitions()[$target->value] ?? null;

        return match ($rule['actor'] ?? null) {
            'handler' => $this->isAssignee($user, $incident),
            'coordinator' => $this->coordinates($user, $incident),
            default => false,
        };
    }

    public function comment(User $user, Incident $incident): bool
    {
        return $incident->status->isOpen() && $incident->isVisibleTo($user)
            && ($incident->author_id === $user->id || $incident->assignee_id === $user->id || $this->coordinates($user, $incident));
    }

    public function attach(User $user, Incident $incident): bool
    {
        return $incident->category->photos_allowed && $this->comment($user, $incident)
            && $incident->attachments()->count() < config('safeschool.attachments.max_files');
    }

    /** @return array<string, bool|array> dozwolone akcje – dla UI i GET /api/v1/incidents/{id} */
    public function actionsFor(User $user, Incident $incident): array
    {
        $targets = [];
        foreach (array_keys($incident->status->transitions()) as $t) {
            if ($this->transition($user, $incident, IncidentStatus::from($t))) {
                $targets[] = $t;
            }
        }

        return [
            'take' => $this->take($user, $incident),
            'assign' => $this->assign($user, $incident),
            'change_priority' => $this->changePriority($user, $incident),
            'comment' => $this->comment($user, $incident),
            'attach' => $this->attach($user, $incident),
            'transitions' => $targets,
        ];
    }
}
