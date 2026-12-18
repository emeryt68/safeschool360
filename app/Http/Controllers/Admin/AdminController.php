<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MapVersion;
use App\Models\Outbox;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin.index', [
            'users' => User::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'drafts' => MapVersion::where('state', MapVersion::DRAFT)->count(),
            'outboxPending' => Outbox::whereNull('processed_at')->whereNull('failed_at')->where('created_at', '<', now()->subMinutes(5))->count(),
            'outboxFailed' => Outbox::whereNotNull('failed_at')->count(),
            'failedJobs' => DB::table('failed_jobs')->count(),
        ]);
    }
}
