<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use App\Models\Location;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function show(Floor $floor)
    {
        $mv = $floor->publishedMap()->with('objects.location')->firstOrFail();

        return response()->json([
            'floor' => ['id' => $floor->id, 'name' => $floor->name, 'level' => $floor->level],
            'version' => $mv->version,
            'svg_url' => route('map', ['floor' => $floor->level]),
            'locations' => $mv->objects->filter(fn ($o) => $o->location->active)->map(fn ($o) => [
                'id' => $o->location->public_id, 'svg_id' => $o->svg_id, 'code' => $o->location->code,
                'name' => $o->location->name, 'type' => $o->location->type,
            ])->values(),
        ]);
    }

    public function locations(Request $request)
    {
        return Location::where('active', true)->with('floor')->search($request->query('q'))
            ->orderBy('floor_id')->orderBy('code')->paginate(50)
            ->through(fn ($l) => ['id' => $l->public_id, 'code' => $l->code, 'name' => $l->name, 'floor' => $l->floor->name, 'type' => $l->type]);
    }
}
