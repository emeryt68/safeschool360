<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Modules\Procedures\ProcedureService;
use Illuminate\Http\Request;

/** /dashboard: szybkie zgłoszenie, moje sprawy, przydzielone, powiadomienia, procedury. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ProcedureService $procedures)
    {
        $u = $request->user();

        return view('dashboard', [
            'mine' => Incident::visibleTo($u)->where('author_id', $u->id)->with('category')->latest()->limit(5)->get(),
            'assigned' => Incident::visibleTo($u)->where('assignee_id', $u->id)->whereNotIn('status', ['closed', 'cancelled'])->with('category')->orderByDesc('priority')->limit(5)->get(),
            'queue' => $u->handledCategoryIds() ? Incident::visibleTo($u)->whereNull('assignee_id')->where('status', 'new')->whereIn('category_id', $u->handledCategoryIds())->count() : 0,
            'notifications' => $u->inbox()->whereNull('read_at')->with('incident:id,public_id,number')->latest()->limit(5)->get(),
            'procedures' => $procedures->library($u)->take(6),
        ]);
    }
}
