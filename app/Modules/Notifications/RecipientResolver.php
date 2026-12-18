<?php

namespace App\Modules\Notifications;

use App\Enums\Role;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * F-13: odbiorcy = autor, aktualny realizator i uprawniony koordynator zgodnie z regułami kategorii.
 * Uprawnienia sprawdzane w chwili wysyłki (nie w chwili zdarzenia).
 *
 * @return Collection<int, array{user: User, type: string}>
 */
final class RecipientResolver
{
    public function resolve(string $eventType, Incident $incident, ?int $actorId, ?int $previousAssigneeId = null): Collection
    {
        $incident->loadMissing('category.routingGroup');
        $out = collect();
        $add = function (?User $u, string $type) use (&$out, $actorId) {
            if ($u && $u->id !== $actorId && $u->isActive() && ! $out->has($u->id)) {
                $out->put($u->id, ['user' => $u, 'type' => $type]);
            }
        };

        $coordinators = User::where('status', User::STATUS_ACTIVE)
            ->role([Role::Principal->value, Role::Coordinator->value])
            ->whereHas('categoryGrants', fn ($q) => $q->where('category_id', $incident->category_id))->get();

        switch ($eventType) {
            case 'incident.created':
                $group = $incident->category->routingGroup;
                $handlers = $group && $group->active
                    ? $group->users()->where('status', User::STATUS_ACTIVE)->role(Role::Handler->value)->get()
                    : collect();
                if ($handlers->isEmpty()) {
                    // Brak aktywnego odbiorcy → kolejka koordynatora + sygnał błędu konfiguracji (bez treści).
                    $coordinators->each(fn ($u) => $add($u, 'routing_error'));
                    logger()->warning('routing.no_active_recipient', ['category_id' => $incident->category_id]);
                } else {
                    $handlers->each(fn ($u) => $add($u, 'new_in_queue'));
                    $coordinators->each(fn ($u) => $add($u, 'new_in_queue'));
                }
                break;
            case 'incident.assigned':
            case 'incident.reassigned':
                $add($incident->assignee, 'assigned');
                if ($previousAssigneeId) {
                    $add(User::find($previousAssigneeId), 'reassigned');
                }
                $add($incident->author, 'status_changed');
                break;
            case 'incident.status_changed':
                $add($incident->author, 'status_changed');
                $add($incident->assignee, 'status_changed');
                $coordinators->each(fn ($u) => $add($u, 'status_changed'));
                break;
            case 'incident.commented':
                $add($incident->author, 'commented');
                $add($incident->assignee, 'commented');
                $coordinators->each(fn ($u) => $add($u, 'commented'));
                break;
        }

        // Ostateczny filtr: tylko osoby, które mogą odczytać zgłoszenie.
        return $out->filter(fn ($r) => $incident->isVisibleTo($r['user']))->values();
    }
}
