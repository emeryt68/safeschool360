<?php

namespace App\Modules\Procedures;

use App\Models\Procedure;
use App\Models\ProcedureVersion;
use App\Models\User;
use App\Modules\Audit\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** F-17: wersja robocza → publikacja (zastępuje aktywną) → wycofanie z powodem. Historia nieedytowalna. */
final class ProcedureService
{
    public function __construct(private HtmlSanitizer $html) {}

    public function createDraft(User $by, ?Procedure $procedure, array $data): ProcedureVersion
    {
        Gate::forUser($by)->authorize('publish-procedures');

        return DB::transaction(function () use ($by, $procedure, $data) {
            $procedure ??= Procedure::create(['title' => $data['title'], 'category' => $data['category'], 'visibility' => $data['visibility'] ?? 'all']);
            if (isset($data['title'])) {
                $procedure->fill(array_intersect_key($data, array_flip(['title', 'category', 'visibility'])))->save();
            }
            $next = (int) $procedure->versions()->lockForUpdate()->max('version') + 1;
            $v = $procedure->versions()->create([
                'version' => $next,
                'content' => $this->html->clean($data['content']),
                'source' => $data['source'],
                'effective_from' => $data['effective_from'] ?? null,
                'review_at' => $data['review_at'] ?? null,
                'offline_allowed' => (bool) ($data['offline_allowed'] ?? false),
                'state' => ProcedureVersion::DRAFT,
                'created_by' => $by->id,
            ]);
            Audit::log('procedure.draft', $procedure, meta: ['version' => $next]);

            return $v;
        });
    }

    public function publish(User $by, ProcedureVersion $v): void
    {
        Gate::forUser($by)->authorize('publish-procedures');
        if ($v->state !== ProcedureVersion::DRAFT) {
            throw ValidationException::withMessages(['state' => 'Opublikować można tylko wersję roboczą.']);
        }
        DB::transaction(function () use ($by, $v) {
            ProcedureVersion::where('procedure_id', $v->procedure_id)->where('state', ProcedureVersion::PUBLISHED)
                ->lockForUpdate()->update(['state' => ProcedureVersion::SUPERSEDED]);
            $v->forceFill(['state' => ProcedureVersion::PUBLISHED, 'approved_by' => $by->id, 'published_at' => now()])->save();
            Audit::log('procedure.publish', $v->procedure, meta: ['version' => $v->version]);
        });
    }

    public function withdraw(User $by, ProcedureVersion $v, string $reason): void
    {
        Gate::forUser($by)->authorize('publish-procedures');
        if ($v->state !== ProcedureVersion::PUBLISHED || mb_strlen(trim($reason)) < 3) {
            throw ValidationException::withMessages(['reason' => 'Podaj powód wycofania opublikowanej wersji.']);
        }
        $v->forceFill(['state' => ProcedureVersion::WITHDRAWN, 'withdrawn_at' => now(), 'withdraw_reason' => trim($reason)])->save();
        Audit::log('procedure.withdraw', $v->procedure, meta: ['version' => $v->version]);
    }

    /** Biblioteka pracownika: wyłącznie opublikowane wersje zgodnie z widocznością (F-16). */
    public function library(User $user, ?string $q = null)
    {
        $mgmt = $user->hasAnyRole(['dyrekcja', 'koordynator']);

        return Procedure::query()
            ->whereHas('published')
            ->with('published')
            ->when(! $mgmt, fn ($w) => $w->where('visibility', 'all'))
            ->when($q, fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('category', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->orderBy('category')->orderBy('title')->get();
    }
}
