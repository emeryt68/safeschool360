<?php

namespace App\Models;

use App\Enums\IncidentStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    use HasUlids;

    protected $fillable = ['number', 'author_id', 'location_id', 'category_id', 'confidential', 'priority', 'status',
        'description', 'assignee_id', 'version', 'idempotency_key', 'payload_hash', 'location_snapshot'];

    protected $casts = [
        'confidential' => 'boolean',
        'legal_hold' => 'boolean',
        'priority' => Priority::class,
        'status' => IncidentStatus::class,
        'location_snapshot' => 'array',
        'closed_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(IncidentEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * Jedyne źródło reguły widoczności (F-01, F-07, F-12, F-21).
     * Polityka, listy, liczniki i znaczniki mapy korzystają z tego zakresu,
     * więc liczniki nigdy nie ujawniają rekordów niedostępnych użytkownikowi.
     */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if (! $user->isActive() || ! $user->hasSubstantiveRole()) {
            return $q->whereRaw('1 = 0');
        }

        $coordinated = $user->coordinatedCategoryIds();
        $handled = $user->handledCategoryIds();

        return $q->where(function (Builder $w) use ($user, $coordinated, $handled) {
            $w->where('author_id', $user->id)
                ->orWhere('assignee_id', $user->id);

            if ($coordinated) {
                $w->orWhereIn('category_id', $coordinated);
            }

            // Realizator widzi pulę nowych, nieprzydzielonych spraw swojej grupy, aby móc je przejąć.
            if ($handled) {
                $w->orWhere(fn (Builder $p) => $p->whereIn('category_id', $handled)
                    ->whereNull('assignee_id')
                    ->where('status', IncidentStatus::New->value));
            }
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return static::query()->whereKey($this->getKey())->visibleTo($user)->exists();
    }
}
