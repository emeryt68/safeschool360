<?php

namespace App\Enums;

/** F-10 */
enum Priority: int
{
    case Info = 1;
    case Standard = 2;
    case Urgent = 3;
    case Critical = 4;

    public function label(): string
    {
        return match ($this) {
            self::Info => 'P1 informacyjny',
            self::Standard => 'P2 standardowy',
            self::Urgent => 'P3 pilny',
            self::Critical => 'P4 krytyczny',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Info => 'bg-secondary-lt', self::Standard => 'bg-blue-lt',
            self::Urgent => 'bg-orange-lt', self::Critical => 'bg-red-lt',
        };
    }
}
