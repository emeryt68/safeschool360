<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Incident;
use App\Models\User;
use App\Policies\IncidentPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        JsonResource::withoutWrapping();
        Gate::policy(Incident::class, IncidentPolicy::class);

        // F-01: funkcje niedozwolone → 403. Każda brama wymaga aktywnego konta.
        $has = fn (Role ...$roles) => fn (User $u) => $u->isActive() && $u->hasRoleEnum(...$roles);
        Gate::define('manage-accounts', $has(Role::Admin));
        Gate::define('view-accounts', $has(Role::Admin, Role::Principal));
        Gate::define('manage-config', $has(Role::Admin));
        Gate::define('upload-maps', $has(Role::Admin));
        Gate::define('approve-maps', $has(Role::Principal));
        Gate::define('publish-procedures', $has(Role::Principal));
        Gate::define('view-procedure-history', $has(Role::Principal, Role::Admin));
        Gate::define('view-audit', $has(Role::Auditor));
        Gate::define('view-management', fn (User $u) => $u->isActive() && $u->coordinatedCategoryIds() !== []);
        Gate::define('use-app', fn (User $u) => $u->isActive());
        Gate::define('view-admin', $has(Role::Admin, Role::Principal, Role::Auditor));

        // Czas w bazie UTC, prezentacja Europe/Warsaw.
        Blade::directive('dt', fn ($e) => "<?php echo (\\App\\Support\\Text::dt($e)); ?>");
    }
}
