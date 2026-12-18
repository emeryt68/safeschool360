<?php

namespace App\Http\Controllers;

use App\Models\Procedure;
use App\Modules\Procedures\ProcedureService;
use Illuminate\Http\Request;

/** F-16, F-18: biblioteka opublikowanych procedur. */
class ProcedureController extends Controller
{
    public function index(Request $request, ProcedureService $svc)
    {
        $q = trim((string) $request->query('q', ''));

        return view('procedures.index', ['procedures' => $svc->library($request->user(), $q ?: null)->groupBy('category'), 'q' => $q]);
    }

    public function show(Request $request, Procedure $procedure)
    {
        $v = $procedure->published;
        abort_unless($v, 404); // nieopublikowana lub wycofana – niewidoczna
        $mgmt = $request->user()->hasAnyRole(['dyrekcja', 'koordynator']);
        abort_unless($procedure->visibility === 'all' || $mgmt, 404);

        // Wersja do zapisu offline: tylko dopuszczone, niespersonalizowane (bez danych użytkownika) – F-18.
        if ($request->boolean('offline')) {
            abort_unless($v->offline_allowed && $procedure->visibility === 'all', 404);

            return response()->view('procedures.offline', ['p' => $procedure, 'v' => $v])
                ->header('Cache-Control', 'private, max-age=0');
        }

        return view('procedures.show', ['p' => $procedure, 'v' => $v]);
    }
}
