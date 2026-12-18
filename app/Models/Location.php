<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Location extends Model
{
    use HasUlids;

    /** Typy zgodne z atrybutem data-kind w SVG i legendą mapy. */
    public const TYPES = [
        'classroom' => 'Sala dydaktyczna',
        'administration' => 'Administracja',
        'sport' => 'Sala gimnastyczna i zaplecze',
        'circulation' => 'Komunikacja',
        'facility' => 'Sanitariaty, schody, winda',
        'utility' => 'Pomieszczenie uzupełniające',
        'technical' => 'Pomieszczenie techniczne',
        'library' => 'Biblioteka',
    ];

    protected $fillable = ['floor_id', 'code', 'name', 'type', 'active'];

    protected $casts = ['active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(fn (Location $l) => $l->search_name = Text::fold($l->code.' '.$l->name));
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** Wyszukiwanie po numerze i nazwie, działa bez polskich znaków (F-06). */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = Text::fold((string) $term);

        return $term === '' ? $q : $q->where('search_name', 'like', '%'.addcslashes($term, '%_\\').'%');
    }

    public function snapshot(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'floor' => $this->floor?->name];
    }
}
