<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const STATUS_INVITED = 'invited';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_BLOCKED = 'blocked';

    protected $fillable = ['name', 'email', 'password', 'status', 'job_title', 'notification_prefs'];

    protected $hidden = ['password', 'remember_token', 'mfa_secret', 'recovery_code_hashes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'mfa_secret' => 'encrypted',
            'mfa_confirmed_at' => 'datetime',
            'recovery_code_hashes' => 'array',
            'notification_prefs' => 'array',
            'blocked_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasMfa(): bool
    {
        return $this->mfa_confirmed_at !== null && $this->mfa_secret !== null;
    }

    public function hasRoleEnum(Role ...$roles): bool
    {
        return $this->hasAnyRole(array_map(fn (Role $r) => $r->value, $roles));
    }

    /** Konto z co najmniej jedną rolą merytoryczną (F-02). */
    public function hasSubstantiveRole(): bool
    {
        return $this->hasRoleEnum(Role::Teacher, Role::Handler, Role::Principal, Role::Coordinator);
    }

    public function routingGroups(): BelongsToMany
    {
        return $this->belongsToMany(RoutingGroup::class);
    }

    public function categoryGrants(): HasMany
    {
        return $this->hasMany(CategoryGrant::class);
    }

    /** Kategorie, które użytkownik koordynuje (zakres nadany – dyrekcja / koordynator). */
    public function coordinatedCategoryIds(): array
    {
        if (! $this->isActive() || ! $this->hasRoleEnum(Role::Principal, Role::Coordinator)) {
            return [];
        }

        return once(fn () => $this->categoryGrants()->pluck('category_id')->all());
    }

    /** Kategorie, w których użytkownik może przejmować nowe sprawy (członek grupy odbiorców). */
    public function handledCategoryIds(): array
    {
        if (! $this->isActive() || ! $this->hasRoleEnum(Role::Handler)) {
            return [];
        }

        return once(fn () => Category::query()
            ->whereIn('routing_group_id', $this->routingGroups()->where('active', true)->pluck('routing_groups.id'))
            ->pluck('id')->all());
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'author_id');
    }

    public function inbox(): HasMany
    {
        return $this->hasMany(InboxNotification::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }
}
