<?php

namespace Database\Seeders;

use App\Enums\IncidentStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Floor;
use App\Models\Location;
use App\Models\MapVersion;
use App\Models\Procedure;
use App\Models\RoutingGroup;
use App\Models\User;
use App\Modules\Incidents\IncidentService;
use App\Modules\Maps\MapService;
use App\Modules\Procedures\ProcedureService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Środowisko demonstracyjne – dane syntetyczne, bez danych uczniów.
 * Wspólny sekret TOTP demo: DEMO_MFA_SECRET (patrz README, komenda demo:totp).
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'demo-haslo-safeschool';

    public const MFA_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function run(): void
    {
        $u = fn (string $email, string $name, array $roles, string $title) => tap(User::firstOrCreate(['email' => $email], [
            'name' => $name, 'job_title' => $title, 'status' => User::STATUS_ACTIVE, 'password' => self::PASSWORD,
        ]), function (User $user) use ($roles) {
            $user->forceFill(['mfa_secret' => self::MFA_SECRET, 'mfa_confirmed_at' => now()])->save();
            $user->syncRoles($roles);
        });

        $teacher = $u('nauczyciel@demo.lo5.local', 'Anna Nowak', [Role::Teacher->value], 'Nauczycielka matematyki');
        $tech = $u('technik@demo.lo5.local', 'Jan Kowalski', [Role::Handler->value], 'Konserwator');
        $cleaner = $u('obsluga@demo.lo5.local', 'Maria Wiśniewska', [Role::Handler->value], 'Pracownik obsługi');
        $nurse = $u('pielegniarka@demo.lo5.local', 'Ewa Zielińska', [Role::Handler->value], 'Pielęgniarka szkolna');
        $principal = $u('dyrekcja@demo.lo5.local', 'Tomasz Lewandowski', [Role::Principal->value], 'Dyrektor');
        $coord = $u('koordynator@demo.lo5.local', 'Katarzyna Wójcik', [Role::Coordinator->value, Role::Teacher->value], 'Wicedyrektor ds. organizacyjnych');
        $admin = $u('admin@demo.lo5.local', 'Piotr Kamiński', [Role::Admin->value], 'Administrator IT');
        $u('audytor@demo.lo5.local', 'Barbara Kaczmarek', [Role::Auditor->value], 'Inspektor ochrony danych');

        $g = RoutingGroup::pluck('id', 'name');
        $tech->routingGroups()->syncWithoutDetaching([$g['Realizatorzy techniczni'], $g['Osoba ds. ppoż.']]);
        $cleaner->routingGroups()->syncWithoutDetaching([$g['Pracownicy obsługi']]);
        $nurse->routingGroups()->syncWithoutDetaching([$g['Specjaliści (pielęgniarka, pedagog, psycholog)']]);

        // Dyrekcja: zakres kategorii jawnych; poufne wyłącznie po jawnym nadaniu (F-01). Koordynator: organizacyjne, techniczne, sanitarne.
        foreach (Category::all() as $c) {
            if (! $c->confidential) {
                $principal->categoryGrants()->firstOrCreate(['category_id' => $c->id], ['granted_by' => $admin->id]);
            }
            if (in_array($c->slug, ['organizational', 'technical', 'sanitary'], true)) {
                $coord->categoryGrants()->firstOrCreate(['category_id' => $c->id], ['granted_by' => $admin->id]);
            }
        }

        // Mapy: pliki SVG dostarczone przez szkołę (resources/maps) – wersja 1 opublikowana.
        $maps = app(MapService::class);
        foreach (Floor::orderBy('level')->get() as $floor) {
            if (MapVersion::where('floor_id', $floor->id)->exists()) {
                continue;
            }
            $svg = file_get_contents(resource_path("maps/floor-{$floor->level}.svg"));
            $manifest = json_decode(file_get_contents(resource_path("maps/floor-{$floor->level}.manifest.json")), true);
            $mv = $maps->uploadDraft($floor, $svg, $manifest, $admin, 'Wersja startowa – wymaga weryfikacji z dokumentacją budynku.');
            $maps->publish($mv, $principal);
        }

        // Procedury: wyłącznie zaślepki DEMO. Treść dostarcza szkoła (rozdz. 08 – developer nie tworzy instrukcji ratunkowych).
        $proc = app(ProcedureService::class);
        foreach (['Pierwsza pomoc' => 'Zdrowie', 'Wypadek ucznia' => 'Zdrowie', 'Przemoc i agresja' => 'Wychowanie',
            'Ewakuacja' => 'Bezpieczeństwo', 'Ochrona przeciwpożarowa' => 'Bezpieczeństwo', 'Awaria instalacji' => 'Technika'] as $title => $cat) {
            if (Procedure::where('title', $title)->exists()) {
                continue;
            }
            $v = $proc->createDraft($principal, null, [
                'title' => $title, 'category' => $cat, 'visibility' => 'all',
                'content' => '<p><strong>DEMO – do uzupełnienia przez szkołę.</strong></p><p>Treść tej procedury zostanie wprowadzona na podstawie zatwierdzonego dokumentu szkoły. W sytuacji zagrożenia stosuj obowiązujące w szkole procedury i dzwoń pod numer 112.</p>',
                'source' => 'Zaślepka demonstracyjna', 'effective_from' => now()->toDateString(),
                'review_at' => now()->addYear()->toDateString(), 'offline_allowed' => true,
            ]);
            $proc->publish($principal, $v);
        }

        // Przykładowe zgłoszenia (dane syntetyczne).
        $svc = app(IncidentService::class);
        $loc = fn (string $code, int $level) => Location::whereHas('floor', fn ($q) => $q->where('level', $level))->where('code', $code)->value('public_id');
        $cat = fn (string $slug) => Category::where('slug', $slug)->value('id');
        if ($teacher->incidents()->doesntExist()) {
            [$i1] = $svc->create($teacher, ['location_id' => $loc('107', 1), 'category_id' => $cat('technical'), 'priority' => 2,
                'description' => 'Nie działa rzutnik w sali, brak obrazu po podłączeniu laptopa.', 'idempotency_key' => (string) Str::uuid()]);
            $svc->create($teacher, ['location_id' => $loc('WC-D', 2), 'category_id' => $cat('sanitary'), 'priority' => 3,
                'description' => 'Zalana podłoga przy umywalkach, ryzyko poślizgnięcia.', 'idempotency_key' => (string) Str::uuid()]);
            $svc->create($coord, ['location_id' => $loc('BIBL', 1), 'category_id' => $cat('organizational'), 'priority' => 1,
                'description' => 'Prośba o dodatkowe krzesła na spotkanie z rodzicami w bibliotece.', 'idempotency_key' => (string) Str::uuid()]);
            $svc->create($teacher, ['location_id' => $loc('GIM', 0), 'category_id' => $cat('medical'), 'priority' => 3,
                'description' => 'Uczeń zgłasza ból kostki po zajęciach, potrzebna konsultacja pielęgniarki.', 'idempotency_key' => (string) Str::uuid()]);
            $i1 = $svc->take($tech, $i1, $i1->version);
            $svc->transition($tech, $i1, IncidentStatus::InProgress, null, $i1->version);
        }
    }
}
