<?php

namespace App\Jobs;

use App\Events\InboxUpdated;
use App\Models\InboxNotification;
use App\Models\Incident;
use App\Models\Outbox;
use App\Modules\Notifications\RecipientResolver;
use App\Modules\Notifications\WebPushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * F-15: worker po zatwierdzeniu transakcji; deduplikacja (user_id, event_id);
 * 3 ponowienia po 30 s, 2 min, 10 min; błąd końcowy → failed_jobs + sygnał techniczny.
 */
class ProcessOutboxEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public int $outboxId) {}

    public function backoff(): array
    {
        return config('safeschool.outbox_backoff');
    }

    public function handle(RecipientResolver $resolver, WebPushSender $push): void
    {
        $event = Outbox::find($this->outboxId);
        if (! $event || $event->processed_at) {
            return; // już obsłużone – idempotencja
        }
        $event->increment('attempts');
        $incident = Incident::with(['author', 'assignee', 'category'])->find($event->payload['incident_id'] ?? 0);

        if ($incident) {
            $recipients = $resolver->resolve($event->type, $incident, $event->payload['actor_id'] ?? null, $event->payload['previous_assignee_id'] ?? null);
            foreach ($recipients as $r) {
                $inserted = InboxNotification::query()->insertOrIgnore([
                    'public_id' => $pid = (string) str()->ulid(),
                    'user_id' => $r['user']->id,
                    'event_id' => $event->event_id,
                    'type' => $r['type'],
                    'incident_id' => $incident->id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if (! $inserted) {
                    continue; // duplikat przy ponowieniu
                }
                rescue(fn () => broadcast(new InboxUpdated($r['user']->id, $pid)), report: false);
                rescue(fn () => $push->send($r['user']), report: true);
            }
        }

        $event->forceFill(['processed_at' => now(), 'last_error' => null])->save();
    }

    public function failed(Throwable $e): void
    {
        Outbox::whereKey($this->outboxId)->update(['failed_at' => now(), 'last_error' => mb_substr(class_basename($e), 0, 250)]);
        logger()->critical('outbox.failed', ['outbox_id' => $this->outboxId]); // sygnał techniczny, bez treści
    }
}
