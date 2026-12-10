<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Models;

use App\Models\Concerns\AssignsSequentialPosition;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Tile extends Model
{
    use AssignsSequentialPosition;
    use BelongsToTenant;
    use HasFactory;
    use HasTranslations;

    protected function positionScopeColumn(): string
    {
        return 'tenant_id';
    }

    protected static function booted(): void
    {
        // Not "saving": that runs before BelongsToTenant assigns the tenant the slugs must be unique in.
        $buildSlugs = function (self $tile) {
            if (! Schema::hasColumn($tile->getTable(), 'slug')) {
                return;
            }

            // Locks the tenant row until save() commits, so two saves cannot both find the same slug free.
            Tenant::query()->whereKey($tile->tenant_id)->lockForUpdate()->value('id');

            $tile->slug = static::buildSlugs($tile);
        };
        static::creating($buildSlugs);
        static::updating($buildSlugs);
    }

    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(fn () => parent::save($options));
    }

    // List of JSON columns to translate:
    public array $translatable = [
        'title',
        'description',
        'hint',
        'slug',
        'meta_title',
        'meta_description',
        'background_blocks',
    ];

    protected $fillable = [
        'title',
        'description',
        'hint',
        'slug',
        'icon',
        'position',
        'time_granularity',
        'background_blocks',
        'is_public',
        'meta_title',
        'meta_description',
        'meta_image',
        'tenant_id',
    ];

    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'hint' => 'array',
        'slug' => 'array',
        'background_blocks' => 'array',
        'is_public' => 'boolean',
        'meta_title' => 'array',
        'meta_description' => 'array',
        'last_synced_at' => 'datetime',
        'legacy_id' => 'integer',
    ];

    /**
     * Defines the many-to-many relationship between the tile and Category models.
     *
     * @return BelongsToMany Relationship instance for the associated Category models.
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Get the handlungsfelder (categories) that belong to this tile.
     * Alias for categories() for consistency with new naming.
     */
    public function handlungsfelder()
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Get the time periods for this tile, ordered by sort then period_key.
     */
    public function timePeriods()
    {
        return $this->hasMany(TimePeriod::class)->orderBy('sort')->orderBy('period_key');
    }

    /**
     * Get the has-many relationship for metric definitions belonging to this tile.
     *
     * @return HasMany A has-many relationship to MetricDefinition models.
     */
    public function metricDefinitions()
    {
        return $this->hasMany(MetricDefinition::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get the tenant that owns the tile.
     *
     * @return BelongsTo The tenant that owns the tile.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Build the frontend URL for this tile.
     *
     * @param  array<string, mixed>  $args
     */
    public function getUrl(array $args = []): string
    {
        $locale = $args['locale'] ?? app()->getLocale();
        $slug = $this->getTranslation('slug', $locale, false)
            ?: $this->getTranslation('slug', 'de', false);

        $slug = trim((string) $slug, '/');
        $suffix = $slug === '' ? '' : '/'.$slug;

        if ($locale === 'en') {
            return '/en/tiles'.$suffix;
        }

        return '/tiles'.$suffix;
    }

    public function getFrontendUrl(array $args = []): string
    {
        $path = $this->getUrl($args);
        $tenant = $this->tenant;

        if ($tenant && $tenant->domain) {
            $scheme = request()->getScheme();

            return "{$scheme}://{$tenant->domain}{$path}";
        }

        return $path;
    }

    protected static function buildSlugs(self $tile): array
    {
        $slugs = $tile->getTranslations('slug');

        if (! is_array($slugs)) {
            $slugs = [];
        }
        $locales = config('app.available_locales', ['de', 'en']);

        if (! is_array($locales) || $locales === []) {
            $locales = ['de', 'en'];
        }

        foreach ($locales as $locale) {
            $slug = static::normalizeSlug((string) ($slugs[$locale] ?? ''));

            if ($slug === '') {
                $title = $tile->getTranslation('title', $locale, false)
                    ?: $tile->getTranslation('title', 'de', false);
                $slug = filled($title) ? Str::slug($title) : '';
            }

            // An unchanged slug keeps its URL, even if an older duplicate shares it.
            $unchanged = $tile->exists && $slug === (($tile->getOriginal('slug') ?? [])[$locale] ?? null);
            if ($slug === '') {
                unset($slugs[$locale]);
            } else {
                $slugs[$locale] = $unchanged ? $slug : static::uniqueSlug($tile, (string) $locale, $slug);
            }
        }

        return $slugs;
    }

    /**
     * The tile URL is one path segment, and many web servers reject an encoded "/".
     */
    protected static function normalizeSlug(string $slug): string
    {
        return trim(str_replace('/', '-', $slug), " \t\n\r\0\x0B-");
    }

    /**
     * Tiles are looked up by slug per locale, so two tiles of a tenant must not share one.
     */
    protected static function uniqueSlug(self $tile, string $locale, string $slug): string
    {
        if (! in_array($locale, ['de', 'en'], true)) {
            return $slug;
        }

        $taken = fn (string $candidate) => static::withoutGlobalScope('tenant')
            ->where('tenant_id', $tile->tenant_id)
            ->when($tile->exists, fn ($query) => $query->whereKeyNot($tile->getKey()))
            ->whereTranslation('slug', $locale, $candidate)
            ->exists();

        $candidate = $slug;
        for ($n = 2; $taken($candidate); $n++) {
            $candidate = "{$slug}-{$n}";
        }

        return $candidate;
    }
}
