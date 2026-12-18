<?php

namespace App\Modules\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Rejestr audytowy (F-22). Zapisuje wyłącznie metadane: nigdy treści zgłoszeń,
 * opisów, haseł ani tokenów.
 */
final class Audit
{
    private const FORBIDDEN_META = ['password', 'token', 'description', 'body', 'content', 'secret', 'code'];

    public static function log(string $action, Model|string|null $object = null, string $result = 'ok', array $meta = [], ?int $actorId = null): void
    {
        foreach (array_keys($meta) as $key) {
            foreach (self::FORBIDDEN_META as $bad) {
                if (str_contains(strtolower((string) $key), $bad)) {
                    unset($meta[$key]);
                }
            }
        }

        [$type, $id] = match (true) {
            $object instanceof Model => [class_basename($object), (string) ($object->getAttribute('public_id') ?? $object->getKey())],
            is_string($object) => [null, $object],
            default => [null, null],
        };

        AuditLog::create([
            'actor_id' => $actorId ?? auth()->id(),
            'action' => $action,
            'object_type' => $type,
            'object_id' => $id,
            'result' => $result,
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
