<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Procedure extends Model
{
    use HasUlids;

    protected $fillable = ['title', 'category', 'visibility'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ProcedureVersion::class)->orderByDesc('version');
    }

    public function published(): HasOne
    {
        return $this->hasOne(ProcedureVersion::class)->where('state', ProcedureVersion::PUBLISHED);
    }
}
