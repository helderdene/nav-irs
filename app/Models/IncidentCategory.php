<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IncidentCategory extends Model
{
    /** @use HasFactory<\Database\Factories\IncidentCategoryFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'icon',
        'color',
        'sort_order',
    ];

    public function incidentTypes(): HasMany
    {
        return $this->hasMany(IncidentType::class);
    }

    /**
     * Scope to order by sort_order column.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Scope to eager load active types ordered by sort_order.
     */
    public function scopeWithActiveTypes(Builder $query): Builder
    {
        return $query->with(['incidentTypes' => fn (HasMany $q) => $q->where('is_active', true)->orderBy('sort_order')]);
    }
}
