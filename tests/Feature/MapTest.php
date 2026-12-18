<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Floor;
use App\Models\Location;
use App\Models\MapVersion;
use App\Modules\Maps\MapService;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T02, T08: F-06..F-08, F-23 */
class MapTest extends TestCase
{
    private function svg(int $level): string
    {
        return file_get_contents(resource_path("maps/floor-{$level}.svg"));
    }

    private function manifest(int $level): array
    {
        return json_decode(file_get_contents(resource_path("maps/floor-{$level}.manifest.json")), true);
    }

    public function test_school_svgs_pass_validation_and_publish(): void
    {
        $svc = app(MapService::class);
        $p = $this->staff(Role::Principal);
        foreach (Floor::orderBy('level')->get() as $f) {
            $svc->publish($svc->uploadDraft($f, $this->svg($f->level), $this->manifest($f->level), null), $p);
        }
        $this->assertSame(75, Location::where('active', true)->count());
    }

    #[DataProvider('maliciousSvgs')]
    public function test_malicious_svg_is_rejected(string $svg): void
    {
        $this->expectException(ValidationException::class);
        app(MapService::class)->uploadDraft(Floor::first(), $svg, ['objects' => [['svg_id' => 'a', 'code' => 'A', 'name' => 'A', 'type' => 'classroom']]], null);
    }

    public static function maliciousSvgs(): array
    {
        $g = '<g id="a" class="map-object"><rect class="shape" width="1" height="1"/></g>';

        return [
            'script' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><script>alert(1)</script>'.$g.'</svg>'],
            'onload' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1" onload="alert(1)">'.$g.'</svg>'],
            'foreignObject' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><foreignObject/>'.$g.'</svg>'],
            'external href' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 1 1"><use xlink:href="http://evil/x.svg#a"/>'.$g.'</svg>'],
            'css import' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><style>@import url(http://evil/x.css);</style>'.$g.'</svg>'],
            'xxe' => ['<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1">'.$g.'</svg>'],
            'duplicate id' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1">'.$g.$g.'</svg>'],
            'not svg' => ['<html><body>x</body></html>'],
        ];
    }

    public function test_manifest_mismatch_is_rejected(): void
    {
        $m = $this->manifest(0);
        array_pop($m['objects']);
        $this->expectException(ValidationException::class);
        app(MapService::class)->uploadDraft(Floor::where('level', 0)->first(), $this->svg(0), $m, null);
    }

    public function test_publish_is_atomic_and_rollback_restores_previous_version(): void
    {
        $svc = app(MapService::class);
        $p = $this->staff(Role::Principal);
        $f = Floor::where('level', 2)->first();
        $v1 = $svc->publish($svc->uploadDraft($f, $this->svg(2), $this->manifest(2), null), $p);
        $m = $this->manifest(2);
        $m['objects'] = array_map(fn ($o) => $o['code'] === '217' ? ['code' => '217B'] + $o : $o, $m['objects']);
        $v2 = $svc->publish($svc->uploadDraft($f, $this->svg(2), $m, null), $p);

        $this->assertSame('archived', $v1->fresh()->state);
        $this->assertFalse(Location::where('floor_id', $f->id)->where('code', '217')->value('active')); // archiwizowana, nie usunięta
        $svc->publish($v1->fresh(), $p); // powrót
        $this->assertSame(1, MapVersion::where('floor_id', $f->id)->where('state', 'published')->count());
        $this->assertTrue(Location::where('floor_id', $f->id)->where('code', '217')->value('active'));
        $this->assertSame('archived', $v2->fresh()->state);
    }

    public function test_search_works_without_polish_characters(): void
    {
        $svc = app(MapService::class);
        $svc->publish($svc->uploadDraft(Floor::where('level', 0)->first(), $this->svg(0), $this->manifest(0), null), $this->staff(Role::Principal));
        $this->assertSame('PIEL', Location::search('pielegniarka')->value('code'));
        $this->assertSame('SZ-M', Location::search('szatnia meska')->value('code'));
        $t = $this->staff(Role::Teacher);
        $this->loginAs($t)->getJson('/api/v1/locations?q=sekretariat')->assertJsonPath('data.0.code', 'SEKR');
        $this->loginAs($t)->get('/map?floor=0')->assertOk()->assertSee('data-location', false);
    }

    public function test_only_principal_approves_maps(): void
    {
        $admin = $this->staff(Role::Admin);
        $mv = app(MapService::class)->uploadDraft(Floor::first(), $this->svg(0), $this->manifest(0), $admin);
        $this->loginAs($admin)->post("/admin/maps/{$mv->id}/publish", ['confirm' => 1])->assertForbidden();
        $this->loginAs($this->staff(Role::Principal))->post("/admin/maps/{$mv->id}/publish", ['confirm' => 1])->assertRedirect();
        $this->assertSame('published', $mv->fresh()->state);
    }
}
