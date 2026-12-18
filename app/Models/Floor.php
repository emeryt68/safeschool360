<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Floor extends Model
{
    protected $fillable = ['building_id', 'name', 'level'];

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function mapVersions(): HasMany
    {
        return $this->hasMany(MapVersion::class);
    }

    public function publishedMap(): HasOne
    {
        return $this->hasOne(MapVersion::class)->where('state', MapVersion::PUBLISHED);
    }
}
