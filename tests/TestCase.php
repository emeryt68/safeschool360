<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Floor;
use App\Models\Location;
use App\Models\User;
use App\Modules\Incidents\IncidentService;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceSeeder::class);
        $this->withoutVite();
    }

    /** Zalogowany użytkownik z ważną sesją (wersja uwierzytelnienia, czas startu). */
    protected function loginAs(User $user): static
    {
        return $this->actingAs($user)->withSession(['auth.version' => $user->auth_version, 'auth.started_at' => now()->timestamp]);
    }

    protected function staff(Role|array $roles, array $attrs = []): User
    {
        $u = User::factory()->create($attrs);
        $u->syncRoles(array_map(fn (Role $r) => $r->value, is_array($roles) ? $roles : [$roles]));

        return $u->fresh();
    }

    protected function category(string $slug): Category
    {
        return Category::where('slug', $slug)->firstOrFail();
    }

    protected function location(string $code = '107'): Location
    {
        $floor = Floor::where('level', 1)->first();

        return Location::firstOrCreate(['floor_id' => $floor->id, 'code' => $code], ['name' => 'Sala '.$code, 'type' => 'classroom']);
    }

    protected function grant(User $u, string $slug): void
    {
        $u->categoryGrants()->create(['category_id' => $this->category($slug)->id]);
    }

    protected function joinGroup(User $u, string $slug): void
    {
        $u->routingGroups()->syncWithoutDetaching([$this->category($slug)->routing_group_id]);
    }

    protected function payload(array $over = []): array
    {
        return array_merge([
            'location_id' => $this->location()->public_id,
            'category_id' => $this->category('technical')->id,
            'priority' => 2,
            'description' => 'Nie działa rzutnik w sali lekcyjnej.',
            'idempotency_key' => (string) Str::ulid(),
        ], $over);
    }

    protected function makeIncident(User $author, array $over = [])
    {
        return app(IncidentService::class)->create($author, $this->payload($over))[0];
    }
}
