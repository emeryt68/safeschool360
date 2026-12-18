<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MapVersion extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const ARCHIVED = 'archived';

    public const REJECTED = 'rejected';

    protected $fillable = ['floor_id', 'version', 'path', 'checksum', 'state', 'uploaded_by', 'approved_by', 'approved_at', 'notes'];

    protected $casts = ['approved_at' => 'datetime'];

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function objects(): HasMany
    {
        return $this->hasMany(MapObject::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
