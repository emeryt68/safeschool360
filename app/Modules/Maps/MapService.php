<?php

namespace App\Modules\Maps;

use App\Models\Floor;
use App\Models\Location;
use App\Models\MapVersion;
use App\Models\User;
use App\Modules\Audit\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * F-08: developer dostarcza SVG + manifest, admin wgrywa wersję roboczą,
 * dyrekcja zatwierdza publikację. Publikacja atomowa, możliwy powrót do poprzedniej wersji.
 */
final class MapService
{
    public function __construct(private SvgSanitizer $sanitizer) {}

    /**
     * @param  array{floor_level?:int, objects: array<int, array{svg_id:string, code:string, name:string, type:string}>}  $manifest
     */
    public function uploadDraft(Floor $floor, string $svg, array $manifest, ?User $by, ?string $notes = null): MapVersion
    {
        try {
            $clean = $this->sanitizer->sanitize($svg);
        } catch (InvalidArgumentException $e) {
            Audit::log('map.upload', $floor, 'rejected', ['reason' => $e->getMessage()], $by?->id);
            throw ValidationException::withMessages(['svg' => $e->getMessage()]);
        }
        $this->validateManifest($floor, $manifest, $clean['objects']);

        return DB::transaction(function () use ($floor, $clean, $manifest, $by, $notes) {
            $version = (int) MapVersion::where('floor_id', $floor->id)->lockForUpdate()->max('version') + 1;
            $path = "maps/floor-{$floor->id}/v{$version}.svg";
            Storage::disk('private')->put($path, $clean['svg']);
            Storage::disk('private')->put($path.'.manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            $mv = MapVersion::create([
                'floor_id' => $floor->id, 'version' => $version, 'path' => $path,
                'checksum' => hash('sha256', $clean['svg']), 'state' => MapVersion::DRAFT,
                'uploaded_by' => $by?->id, 'notes' => $notes,
            ]);
            Audit::log('map.upload', $mv, meta: ['floor' => $floor->level, 'version' => $version], actorId: $by?->id);

            return $mv;
        });
    }

    private function validateManifest(Floor $floor, array $manifest, array $svgObjects): void
    {
        $errors = [];
        $rows = $manifest['objects'] ?? null;
        if (! is_array($rows) || $rows === []) {
            throw ValidationException::withMessages(['manifest' => 'Manifest nie zawiera obiektów.']);
        }
        if (isset($manifest['floor_level']) && (int) $manifest['floor_level'] !== $floor->level) {
            $errors[] = 'Manifest dotyczy innej kondygnacji.';
        }
        $seenSvg = $seenCode = [];
        foreach ($rows as $i => $r) {
            $sid = $r['svg_id'] ?? null;
            $code = $r['code'] ?? null;
            if (! $sid || ! $code || blank($r['name'] ?? null) || ! array_key_exists($r['type'] ?? '', Location::TYPES)) {
                $errors[] = 'Pozycja '.($i + 1).': wymagane svg_id, code, name i poprawny type.';

                continue;
            }
            if (! isset($svgObjects[$sid])) {
                $errors[] = "Obiekt „{$sid}” nie istnieje w SVG jako map-object.";
            }
            if (isset($seenSvg[$sid]) || isset($seenCode[$code])) {
                $errors[] = "Zduplikowany identyfikator lub kod: {$sid} / {$code}.";
            }
            $seenSvg[$sid] = $seenCode[$code] = true;
        }
        foreach (array_keys($svgObjects) as $sid) {
            if (! isset($seenSvg[$sid])) {
                $errors[] = "Obiekt SVG „{$sid}” nie ma powiązania w manifeście.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['manifest' => array_slice($errors, 0, 10)]);
        }
    }

    /** Zatwierdzenie i publikacja (dyrekcja). Poprzednia wersja przechodzi do historii. */
    public function publish(MapVersion $mv, User $approver): MapVersion
    {
        if (! in_array($mv->state, [MapVersion::DRAFT, MapVersion::ARCHIVED], true)) {
            throw ValidationException::withMessages(['state' => 'Tej wersji nie można opublikować.']);
        }
        $disk = Storage::disk('private');
        $manifest = json_decode($disk->get($mv->path.'.manifest.json'), true);
        if (hash('sha256', $disk->get($mv->path)) !== $mv->checksum) {
            throw ValidationException::withMessages(['checksum' => 'Suma kontrolna pliku nie zgadza się.']);
        }

        return DB::transaction(function () use ($mv, $approver, $manifest) {
            MapVersion::where('floor_id', $mv->floor_id)->where('state', MapVersion::PUBLISHED)
                ->lockForUpdate()->update(['state' => MapVersion::ARCHIVED]);

            $mv->objects()->delete();
            $activeIds = [];
            foreach ($manifest['objects'] as $r) {
                $loc = Location::firstOrNew(['floor_id' => $mv->floor_id, 'code' => $r['code']]);
                $loc->fill(['name' => $r['name'], 'type' => $r['type'], 'active' => true])->save();
                $mv->objects()->create(['location_id' => $loc->id, 'svg_id' => $r['svg_id']]);
                $activeIds[] = $loc->id;
            }
            // Lokalizacje spoza nowej wersji są archiwizowane, nie usuwane (stare zgłoszenia zachowują powiązanie).
            Location::where('floor_id', $mv->floor_id)->whereNotIn('id', $activeIds)->update(['active' => false]);

            $mv->forceFill(['state' => MapVersion::PUBLISHED, 'approved_by' => $approver->id, 'approved_at' => now()])->save();
            Audit::log('map.publish', $mv, meta: ['floor_id' => $mv->floor_id, 'version' => $mv->version]);

            return $mv;
        });
    }

    public function reject(MapVersion $mv, User $by, string $reason): void
    {
        abort_unless($mv->state === MapVersion::DRAFT, 422);
        $mv->forceFill(['state' => MapVersion::REJECTED, 'notes' => trim(($mv->notes ?? '')."\nOdrzucono: ".$reason)])->save();
        Audit::log('map.reject', $mv);
    }

    /** Sanityzowany SVG aktywnej wersji – osadzany inline. */
    public function svg(MapVersion $mv): string
    {
        return Storage::disk('private')->get($mv->path);
    }
}
