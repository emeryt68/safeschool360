<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;

/** Kontrola dostępu przy każdym pobraniu (F-23). */
class AttachmentController extends Controller
{
    public function __invoke(Attachment $attachment)
    {
        $this->authorize('view', $attachment->incident);
        abort_unless(in_array($attachment->scan_status, ['clean', 'skipped'], true), 404);

        return Storage::disk('private')->response($attachment->storage_key, null, [
            'Content-Type' => $attachment->mime,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="zalacznik"',
        ]);
    }
}
