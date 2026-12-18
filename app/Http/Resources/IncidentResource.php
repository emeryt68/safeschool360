<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/** Dozwolone szczegóły i akcje (rozdz. 12). */
class IncidentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $i = $this->resource;
        $policy = Gate::getPolicyFor($i);

        return [
            'id' => $i->public_id,
            'number' => $i->number,
            'status' => $i->status->value,
            'status_label' => $i->status->label(),
            'priority' => $i->priority->value,
            'category' => $i->category->name,
            'confidential' => $i->confidential,
            'description' => $i->description,
            'location' => $i->location_snapshot,
            'author' => $i->author->name,
            'assignee' => $i->assignee?->name,
            'version' => $i->version,
            'created_at' => $i->created_at->toIso8601String(),
            'history' => $i->events->map(fn ($e) => [
                'type' => $e->type, 'old' => $e->old_value, 'new' => $e->new_value, 'reason' => $e->reason,
                'actor' => $e->actor?->name, 'at' => $e->created_at->toIso8601String(),
            ]),
            'comments' => $i->comments->map(fn ($c) => ['author' => $c->author->name, 'body' => $c->body, 'at' => $c->created_at->toIso8601String()]),
            'attachments' => $i->attachments->map(fn ($a) => ['id' => $a->public_id, 'mime' => $a->mime, 'size' => $a->size, 'url' => route('attachments.show', $a)]),
            'actions' => $policy->actionsFor($user, $i),
        ];
    }
}
