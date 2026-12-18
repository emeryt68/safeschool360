<?php

namespace App\Modules\Outbox;

use App\Jobs\ProcessOutboxEvent;
use App\Models\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transakcyjny outbox (F-15): zdarzenie zapisywane w tej samej transakcji co zmiana
 * zgłoszenia; worker uruchamiany dopiero po zatwierdzeniu transakcji.
 */
final class OutboxRecorder
{
    /** @param array{incident_id:int, actor_id:?int} $payload tylko identyfikatory, bez treści */
    public static function record(string $type, array $payload): Outbox
    {
        $event = Outbox::create([
            'event_id' => (string) Str::ulid(),
            'type' => $type,
            'payload' => $payload,
            'available_at' => now(),
        ]);

        // Awaria kolejki/Redis nie może wycofać zapisu zgłoszenia – rekord zostaje w outbox,
        // a scheduler (outbox:relay) odtworzy wysyłkę.
        DB::afterCommit(function () use ($event) {
            try {
                ProcessOutboxEvent::dispatch($event->id);
            } catch (\Throwable $e) {
                report($e);
            }
        });

        return $event;
    }
}
