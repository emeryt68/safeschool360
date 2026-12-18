<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Building;
use App\Models\Category;
use App\Models\Floor;
use App\Models\RoutingGroup;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

/** Dane słownikowe: role, budynek, kondygnacje, kategorie i grupy odbiorców (konfigurowalne przez szkołę). */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Role::cases() as $r) {
            SpatieRole::findOrCreate($r->value, 'web');
        }

        $b = Building::firstOrCreate(['name' => 'V Liceum Ogólnokształcące'], ['address' => 'Poznań']);
        foreach ([0 => 'Parter', 1 => 'Piętro I', 2 => 'Piętro II'] as $level => $name) {
            Floor::firstOrCreate(['building_id' => $b->id, 'level' => $level], ['name' => $name]);
        }

        $groups = [];
        foreach (['Specjaliści (pielęgniarka, pedagog, psycholog)', 'Realizatorzy techniczni', 'Pracownicy obsługi', 'Koordynator zgłoszeń', 'Osoba ds. ppoż.'] as $g) {
            $groups[$g] = RoutingGroup::firstOrCreate(['name' => $g]);
        }

        // Tabela kategorii z rozdz. 05; medyczna i wychowawcza są poufne (F-01).
        $cats = [
            ['medical', 'Medyczna', true, false, 'Specjaliści (pielęgniarka, pedagog, psycholog)'],
            ['educational', 'Wychowawcza', true, false, 'Specjaliści (pielęgniarka, pedagog, psycholog)'],
            ['technical', 'Techniczna / infrastrukturalna', false, true, 'Realizatorzy techniczni'],
            ['sanitary', 'Sanitarna', false, true, 'Pracownicy obsługi'],
            ['organizational', 'Organizacyjna / inne', false, false, 'Koordynator zgłoszeń'],
            ['fire', 'Przeciwpożarowa', false, false, 'Osoba ds. ppoż.'],
        ];
        foreach ($cats as [$slug, $name, $conf, $photos, $group]) {
            Category::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'confidential' => $conf, 'photos_allowed' => $photos, 'routing_group_id' => $groups[$group]->id,
            ]);
        }
    }
}
