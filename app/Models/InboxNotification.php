<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InboxNotification extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'event_id', 'type', 'incident_id', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function label(): string
    {
        return match ($this->type) {
            'assigned' => 'Przydzielono Ci zgłoszenie',
            'new_in_queue' => 'Nowe zgłoszenie w Twojej kolejce',
            'status_changed' => 'Zmiana statusu zgłoszenia',
            'reassigned' => 'Zmiana przydziału zgłoszenia',
            'commented' => 'Nowy komentarz w zgłoszeniu',
            'routing_error' => 'Błąd konfiguracji odbiorców – zgłoszenie w kolejce koordynatora',
            default => 'Powiadomienie',
        };
    }
}
