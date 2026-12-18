<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Floor;
use App\Models\Location;
use App\Models\MapVersion;
use App\Modules\Maps\MapService;
use Tests\TestCase;

/** T01, T07, T08: autoryzacja, IDOR, brak wycieku przez liczniki i mapę (F-01, F-02, F-07, F-12, F-21). */
class IncidentAccessTest extends TestCase
{
    public function test_other_users_incident_returns_404_and_unknown_function_403(): void
    {
        $a = $this->staff(Role::Teacher);
        $b = $this->staff(Role::Teacher);
        $i = $this->makeIncident($a);

        $this->loginAs($b)->get("/incidents/{$i->public_id}")->assertNotFound();
        $this->loginAs($b)->getJson("/api/v1/incidents/{$i->public_id}")->assertNotFound()->assertJsonStructure(['code', 'message', 'errors', 'request_id']);
        $this->loginAs($b)->get('/management')->assertForbidden();
        $this->loginAs($b)->get('/admin')->assertForbidden();
        $this->loginAs($a)->getJson("/api/v1/incidents/{$i->public_id}")->assertOk()->assertJsonPath('number', $i->number);
    }

    public function test_technical_account_without_substantive_role_reads_nothing(): void
    {
        $admin = $this->staff(Role::Admin);
        $i = $this->makeIncident($this->staff(Role::Teacher));
        $this->loginAs($admin)->getJson("/api/v1/incidents/{$i->public_id}")->assertNotFound();
        $this->loginAs($admin)->postJson('/api/v1/incidents', $this->payload())->assertForbidden();
    }

    public function test_principal_without_confidential_grant_does_not_see_medical_case(): void
    {
        $principal = $this->staff(Role::Principal);
        $this->grant($principal, 'technical');
        $med = $this->makeIncident($this->staff(Role::Teacher), ['category_id' => $this->category('medical')->id]);
        $tech = $this->makeIncident($this->staff(Role::Teacher));

        $this->loginAs($principal)->getJson("/api/v1/incidents/{$med->public_id}")->assertNotFound();
        $this->loginAs($principal)->getJson("/api/v1/incidents/{$tech->public_id}")->assertOk();
    }

    public function test_counters_and_map_are_identical_regardless_of_confidential_incident(): void
    {
        $this->seedMaps();
        $principal = $this->staff(Role::Principal);
        $this->grant($principal, 'technical');
        $teacher = $this->staff(Role::Teacher);
        $loc = Location::whereHas('floor', fn ($q) => $q->where('level', 1))->where('code', '107')->first();

        $before = [$this->loginAs($principal)->get('/map?floor=1')->getContent(), $this->loginAs($principal)->get('/management')->getContent()];
        $this->makeIncident($teacher, ['category_id' => $this->category('medical')->id, 'location_id' => $loc->public_id]);
        $after = [$this->loginAs($principal)->get('/map?floor=1')->getContent(), $this->loginAs($principal)->get('/management')->getContent()];

        $main = fn ($h) => preg_match('#<main.*</main>#s', $h, $m) ? $m[0] : $h;
        $strip = fn ($h) => preg_replace(['/wire:snapshot="[^"]*"/', '/wire:id="[^"]*"/', '/<meta name="csrf-token"[^>]*>/', '/nonce="[^"]*"/', '/name="_token" value="[^"]*"/', '/data-csrf="[^"]*"/'], '', $main($h));
        $this->assertSame($strip($before[0]), $strip($after[0]));
        $this->assertSame($strip($before[1]), $strip($after[1]));
    }

    public function test_handler_sees_only_new_unassigned_pool_and_assigned(): void
    {
        $tech = $this->staff(Role::Handler);
        $this->joinGroup($tech, 'technical');
        $i = $this->makeIncident($this->staff(Role::Teacher));
        $sanitary = $this->makeIncident($this->staff(Role::Teacher), ['category_id' => $this->category('sanitary')->id]);

        $this->loginAs($tech)->getJson("/api/v1/incidents/{$i->public_id}")->assertOk()->assertJsonPath('actions.take', true);
        $this->loginAs($tech)->getJson("/api/v1/incidents/{$sanitary->public_id}")->assertNotFound();
    }

    private function seedMaps(): void
    {
        $admin = $this->staff(Role::Admin);
        $p = $this->staff(Role::Principal);
        foreach (Floor::all() as $f) {
            $mv = app(MapService::class)->uploadDraft($f, file_get_contents(resource_path("maps/floor-{$f->level}.svg")),
                json_decode(file_get_contents(resource_path("maps/floor-{$f->level}.manifest.json")), true), $admin);
            app(MapService::class)->publish($mv, $p);
        }
        $this->assertSame(3, MapVersion::where('state', 'published')->count());
    }
}
