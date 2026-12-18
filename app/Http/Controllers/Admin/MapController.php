<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use App\Models\MapVersion;
use App\Modules\Maps\MapService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** F-08: admin wgrywa wersję roboczą, dyrekcja zatwierdza publikację lub przywraca poprzednią wersję. */
class MapController extends Controller
{
    public function __construct(private MapService $maps) {}

    public function index()
    {
        return view('admin.maps', ['floors' => Floor::with(['mapVersions' => fn ($q) => $q->orderByDesc('version')->with('approver')])->orderBy('level')->get()]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'floor_id' => ['required', 'exists:floors,id'],
            'svg' => ['required', 'file', 'max:2048'],
            'manifest' => ['required', 'file', 'max:512'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $manifest = json_decode((string) file_get_contents($request->file('manifest')->getRealPath()), true);
        if (! is_array($manifest)) {
            throw ValidationException::withMessages(['manifest' => 'Manifest musi być poprawnym plikiem JSON.']);
        }
        $mv = $this->maps->uploadDraft(Floor::findOrFail($request->floor_id), (string) file_get_contents($request->file('svg')->getRealPath()), $manifest, $request->user(), $request->notes);

        return back()->with('status', "Wgrano wersję roboczą v{$mv->version}. Oczekuje na zatwierdzenie dyrekcji.");
    }

    public function preview(MapVersion $mapVersion)
    {
        return response($this->maps->svg($mapVersion), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function publish(Request $request, MapVersion $mapVersion)
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Potwierdź porównanie z dokumentacją budynku.']);
        $this->maps->publish($mapVersion, $request->user());

        return back()->with('status', "Opublikowano mapę v{$mapVersion->version}.");
    }

    public function reject(Request $request, MapVersion $mapVersion)
    {
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        $this->maps->reject($mapVersion, $request->user(), $request->reason);

        return back()->with('status', 'Odrzucono wersję roboczą.');
    }
}
