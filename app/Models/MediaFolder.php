<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * A folder of a dashboard's media library. Folders only group files for editors;
 * a file keeps its storage path and URL whichever folder it is in.
 */
class MediaFolder extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'parent_id', 'tenant_id'];

    /** @var array<int|string, array<int, string>> paths() per dashboard, so a table renders them with one query */
    private static array $pathsByTenant = [];

    protected static function booted(): void
    {
        // Every save path, not only the form, refuses a parent inside the folder itself
        static::saving(function (MediaFolder $folder) {
            if ($folder->exists && $folder->parent_id !== null && in_array($folder->parent_id, $folder->selfAndDescendantIds(), true)) {
                throw ValidationException::withMessages(['parent_id' => __('filament.media_folders.parent_cycle')]);
            }
        });

        static::saved(fn () => static::$pathsByTenant = []);
        static::deleted(fn () => static::$pathsByTenant = []);

        // Deleting a folder never deletes files: its files and subfolders move up one level
        static::deleting(function (MediaFolder $folder) {
            Media::withoutGlobalScopes()->where('folder_id', $folder->getKey())->update(['folder_id' => $folder->parent_id]);
            static::withoutGlobalScopes()->where('parent_id', $folder->getKey())->update(['parent_id' => $folder->parent_id]);
        });
    }

    /**
     * Every folder of the current dashboard with its full path ("Parent / Child"), sorted by that path.
     *
     * @return array<int, string>
     */
    public static function paths(): array
    {
        $folders = static::query()->get(['id', 'parent_id', 'name'])->keyBy('id');

        $path = function (MediaFolder $folder, array $seen = []) use (&$path, $folders): string {
            $parent = $folders->get($folder->parent_id);

            return $parent && ! in_array($parent->id, $seen, true)
                ? $path($parent, [...$seen, $folder->id]).' / '.$folder->name
                : $folder->name;
        };

        return $folders->map(fn (MediaFolder $folder) => $path($folder))
            ->sort(fn (string $a, string $b) => strnatcasecmp($a, $b))
            ->all();
    }

    /** The full path of a folder of the current dashboard ("Parent / Child"), or null for none. */
    public static function pathOf(?int $folderId): ?string
    {
        if ($folderId === null) {
            return null;
        }

        return (static::$pathsByTenant[static::resolveTenant()?->getKey() ?? ''] ??= static::paths())[$folderId] ?? null;
    }

    /** @return list<int> this folder and every folder below it */
    public function selfAndDescendantIds(): array
    {
        $ids = [$this->getKey()];
        $level = $ids;

        while ($level !== []) {
            $level = static::query()->whereIn('parent_id', $level)->whereNotIn('id', $ids)->pluck('id')->all();
            $ids = [...$ids, ...$level];
        }

        return $ids;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'folder_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
