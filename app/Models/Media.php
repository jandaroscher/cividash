<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Models;

use App\Exceptions\MediaInUseException;
use App\Models\Concerns\BelongsToTenant;
use App\Services\Media\MediaLibrary;
use Awcodes\Curator\Models\Media as CuratorMedia;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

/**
 * A file in the media library. Content fields store its id; the API resolves the id
 * to the stored path (see App\Services\Media\MediaLibrary). Queries only see the
 * current dashboard's files.
 *
 * Alt text, title, copyright, caption and description are kept per language. Read or
 * written as a plain string (as the media library package does), they are the default
 * content language's value.
 */
class Media extends CuratorMedia
{
    use BelongsToTenant;
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['alt', 'title', 'copyright', 'caption', 'description'];

    protected $fillable = [
        'disk',
        'directory',
        'folder_id',
        'visibility',
        'name',
        'path',
        'width',
        'height',
        'size',
        'type',
        'ext',
        'alt',
        'title',
        'description',
        'caption',
        'copyright',
        'exif',
        'curations',
        'file',
    ];

    protected static function booted(): void
    {
        // Every upload path (create page, multi upload, picker) creates the model, so this covers them all
        static::creating(function (Media $media) {
            $media->uploaded_by ??= auth()->id();
        });

        // Page responses are cached and show the library's texts where blocks leave them empty
        static::saved(function (Media $media) {
            if ($media->wasChanged(['alt', 'title', 'copyright'])) {
                $pages = collect(app(MediaLibrary::class)->usages($media))->where('type', 'pages')->pluck('id');
                Page::withoutGlobalScopes()->whereKey($pages)->get()->each->flushContentCache();
            }
        });

        // A file that content still uses is never deleted, so no page loses its image
        static::deleting(function (Media $media) {
            if (app(MediaLibrary::class)->usages($media) !== []) {
                throw new MediaInUseException;
            }
        });
    }

    public function getLocale(): string
    {
        return $this->translationLocale ?: config('app.default_content_locale');
    }

    /** The package and its picker read these texts from the array form, so they stay strings there. */
    public function attributesToArray(): array
    {
        $attributes = parent::attributesToArray();
        foreach (array_intersect($this->getTranslatableAttributes(), array_keys($attributes)) as $key) {
            $attributes[$key] = $this->getAttributeValue($key);
        }

        return $attributes;
    }

    /**
     * A taken name gets a counting suffix (report, report-1, report-2) instead of the package's
     * timestamp, so editors recognise the file. Every upload path names its files through here.
     */
    public static function uniqueName(string $disk, ?string $directory, string $name, ?string $ext = null, mixed $exceptKey = null): string
    {
        // A name of only symbols or non-Latin letters slugs to nothing; a long one would overflow the 255-character path column
        $name = $name === '' ? Str::lower((string) Str::ulid()) : rtrim(mb_strcut($name, 0, 150), '-');
        $candidate = $name;
        for ($count = 1; static::isNameTaken($disk, $directory, $candidate, $ext, $exceptKey); $count++) {
            $candidate = "{$name}-{$count}";
        }

        // A multi upload names all its files before any record exists, so the name is held for the request
        static::reservedNames()[static::reservedNameKey($disk, $directory, $candidate)] = true;

        return $candidate;
    }

    /**
     * Absolute on the host the editor signed in through, so "Copy URL" gives a link that works
     * outside the admin; the local disk's URL is only a path. Object storage URLs stay as they are.
     */
    public function url(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => ($url = static::resolveUrl($this->disk, $this->path, $this->visibility)) === null ? null : url($url),
        )->shouldCache();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** The library folder editors filed it in; it never changes the storage path. */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
