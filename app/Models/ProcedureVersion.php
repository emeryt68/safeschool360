<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcedureVersion extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const SUPERSEDED = 'superseded';

    public const WITHDRAWN = 'withdrawn';

    protected $fillable = ['procedure_id', 'version', 'content', 'source', 'pdf_path', 'state', 'effective_from',
        'review_at', 'offline_allowed', 'created_by', 'approved_by', 'published_at', 'withdrawn_at', 'withdraw_reason'];

    protected $casts = ['effective_from' => 'date', 'review_at' => 'date', 'offline_allowed' => 'boolean',
        'published_at' => 'datetime', 'withdrawn_at' => 'datetime'];

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function stateLabel(): string
    {
        return ['draft' => 'Robocza', 'published' => 'Opublikowana', 'superseded' => 'Zastąpiona', 'withdrawn' => 'Wycofana'][$this->state];
    }
}
