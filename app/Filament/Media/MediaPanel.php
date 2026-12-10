<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Models\Media;
use App\Models\MediaFolder;
use Awcodes\Curator\Components\Modals\CuratorPanel;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Curator's picker panel, whose "edit item" modal uses our per-language media fields
 * and whose search reads the texts per language instead of their raw JSON.
 *
 * It browses the library's folders instead of the storage directories: the top level
 * holds the files in no folder, each folder its own files and subfolders, and uploads
 * land in the folder being browsed. The storage directory itself never changes.
 */
class MediaPanel extends CuratorPanel
{
    /** Navigation target of the top level; folders are "folder-<id>". */
    public const ROOT = 'library';

    #[Locked]
    public ?int $folderId = null;

    public function getDirectories(): void
    {
        $this->directories = collect(MediaFolder::query()->get(['id', 'parent_id', 'name']))
            ->mapWithKeys(fn (MediaFolder $folder): array => [static::folderKey($folder->id) => [
                'label' => $folder->name,
                'name' => static::folderKey($folder->id),
                'path' => static::folderKey($folder->id),
                'parent_path' => static::folderKey($folder->parent_id),
            ]])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->all();
    }

    public function getSubDirectories(): void
    {
        $this->subDirectories = collect($this->directories)->where('parent_path', static::folderKey($this->folderId))->all();
    }

    public function getBreadcrumbs(): void
    {
        $root = ['label' => __('filament.media.plural_label'), 'name' => static::ROOT, 'path' => static::ROOT, 'parent_path' => null];

        $this->breadcrumbs = $this->folderId === null
            ? [$root]
            : [$root, ...$this->generateBreadcrumbs(static::folderKey($this->folderId), $this->directories ?? [])];
    }

    public function handleDirectoryChange(string $directory): void
    {
        // Only folders of this dashboard that the panel loaded; anything else is ignored
        if ($directory !== static::ROOT && ! array_key_exists($directory, $this->directories ?? [])) {
            return;
        }

        $this->folderId = $directory === static::ROOT ? null : (int) Str::after($directory, 'folder-');
        $this->files = $this->getFiles();
    }

    public function getFiles(int $page = 0, bool $excludeSelected = false): array
    {
        $paginator = $this->getMediaScope()->query()
            ->where('folder_id', $this->folderId)
            ->orderBy('created_at', $this->defaultSort)
            ->paginate($this->defaultLimit, page: $page);

        $this->currentPage = $paginator->currentPage();
        $this->mediaCount = $paginator->total();
        $this->lastPage = $paginator->lastPage();

        $this->getSubDirectories();
        $this->getBreadcrumbs();

        return collect($paginator->items())->map(fn (Media $item): array => $item->toArray())->all();
    }

    /**
     * The package's action, with uploads filed into the folder being browsed. Its own
     * closure calls self::createMediaFiles(), which an override never reaches.
     */
    public function addFilesAction(bool $insertAfter = false): Action
    {
        return parent::addFilesAction($insertAfter)->action(function () use ($insertAfter): void {
            $media = $this->createMediaFiles();

            // The folder may have been deleted since the picker opened; the files then stay at the top level.
            // The lock keeps it from being deleted between the check and the update.
            $filed = $this->folderId !== null && $media !== [] && DB::transaction(function () use ($media): bool {
                if (! MediaFolder::query()->whereKey($this->folderId)->lockForUpdate()->exists()) {
                    return false;
                }

                return (bool) Media::query()->whereKey(array_column($media, 'id'))->update(['folder_id' => $this->folderId]);
            });
            if ($filed) {
                $media = array_map(fn (array $item): array => [...$item, 'folder_id' => $this->folderId], $media);
            }

            $this->form->fill();
            $this->files = [...$media, ...$this->files];
            $this->selected = $this->isMultiple ? [...$this->selected, ...$media] : array_slice($media, 0, 1);

            if ($insertAfter) {
                $this->dispatchInsertMedia();
            }
        });
    }

    private static function folderKey(?int $id): string
    {
        return $id === null ? static::ROOT : 'folder-'.$id;
    }

    /** @return list<string> JSON paths of a translatable column, one per content language */
    public static function translatedColumns(string $column): array
    {
        return array_map(fn (string $locale) => "{$column}->{$locale}", config('app.available_locales'));
    }

    public function updatedSearch(): void
    {
        if ($this->getSearchTerms() === []) {
            parent::updatedSearch();

            return;
        }

        $this->files = static::whereSearchMatches($this->getMediaScope()->query(), $this->search)
            ->orderBy('created_at', $this->defaultSort)
            ->limit(50)
            ->get()
            ->toArray();

        $this->currentPage = $this->lastPage;
    }

    /**
     * Same matching as the package: every term has to match, in any of the columns. Both sides
     * are lowercased because LIKE is case sensitive on PostgreSQL and on MySQL for values read
     * out of JSON; the library table searches the same way.
     */
    public static function whereSearchMatches(Builder $query, string $search): Builder
    {
        $columns = ['name', ...array_merge(...array_map(static::translatedColumns(...), ['title', 'alt', 'caption', 'description']))];
        $terms = preg_split('/[\s\-_]+/', mb_strtolower($search), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($terms as $term) {
            // '~' escapes the wildcards, as in the package: MySQL and PostgreSQL read a backslash differently
            $pattern = '%'.str_replace(['~', '%', '_'], ['~~', '~%', '~_'], $term).'%';
            $query->where(function (Builder $query) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    $query->orWhereRaw('lower('.$query->getGrammar()->wrap($column).") like ? escape '~'", [$pattern]);
                }
            });
        }

        return $query;
    }

    /** The edit modal shows the language whose field failed, as the edit page does. */
    protected function onValidationError(ValidationException $exception): void
    {
        parent::onValidationError($exception);

        $index = array_key_last($this->mountedActions);
        if ($index === null || ! array_key_exists('content_locale', $this->mountedActions[$index]['data'] ?? [])) {
            return;
        }
        $data = &$this->mountedActions[$index]['data'];
        $data['content_locale'] = MediaForm::localeToShow($exception, $data['content_locale'] ?? config('app.default_content_locale'));
    }

    public function editItemAction(): Action
    {
        return parent::editItemAction()
            ->schema(MediaForm::getAdditionalInformationFormSchema())
            ->fillForm(function (array $arguments): array {
                $record = $this->resolveAuthorizedMedia($arguments, 'update');

                return $record instanceof Media
                    ? [...$record->toArray(), ...collect($record->getTranslatableAttributes())->mapWithKeys(fn (string $field) => [$field => $record->getTranslations($field)])]
                    : [];
            })
            // A file moved to another folder leaves the one being browsed; a search result list stays as it is
            ->after(function (): void {
                if ($this->getSearchTerms() === []) {
                    $this->files = $this->getFiles();
                }
            });
    }
}
