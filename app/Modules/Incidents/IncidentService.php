<?php

namespace App\Modules\Incidents;

use App\Enums\IncidentStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\Location;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Outbox\OutboxRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Reguły biznesowe zgłoszeń (F-09..F-12). Wspólne dla Livewire i kontrolerów JSON.
 * Każda zmiana: transakcja + kontrola wersji rekordu + wpis historii + zdarzenie outbox.
 */
final class IncidentService
{
    public const CONFLICT = 'Zgłoszenie zostało zmienione przez inną osobę. Odśwież widok.';

    /**
     * @param  array{location_id:string, category_id:int, priority:int, description:string, idempotency_key:string}  $data
     * @return array{0: Incident, 1: bool} [zgłoszenie, czy utworzono nowe]
     */
    public function create(User $author, array $data): array
    {
        Gate::forUser($author)->authorize('create', Incident::class);

        $location = Location::where('public_id', $data['location_id'])->where('active', true)->with('floor')->first();
        $category = Category::where('id', $data['category_id'])->where('active', true)->first();
        if (! $location || ! $category) {
            throw ValidationException::withMessages(array_filter([
                'location_id' => $location ? null : 'Wybierz lokalizację z listy.',
                'category_id' => $category ? null : 'Wybierz kategorię.',
            ]));
        }

        $priority = Priority::from((int) $data['priority']);
        $hash = hash('sha256', json_encode([$location->id, $category->id, $priority->value, trim($data['description'])]));

        if ($existing = $this->idempotent($author, $data['idempotency_key'], $hash)) {
            return [$existing, false];
        }

        try {
            $incident = DB::transaction(function () use ($author, $data, $location, $category, $priority, $hash) {
                $incident = Incident::create([
                    'number' => 'TMP-'.$data['idempotency_key'],
                    'author_id' => $author->id,
                    'location_id' => $location->id,
                    'category_id' => $category->id,
                    'confidential' => $category->confidential, // migawka poufności
                    'priority' => $priority,
                    'status' => IncidentStatus::New,
                    'description' => trim($data['description']),
                    'idempotency_key' => $data['idempotency_key'],
                    'payload_hash' => $hash,
                    'location_snapshot' => $location->snapshot(),
                ]);
                $incident->forceFill(['number' => sprintf('ZG-%s-%06d', now(config('safeschool.display_timezone'))->format('Y'), $incident->id)])->save();
                $this->event($incident, $author, 'created', null, IncidentStatus::New->value);
                OutboxRecorder::record('incident.created', ['incident_id' => $incident->id, 'actor_id' => $author->id]);

                return $incident;
            });
        } catch (QueryException $e) {
            // Wyścig dwóch żądań z tym samym kluczem: unikalność (author_id, idempotency_key).
            if ($existing = $this->idempotent($author, $data['idempotency_key'], $hash)) {
                return [$existing, false];
            }
            throw $e;
        }

        return [$incident->fresh(), true];
    }

    private function idempotent(User $author, string $key, string $hash): ?Incident
    {
        $existing = Incident::where('author_id', $author->id)->where('idempotency_key', $key)->first();
        if ($existing && ! hash_equals($existing->payload_hash, $hash)) {
            throw new ConflictHttpException('Ten klucz idempotencji użyto z inną treścią zgłoszenia.');
        }

        return $existing;
    }

    /** Nowe → Przyjęte: atomowe przejęcie przez realizatora (F-11). */
    public function take(User $user, Incident $incident, int $version): Incident
    {
        $this->authorize($user, 'take', $incident);

        return $this->mutate($incident, $version, ['assignee_id' => $user->id, 'status' => IncidentStatus::Accepted->value],
            fn (Incident $i) => [
                $this->event($i, $user, 'assignment', null, (string) $user->id),
                $this->event($i, $user, 'status', IncidentStatus::New->value, IncidentStatus::Accepted->value),
                OutboxRecorder::record('incident.assigned', ['incident_id' => $i->id, 'actor_id' => $user->id]),
            ], extraWhere: fn ($q) => $q->whereNull('assignee_id')->where('status', IncidentStatus::New->value));
    }

    /** Przydział / zmiana przydziału przez dyrekcję lub koordynatora (F-21). */
    public function assign(User $user, Incident $incident, int $assigneeId, ?string $reason, int $version): Incident
    {
        $this->authorize($user, 'assign', $incident);
        $assignee = User::find($assigneeId);
        if (! $assignee || ! $this->eligibleAssignees($incident)->contains('id', $assigneeId)) {
            throw ValidationException::withMessages(['assignee_id' => 'Wybierz aktywnego, uprawnionego realizatora.']);
        }
        $old = $incident->assignee_id;
        if ($old !== null && blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Podaj uzasadnienie zmiany przydziału.']);
        }

        $changes = ['assignee_id' => $assigneeId];
        if ($incident->status === IncidentStatus::New) {
            $changes['status'] = IncidentStatus::Accepted->value;
        }

        return $this->mutate($incident, $version, $changes, fn (Incident $i) => [
            $this->event($i, $user, 'assignment', $old ? (string) $old : null, (string) $assigneeId, $reason),
            isset($changes['status']) ? $this->event($i, $user, 'status', IncidentStatus::New->value, IncidentStatus::Accepted->value) : null,
            OutboxRecorder::record($old ? 'incident.reassigned' : 'incident.assigned', ['incident_id' => $i->id, 'actor_id' => $user->id, 'previous_assignee_id' => $old]),
            Audit::log('incident.assigned', $i, meta: ['assignee_id' => $assigneeId, 'previous' => $old]),
        ]);
    }

    public function transition(User $user, Incident $incident, IncidentStatus $target, ?string $reason, int $version): Incident
    {
        $rule = $incident->status->transitions()[$target->value] ?? null;
        if (! $rule) {
            throw ValidationException::withMessages(['target_status' => 'Niedozwolone przejście statusu.']);
        }
        $this->authorize($user, 'transition', $incident, $target);
        if ($rule['reason'] && mb_strlen(trim((string) $reason)) < 3) {
            throw ValidationException::withMessages(['reason' => match ($target) {
                IncidentStatus::Resolved => 'Opisz wykonane działania.',
                IncidentStatus::Waiting => 'Podaj powód oczekiwania.',
                default => 'Podaj uzasadnienie.',
            }]);
        }
        $from = $incident->status;
        $changes = ['status' => $target->value];
        if ($target->isTerminal()) {
            $changes['closed_at'] = now();
        }

        return $this->mutate($incident, $version, $changes, fn (Incident $i) => [
            $this->event($i, $user, 'status', $from->value, $target->value, $reason),
            OutboxRecorder::record('incident.status_changed', ['incident_id' => $i->id, 'actor_id' => $user->id]),
        ]);
    }

    public function changePriority(User $user, Incident $incident, Priority $priority, ?string $reason, int $version): Incident
    {
        $this->authorize($user, 'changePriority', $incident);
        if (mb_strlen(trim((string) $reason)) < 3) {
            throw ValidationException::withMessages(['reason' => 'Podaj uzasadnienie zmiany priorytetu.']);
        }
        $old = $incident->priority->value;

        return $this->mutate($incident, $version, ['priority' => $priority->value], fn (Incident $i) => [
            $this->event($i, $user, 'priority', (string) $old, (string) $priority->value, $reason),
        ]);
    }

    public function comment(User $user, Incident $incident, string $body): Comment
    {
        $this->authorize($user, 'comment', $incident);

        return DB::transaction(function () use ($user, $incident, $body) {
            $c = $incident->comments()->create(['author_id' => $user->id, 'body' => trim($body)]);
            $this->event($incident, $user, 'comment', null, (string) $c->id);
            OutboxRecorder::record('incident.commented', ['incident_id' => $incident->id, 'actor_id' => $user->id]);

            return $c;
        });
    }

    /** Aktywni realizatorzy/koordynatorzy uprawnieni do kategorii (F-21). */
    public function eligibleAssignees(Incident $incident)
    {
        $groupId = $incident->category->routing_group_id;

        return User::query()->where('status', User::STATUS_ACTIVE)
            ->where(function ($q) use ($groupId, $incident) {
                $q->where(fn ($h) => $h->role(Role::Handler->value)
                    ->whereHas('routingGroups', fn ($g) => $g->where('routing_groups.id', $groupId)->where('active', true)))
                    ->orWhereHas('categoryGrants', fn ($g) => $g->where('category_id', $incident->category_id));
            })->orderBy('name')->get();
    }

    private function authorize(User $user, string $ability, Incident $incident, mixed ...$args): void
    {
        $gate = Gate::forUser($user);
        $gate->authorize('view', $incident); // 404 gdy niewidoczne
        if (! $gate->allows($ability, [$incident, ...$args])) {
            throw new AuthorizationException('Brak uprawnień do tej operacji.');
        }
    }

    /** Zapis warunkowy na wersji rekordu – konflikt daje 409 (F-11). */
    private function mutate(Incident $incident, int $version, array $changes, callable $after, ?callable $extraWhere = null): Incident
    {
        return DB::transaction(function () use ($incident, $version, $changes, $after, $extraWhere) {
            $q = Incident::whereKey($incident->id)->where('version', $version);
            if ($extraWhere) {
                $extraWhere($q);
            }
            $affected = $q->update($changes + ['version' => $version + 1, 'updated_at' => now()]);
            if ($affected !== 1) {
                throw new ConflictHttpException(self::CONFLICT);
            }
            $fresh = $incident->fresh();
            $after($fresh);

            return $fresh;
        });
    }

    private function event(Incident $i, User $actor, string $type, ?string $old, ?string $new, ?string $reason = null): IncidentEvent
    {
        return IncidentEvent::create([
            'incident_id' => $i->id, 'actor_id' => $actor->id, 'type' => $type,
            'old_value' => $old, 'new_value' => $new, 'reason' => $reason ? trim($reason) : null, 'created_at' => now(),
        ]);
    }
}
