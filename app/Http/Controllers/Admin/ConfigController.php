<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use App\Models\RoutingGroup;
use App\Modules\Audit\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** F-20: aktywność kategorii, grupy odbiorców, lokalizacje. Rekordy użyte w historii są dezaktywowane, nie usuwane. */
class ConfigController extends Controller
{
    public function index()
    {
        return view('admin.config', [
            'categories' => Category::with('routingGroup')->orderBy('id')->get(),
            'groups' => RoutingGroup::withCount('users')->orderBy('name')->get(),
            'locations' => Location::with('floor')->orderBy('floor_id')->orderBy('code')->get(),
        ]);
    }

    public function updateCategory(Request $request, Category $category)
    {
        $data = $request->validate([
            'active' => ['boolean'], 'confidential' => ['boolean'], 'photos_allowed' => ['boolean'],
            'routing_group_id' => ['nullable', 'exists:routing_groups,id'], 'retention_days' => ['nullable', 'integer', 'min:30', 'max:3650'],
            'principal_approval' => ['nullable', 'string', 'max:200'],
        ]);
        // Zmiana poufnej na jawną wymaga akceptacji dyrekcji; nie zmienia poufności istniejących spraw (migawka w incidents.confidential).
        if ($category->confidential && ! ($data['confidential'] ?? false) && blank($data['principal_approval'] ?? null)) {
            throw ValidationException::withMessages(['principal_approval' => 'Podaj sygnaturę akceptacji dyrekcji dla zmiany kategorii poufnej na jawną.']);
        }
        $category->fill([
            'active' => (bool) ($data['active'] ?? false), 'confidential' => (bool) ($data['confidential'] ?? false),
            'photos_allowed' => (bool) ($data['photos_allowed'] ?? false), 'routing_group_id' => $data['routing_group_id'] ?? null,
            'retention_days' => $data['retention_days'] ?? null,
        ])->save();
        Audit::log('config.category_updated', (string) $category->id, meta: array_diff_key($data, ['principal_approval' => 1]) + ['approval' => $data['principal_approval'] ?? null]);

        return back()->with('status', 'Zapisano kategorię „'.$category->name.'”.');
    }

    public function storeGroup(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $g = RoutingGroup::create($data);
        Audit::log('config.group_created', (string) $g->id);

        return back()->with('status', 'Dodano grupę.');
    }

    public function updateGroup(Request $request, RoutingGroup $group)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'active' => ['boolean']]);
        $group->fill(['name' => $data['name'], 'active' => (bool) ($data['active'] ?? false)])->save();
        Audit::log('config.group_updated', (string) $group->id, meta: ['active' => $group->active]);

        return back()->with('status', 'Zapisano grupę.');
    }

    public function updateLocation(Request $request, Location $location)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'active' => ['boolean']]);
        $location->fill(['name' => $data['name'], 'active' => (bool) ($data['active'] ?? false)])->save();
        Audit::log('config.location_updated', $location, meta: ['active' => $location->active]);

        return back()->with('status', 'Zapisano lokalizację.');
    }
}
