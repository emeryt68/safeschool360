<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapObject extends Model
{
    public $timestamps = false;

    protected $fillable = ['map_version_id', 'location_id', 'svg_id'];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
