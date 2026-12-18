<?php

namespace App\Enums;

/** Cykl życia zgłoszenia (rozdz. 06). */
enum IncidentStatus: string
{
    case New = 'new';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Waiting = 'waiting';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nowe',
            self::Accepted => 'Przyjęte',
            self::InProgress => 'W realizacji',
            self::Waiting => 'Oczekujące',
            self::Resolved => 'Rozwiązane',
            self::Closed => 'Zamknięte',
            self::Cancelled => 'Anulowane',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::New => 'bg-blue-lt',
            self::Accepted => 'bg-cyan-lt',
            self::InProgress => 'bg-yellow-lt',
            self::Waiting => 'bg-orange-lt',
            self::Resolved => 'bg-green-lt',
            self::Closed => 'bg-secondary-lt',
            self::Cancelled => 'bg-secondary-lt',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::New => '●', self::Accepted => '✓', self::InProgress => '⚙',
            self::Waiting => '⏸', self::Resolved => '✔', self::Closed => '■', self::Cancelled => '✕',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Cancelled], true);
    }

    public function isOpen(): bool
    {
        return ! $this->isTerminal();
    }

    /**
     * Tabela przejść: [docelowy => [rola wykonawcy, czy wymagane uzasadnienie]].
     * Rola: 'handler' = przydzielony realizator, 'coordinator' = dyrekcja/koordynator z zakresem.
     *
     * @return array<string, array{actor: string, reason: bool}>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::New => [
                self::Cancelled->value => ['actor' => 'coordinator', 'reason' => true],
            ],
            self::Accepted => [
                self::InProgress->value => ['actor' => 'handler', 'reason' => false],
                self::Cancelled->value => ['actor' => 'coordinator', 'reason' => true],
            ],
            self::InProgress => [
                self::Waiting->value => ['actor' => 'handler', 'reason' => true],
                self::Resolved->value => ['actor' => 'handler', 'reason' => true],
                self::Cancelled->value => ['actor' => 'coordinator', 'reason' => true],
            ],
            self::Waiting => [
                self::InProgress->value => ['actor' => 'handler', 'reason' => true],
                self::Cancelled->value => ['actor' => 'coordinator', 'reason' => true],
            ],
            self::Resolved => [
                self::Closed->value => ['actor' => 'coordinator', 'reason' => false],
                self::InProgress->value => ['actor' => 'coordinator', 'reason' => true],
            ],
            self::Closed, self::Cancelled => [],
        };
    }

    /** Grupy liczników pulpitu dyrekcji (F-21). */
    public static function counterGroups(): array
    {
        return [
            'Nowe' => [self::New],
            'W toku' => [self::Accepted, self::InProgress, self::Waiting],
            'Rozwiązane' => [self::Resolved],
            'Zamknięte' => [self::Closed],
        ];
    }
}
