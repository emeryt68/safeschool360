<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Procedure;
use App\Models\ProcedureVersion;
use App\Modules\Procedures\ProcedureService;
use Illuminate\Http\Request;

/** F-17: redakcja i publikacja (dyrekcja); historia publikacji do odczytu (dyrekcja, admin). */
class ProcedureController extends Controller
{
    public function __construct(private ProcedureService $svc) {}

    private function rules(bool $withMeta): array
    {
        return ($withMeta ? ['title' => ['required', 'string', 'max:160'], 'category' => ['required', 'string', 'max:48'], 'visibility' => ['required', 'in:all,management']] : []) + [
            'content' => ['required', 'string', 'max:100000'],
            'source' => ['required', 'string', 'max:255'],
            'effective_from' => ['required', 'date'],
            'review_at' => ['required', 'date', 'after:effective_from'],
            'offline_allowed' => ['boolean'],
        ];
    }

    public function index()
    {
        return view('admin.procedures.index', ['procedures' => Procedure::with(['versions'])->orderBy('category')->orderBy('title')->get()]);
    }

    public function create()
    {
        return view('admin.procedures.form', ['procedure' => null]);
    }

    public function store(Request $request)
    {
        $v = $this->svc->createDraft($request->user(), null, $request->validate($this->rules(true)));

        return redirect()->route('admin.procedures.show', $v->procedure)->with('status', 'Zapisano wersję roboczą.');
    }

    public function show(Procedure $procedure)
    {
        return view('admin.procedures.show', ['procedure' => $procedure->load('versions.approver')]);
    }

    public function storeVersion(Request $request, Procedure $procedure)
    {
        $this->svc->createDraft($request->user(), $procedure, $request->validate($this->rules(false)));

        return back()->with('status', 'Zapisano nową wersję roboczą.');
    }

    public function publish(Request $request, ProcedureVersion $version)
    {
        $this->svc->publish($request->user(), $version);

        return back()->with('status', "Opublikowano wersję {$version->version}.");
    }

    public function withdraw(Request $request, ProcedureVersion $version)
    {
        $this->svc->withdraw($request->user(), $version, (string) $request->input('reason'));

        return back()->with('status', "Wycofano wersję {$version->version}.");
    }
}
