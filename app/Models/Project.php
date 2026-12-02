<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Project extends Model
{
    public const LOCALES = ['fr', 'en', 'de'];

    protected $fillable = [
        'image', 'sort_order', 'is_published',
        'category_fr', 'title_fr', 'description_fr', 'image_alt_fr', 'link_fr',
        'category_en', 'title_en', 'description_en', 'image_alt_en', 'link_en',
        'category_de', 'title_de', 'description_de', 'image_alt_de', 'link_de',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // A new project goes to the end of the list.
        static::creating(function (Project $project) {
            $project->sort_order ??= (int) static::max('sort_order') + 1;
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Value for a locale, falling back to French when that translation is empty or only whitespace. */
    public function localized(string $field, string $locale): ?string
    {
        $value = $this->{"{$field}_{$locale}"};

        return blank($value) ? $this->{"{$field}_fr"} : trim($value);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
