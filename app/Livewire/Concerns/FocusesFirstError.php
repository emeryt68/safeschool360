<?php

namespace App\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/** Rozdz. 09: fokus po błędzie na pierwszym nieprawidłowym polu. */
trait FocusesFirstError
{
    public function exceptionFocusesFirstError($e, $stopPropagation): void
    {
        if ($e instanceof ValidationException) {
            $this->dispatch('validation-failed');
        }
    }
}
