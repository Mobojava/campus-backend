<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['parent_id', 'name', 'icon', 'sort_order', 'is_active', 'requires_samad'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'requires_samad' => 'boolean'];
    }

    public function effectiveRequiresSamad(): bool
    {
        $category = $this;
        $visited = [];

        while ($category instanceof self && ! in_array($category->id, $visited, true)) {
            $visited[] = $category->id;

            if ($category->requires_samad) {
                return true;
            }

            $category = $category->parent;
        }

        return false;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
