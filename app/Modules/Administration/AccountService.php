<?php

namespace App\Modules\Administration;

use App\Enums\Role;
use App\Models\CategoryGrant;
use App\Models\User;
use App\Modules\Audit\Audit;
use App\Modules\Auth\Invitations;
use App\Modules\Auth\Sessions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** F-02, F-03, F-20: konta, role, blokady, zakresy kategorii i grupy odbiorców. */
final class AccountService
{
    public function create(User $admin, array $data): User
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        $email = Str::lower(trim($data['email']));
        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Konto z tym adresem już istnieje.']);
        }

        return DB::transaction(function () use ($admin, $data, $email) {
            $user = User::create(['name' => trim($data['name']), 'email' => $email, 'job_title' => $data['job_title'] ?? null, 'status' => User::STATUS_INVITED]);
            $this->applyRoles($admin, $user, $data['roles'] ?? []);
            Audit::log('account.created', $user, meta: ['roles' => $data['roles'] ?? []]);
            Invitations::issue($user, $admin);

            return $user;
        });
    }

    /** @param string[] $roles */
    public function setRoles(User $admin, User $user, array $roles): void
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        DB::transaction(function () use ($admin, $user, $roles) {
            $before = $user->getRoleNames()->all();
            $this->applyRoles($admin, $user, $roles);
            Audit::log('account.roles_changed', $user, meta: ['before' => $before, 'after' => $roles]);
            Sessions::revokeAll($user); // ponowne uwierzytelnienie przy zmianie uprawnień (F-05)
        });
    }

    private function applyRoles(User $admin, User $user, array $roles): void
    {
        $roles = array_values(array_intersect($roles, Role::values()));
        // F-02: administrator nie nadaje sobie dostępu merytorycznego ani nie zmienia własnych ról.
        if ($admin->is($user)) {
            throw ValidationException::withMessages(['roles' => 'Nie możesz zmieniać własnych ról. Zmianę zatwierdza dyrekcja i wykonuje inny administrator.']);
        }
        $user->syncRoles($roles);
    }

    public function block(User $admin, User $user): void
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        abort_if($admin->is($user), 422, 'Nie możesz zablokować własnego konta.');
        $this->ensureNotLastCoordinator($user);
        $user->forceFill(['status' => User::STATUS_BLOCKED, 'blocked_at' => now()])->save();
        Sessions::revokeAll($user);
        $user->pushSubscriptions()->update(['revoked_at' => now()]);
        Audit::log('account.blocked', $user);
    }

    public function unblock(User $admin, User $user): void
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        $user->forceFill(['status' => $user->password ? User::STATUS_ACTIVE : User::STATUS_INVITED, 'blocked_at' => null])->save();
        Audit::log('account.unblocked', $user);
    }

    public function reinvite(User $admin, User $user): void
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        abort_if($user->status === User::STATUS_BLOCKED, 422);
        Invitations::issue($user, $admin);
    }

    /** Reset MFA po weryfikacji tożsamości (procedura poza systemem). Użytkownik skonfiguruje MFA przy następnym logowaniu. */
    public function resetMfa(User $admin, User $user): void
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        abort_if($admin->is($user), 422);
        $user->forceFill(['mfa_secret' => null, 'mfa_confirmed_at' => null, 'recovery_code_hashes' => null])->save();
        Sessions::revokeAll($user);
        Audit::log('account.mfa_reset', $user);
    }

    /** Zakres kategorii (koordynacja) – wymaga roli dyrekcja/koordynator. */
    public function setCategoryGrants(User $admin, User $user, array $categoryIds): void
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        abort_if($admin->is($user), 422, 'Nie możesz nadać zakresu samemu sobie.');
        DB::transaction(function () use ($admin, $user, $categoryIds) {
            $current = $user->categoryGrants()->pluck('category_id')->all();
            $removed = array_diff($current, $categoryIds);
            foreach ($removed as $cid) {
                if (CategoryGrant::where('category_id', $cid)->where('user_id', '!=', $user->id)
                    ->whereHas('user', fn ($q) => $q->where('status', User::STATUS_ACTIVE))->doesntExist()) {
                    throw ValidationException::withMessages(['grants' => 'Nie można odebrać ostatniego koordynatora kategorii bez wskazania zastępstwa.']);
                }
            }
            $user->categoryGrants()->whereIn('category_id', $removed)->delete();
            foreach (array_diff($categoryIds, $current) as $cid) {
                $user->categoryGrants()->create(['category_id' => $cid, 'granted_by' => $admin->id]);
            }
            Audit::log('account.grants_changed', $user, meta: ['categories' => array_values($categoryIds)]);
            Sessions::revokeAll($user);
        });
    }

    public function setRoutingGroups(User $admin, User $user, array $groupIds): void
    {
        Gate::forUser($admin)->authorize('manage-accounts');
        $user->routingGroups()->sync($groupIds);
        Audit::log('account.groups_changed', $user, meta: ['groups' => array_values($groupIds)]);
    }

    /** F-20: nie można wyłączyć ostatniego uprawnionego koordynatora kategorii. */
    private function ensureNotLastCoordinator(User $user): void
    {
        foreach ($user->categoryGrants()->pluck('category_id') as $cid) {
            $others = CategoryGrant::where('category_id', $cid)->where('user_id', '!=', $user->id)
                ->whereHas('user', fn ($q) => $q->where('status', User::STATUS_ACTIVE))->exists();
            if (! $others) {
                throw ValidationException::withMessages(['status' => 'To konto jest ostatnim koordynatorem kategorii. Najpierw wskaż zastępstwo.']);
            }
        }
    }
}
