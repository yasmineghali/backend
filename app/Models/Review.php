<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    public const LOCALES = ['fr', 'en', 'de'];

    public const SOURCES = [
        'google' => 'Google',
        'linkedin' => 'LinkedIn',
        'email' => 'E-mail',
        'other' => 'Other',
    ];

    protected $fillable = [
        'author', 'author_title', 'rating',
        'text_fr', 'text_en', 'text_de',
        'source', 'source_url', 'reviewed_at',
        'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'reviewed_at' => 'date',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // A new review goes to the end of the list.
        static::creating(function (Review $review) {
            $review->sort_order ??= (int) static::max('sort_order') + 1;
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Text for a locale, falling back to French when that translation is empty or only whitespace. */
    public function localizedText(string $locale): string
    {
        $text = $this->{"text_{$locale}"};

        return blank($text) ? $this->text_fr : trim($text);
    }
}
