<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** F-04: min. 12, maks. 128 znaków, bez sztucznych reguł składu. */
class StaffPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $len = is_string($value) ? mb_strlen($value) : 0;
        if ($len < 12) {
            $fail('Hasło musi mieć co najmniej 12 znaków.');
        } elseif ($len > 128) {
            $fail('Hasło może mieć najwyżej 128 znaków.');
        }
    }
}
