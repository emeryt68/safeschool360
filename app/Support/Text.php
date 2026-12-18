<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Text
{
    /** Data w strefie Europe/Warsaw (baza w UTC). */
    public static function dt($date): string
    {
        return $date ? e($date->timezone(config('safeschool.display_timezone'))->format('d.m.Y H:i')) : '—';
    }

    /** Normalizacja do wyszukiwania: małe litery, bez polskich znaków. */
    public static function fold(string $s): string
    {
        return trim(Str::lower(Str::ascii($s)));
    }
}
