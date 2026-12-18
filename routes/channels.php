<?php

use Illuminate\Support\Facades\Broadcast;

// F-14: prywatny kanał per użytkownik; tylko aktywne konto.
Broadcast::channel('users.{id}', fn ($user, $id) => (int) $user->id === (int) $id && $user->isActive());
