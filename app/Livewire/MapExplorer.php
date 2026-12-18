<?php

namespace App\Livewire;

use App\Enums\IncidentStatus;
use App\Models\Floor;
use App\Models\Incident;
use App\Models\Location;
use App\Modules\Maps\MapService;
use DOMDocument;
use DOMXPath;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** F-06, F-07: kondygnacje, wyszukiwarka, karta lokalizacji, warstwa zgłoszeń dostępnych użytkownikowi. */
#[Layout('components.layouts.app', ['title' => 'Mapa szkoły'])]
class MapExplorer extends Component
{
    #[Url(as: 'floor')]
    public int $level = 0;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'loc')]
    public ?string $selected = null;

    public bool $listView = false;

    public bool $embedded = false;

    public function select(string $publicId): void
    {
        $loc = Location::where('public_id', $publicId)->where('active', true)->first();
        if ($loc) {
            $this->selected = $loc->public_id;
            $this->level = $loc->floor->level;
        }
    }

    public function setFloor(int $level): void
    {
        $this->level = $level;
    }

    public function render(MapService $maps)
    {
        $user = auth()->user();
        $floors = Floor::orderBy('level')->get();
        $floor = $floors->firstWhere('level', $this->level) ?? $floors->first();
        $mv = $floor?->publishedMap()->with('objects.location')->first();

        // Liczniki wyłącznie dla zgłoszeń, które użytkownik może odczytać (F-07).
        $open = Incident::visibleTo($user)
            ->whereNotIn('status', [IncidentStatus::Closed->value, IncidentStatus::Cancelled->value])
            ->selectRaw('location_id, count(*) as c, max(case when status = ? then 1 else 0 end) as resolved_only', [IncidentStatus::Resolved->value])
            ->groupBy('location_id')->get()->keyBy('location_id');

        $svg = null;
        if ($mv) {
            $svg = $this->decorate($maps->svg($mv), $mv->objects, $open);
        }

        $results = $this->search !== ''
            ? Location::where('active', true)->with('floor')->search($this->search)->orderBy('floor_id')->orderBy('code')->limit(30)->get()
            : collect();
        $floorLocations = $floor ? Location::where('floor_id', $floor->id)->where('active', true)->orderBy('type')->orderBy('code')->get() : collect();
        $current = $this->selected ? Location::with('floor')->where('public_id', $this->selected)->first() : null;
        $currentIncidents = $current
            ? Incident::visibleTo($user)->where('location_id', $current->id)->whereNotIn('status', ['closed', 'cancelled'])->latest()->limit(5)->get()
            : collect();

        return view('livewire.map-explorer', compact('floors', 'floor', 'mv', 'svg', 'results', 'floorLocations', 'current', 'currentIncidents', 'open'));
    }

    /** Wstrzykuje powiązania lokalizacji i znaczniki statusu – bez zmiany kolorów bazowych legendy. */
    private function decorate(string $svg, $objects, $open): string
    {
        $dom = new DOMDocument;
        $dom->loadXML($svg, LIBXML_NONET);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', 'http://www.w3.org/2000/svg');
        $bySvg = $objects->keyBy('svg_id');
        foreach ($xp->query('//*[@id]') as $el) {
            $obj = $bySvg->get($el->getAttribute('id'));
            if (! $obj) {
                continue;
            }
            $el->removeAttribute('data-status');
            if (! $obj->location->active) {
                $el->setAttribute('aria-hidden', 'true');

                continue;
            }
            $el->setAttribute('data-location', $obj->location->public_id);
            $el->setAttribute('role', 'button');
            $label = $obj->location->name.' ('.$obj->location->code.')';
            if ($o = $open->get($obj->location_id)) {
                $el->setAttribute('data-status', $o->resolved_only && $o->c == 1 ? 'resolved' : 'open');
                $el->setAttribute('data-count', (string) $o->c);
                $label .= ', otwarte zgłoszenia: '.$o->c;
            }
            $el->setAttribute('aria-label', $label);
        }
        $dom->documentElement->setAttribute('role', 'group');
        $dom->documentElement->setAttribute('focusable', 'false');

        return $dom->saveXML($dom->documentElement);
    }
}
