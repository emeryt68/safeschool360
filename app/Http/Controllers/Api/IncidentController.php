<?php

namespace App\Http\Controllers\Api;

use App\Enums\IncidentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use App\Modules\Audit\Audit;
use App\Modules\Incidents\AttachmentService;
use App\Modules\Incidents\IncidentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IncidentController extends Controller
{
    public function __construct(private IncidentService $svc) {}

    public function store(StoreIncidentRequest $request)
    {
        [$incident, $created] = $this->svc->create($request->user(), $request->validated());

        return response()->json(
            ['id' => $incident->public_id, 'number' => $incident->number, 'status' => $incident->status->value, 'version' => $incident->version],
            $created ? 201 : 200,
        );
    }

    public function show(Request $request, Incident $incident)
    {
        $this->authorize('view', $incident);
        if ($incident->confidential) {
            Audit::log('incident.confidential_read', $incident);
        }

        return new IncidentResource($incident->load(['location.floor', 'category', 'author', 'assignee', 'events.actor', 'comments.author', 'attachments']));
    }

    public function transition(Request $request, Incident $incident)
    {
        $data = $request->validate([
            'target_status' => ['required', Rule::enum(IncidentStatus::class)],
            'reason' => ['nullable', 'string', 'max:2000'],
            'version' => ['required', 'integer'],
        ]);
        $i = $this->svc->transition($request->user(), $incident, IncidentStatus::from($data['target_status']), $data['reason'] ?? null, $data['version']);

        return response()->json(['status' => $i->status->value, 'version' => $i->version]);
    }

    public function assign(Request $request, Incident $incident)
    {
        $data = $request->validate(['assignee_id' => ['required', 'integer'], 'reason' => ['nullable', 'string', 'max:2000'], 'version' => ['required', 'integer']]);
        $i = $this->svc->assign($request->user(), $incident, $data['assignee_id'], $data['reason'] ?? null, $data['version']);

        return response()->json(['status' => $i->status->value, 'version' => $i->version, 'assignee_id' => $i->assignee_id]);
    }

    public function comment(Request $request, Incident $incident)
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);
        $c = $this->svc->comment($request->user(), $incident, $data['body']);

        return response()->json(['id' => $c->id], 201);
    }

    public function attachment(Request $request, Incident $incident, AttachmentService $att)
    {
        $request->validate(['file' => ['required', 'file', 'max:5120']]);
        $a = $att->store($request->user(), $incident, $request->file('file'));

        return response()->json(['id' => $a->public_id, 'scan_status' => $a->scan_status], 201);
    }
}
