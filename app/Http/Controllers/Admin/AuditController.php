<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** F-22: odczyt wyłącznie dla audytora; brak edycji z interfejsu. Filtry: aktor, operacja, data, obiekt. */
class AuditController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['actor' => ['nullable', 'integer'], 'action' => ['nullable', 'string', 'max:64'], 'object' => ['nullable', 'string', 'max:64'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $tz = config('safeschool.display_timezone');
        $logs = AuditLog::with('actor:id,name')
            ->when($f['actor'] ?? null, fn ($q, $v) => $q->where('actor_id', $v))
            ->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', 'like', $v.'%'))
            ->when($f['object'] ?? null, fn ($q, $v) => $q->where('object_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', CarbonImmutable::parse($v, $tz)->startOfDay()->utc()))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', CarbonImmutable::parse($v, $tz)->endOfDay()->utc()))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit', ['logs' => $logs, 'actors' => User::orderBy('name')->get(['id', 'name']), 'actions' => AuditLog::distinct()->orderBy('action')->pluck('action')]);
    }
}
