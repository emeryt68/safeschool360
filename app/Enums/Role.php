<?php

namespace App\Enums;

/** Role (rozdz. 02). Koordynator i audytor nadawani jawnie (F-02, F-22). */
enum Role: string
{
    case Teacher = 'nauczyciel';
    case Handler = 'realizator';
    case Principal = 'dyrekcja';
    case Coordinator = 'koordynator';
    case Admin = 'admin';
    case Auditor = 'audytor';

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Nauczyciel', self::Handler => 'Realizator', self::Principal => 'Dyrekcja',
            self::Coordinator => 'Koordynator zgłoszeń', self::Admin => 'Administrator IT', self::Auditor => 'Audytor',
        };
    }

    /** Role merytoryczne – dostęp do treści zgłoszeń. */
    public function isSubstantive(): bool
    {
        return in_array($this, [self::Teacher, self::Handler, self::Principal, self::Coordinator], true);
    }

    /** Role, których nadanie wymaga zatwierdzenia dyrekcji, gdy nadaje admin samemu sobie (F-02). */
    public static function values(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }
}
