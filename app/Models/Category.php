<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['slug', 'name', 'confidential', 'photos_allowed', 'active', 'routing_group_id', 'retention_days'];

    protected $casts = ['confidential' => 'boolean', 'photos_allowed' => 'boolean', 'active' => 'boolean'];

    public function routingGroup(): BelongsTo
    {
        return $this->belongsTo(RoutingGroup::class);
    }

    public function grants(): HasMany
    {
        return $this->hasMany(CategoryGrant::class);
    }
}
