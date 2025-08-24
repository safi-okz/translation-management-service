<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;

class Translation extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'locale_id',
        'namespace',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the locale for this translation.
     */
    public function locale(): BelongsTo
    {
        return $this->belongsTo(Locale::class);
    }

    /**
     * Get the tags for this translation.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(TranslationTag::class, 'translation_tag_pivot', 'translation_id', 'translation_tag_id');
    }

    /**
     * Scope to get only active translations.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Scope to filter by namespace.
     */
    public function scopeNamespace(Builder $query, string $namespace): void
    {
        $query->where('namespace', $namespace);
    }

    /**
     * Scope to filter by locale.
     */
    public function scopeLocale(Builder $query, string $localeCode): void
    {
        $query->whereHas('locale', function ($q) use ($localeCode) {
            $q->where('code', $localeCode);
        });
    }

    /**
     * Scope to search by key or value.
     */
    public function scopeSearch(Builder $query, string $search): void
    {
        $query->where(function ($q) use ($search) {
            $q->where('key', 'like', "%{$search}%")
                ->orWhere('value', 'like', "%{$search}%");
        });
    }

    /**
     * Scope to filter by tags.
     */
    public function scopeWithTags(Builder $query, array $tagNames): void
    {
        $query->whereHas('tags', function ($q) use ($tagNames) {
            $q->whereIn('name', $tagNames);
        });
    }

    /**
     * Scope to optimize queries for export operations.
     */
    public function scopeForExport(Builder $query): void
    {
        $query->select(['key', 'value', 'locale_id', 'namespace'])
            ->with('locale:id,code')
            ->where('is_active', true);
    }

    /**
     * Scope to optimize queries for listing with minimal data.
     */
    public function scopeForListing(Builder $query): void
    {
        $query->with(['locale:id,code,name', 'tags:id,name,description'])
            ->where('is_active', true);
    }
}
