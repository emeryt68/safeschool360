<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    use HasUlids;

    protected $fillable = ['incident_id', 'uploaded_by', 'storage_key', 'mime', 'size', 'scan_status', 'checksum'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
