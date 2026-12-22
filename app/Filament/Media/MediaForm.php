<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Filament\Fabricator\Resources\PageResource;
use App\Filament\Pages\ManageBranding;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\TileResource;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\MetricDefinition;
use App\Services\Media\MediaLibrary;
use Awcodes\Curator\Components\Forms\Uploader;
use Awcodes\Curator\Resources\Media\Schemas\MediaForm as CuratorMediaForm;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToWriteFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;
use WeakMap;

/**
 * Curator's media form with its texts per language, a copyright field, the uploader and the list of places that use the file.
 * Curations and file swap are off, so the preview is a plain section instead of a single tab.
 */
class MediaForm extends CuratorMediaForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = fn (ViewField $component, $record) => $component->state($record);

        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Section::make(trans('curator::forms.sections.file'))
                            ->hiddenOn('edit')
                            ->schema([static::getUploaderField()->required()]),
                        Section::make(trans('curator::forms.sections.preview'))
                            ->hiddenOn('create')
                            ->schema([
                                ViewField::make('preview')
                                    ->view('curator::components.forms.preview')
                                    ->hiddenLabel()
                                    ->dehydrated(false)
                                    ->afterStateHydrated($record),
                            ]),
                        Section::make(trans('curator::forms.sections.details'))
                            ->schema([
                                ViewField::make('details')
                                    ->view('filament.media.details')
                                    ->hiddenLabel()
                                    ->dehydrated(false)
                                    ->columnSpan('full')
                                    ->afterStateHydrated($record),
                            ]),
                    ])
                    ->columnSpan(['md' => 'full', 'lg' => 2]),
                Group::make()
                    ->schema([
                        Section::make(trans('curator::forms.sections.meta'))
                            ->schema(static::getAdditionalInformationFormSchema()),
                    ])
                    ->columnSpan(['md' => 'full', 'lg' => 1]),
            ])
            ->columns(['lg' => 3]);
    }

    /** Hidden label, still read out by screen readers: without one it falls back to the English field name. */
    public static function getUploaderField(): Uploader
    {
        return parent::getUploaderField()->label(trans('curator::forms.sections.file'));
    }

    /**
     * Curator stores through Livewire's storeAs(), which ignores a failed write on a disk that
     * does not throw. Check that the files arrived, so a rejected upload fails instead of
     * leaving a library entry without its file.
     *
     * The uploader deletes each temporary file once it is stored. Store the whole selection
     * before it does, so that when one file fails, submitting again still has all of them.
     */
    public static function verifyingUploads(Uploader $uploader): Uploader
    {
        /** @var WeakMap<TemporaryUploadedFile, array<string, mixed>|false> $stored */
        $stored = new WeakMap;

        return $uploader->saveUploadedFileUsing(static function (Uploader $component, TemporaryUploadedFile $file) use ($stored): ?array {
            if (! isset($stored[$file])) {
                foreach (static::storeAllOrNone($component) as [$upload, $attributes]) {
                    $stored[$upload] = $attributes ?? false;
                }
            }

            return $stored[$file] ?: null;
        });
    }

    /**
     * @return array<int, array{TemporaryUploadedFile, array<string, mixed>|null}>
     *
     * @throws UnableToWriteFile when a file did not reach its disk
     */
    private static function storeAllOrNone(Uploader $component): array
    {
        $results = [];

        try {
            foreach (Arr::wrap($component->getRawState()) as $file) {
                if (! $file instanceof TemporaryUploadedFile) {
                    continue;
                }

                $attributes = $component->storeUploadedFile($file);
                $results[] = [$file, $attributes];

                // Null means there was no upload to store, or that the disk rejected an SVG
                if ($attributes === null ? $file->exists() : ! $component->getDisk()->exists($attributes['path'])) {
                    throw UnableToWriteFile::atLocation($attributes['path'] ?? $file->getClientOriginalName(), 'The file is missing after the upload.');
                }
            }
        } catch (Throwable $e) {
            foreach (array_filter(array_column($results, 1)) as $attributes) {
                rescue(fn () => $component->getDisk()->delete($attributes['path']));
            }

            throw $e;
        }

        return $results;
    }

    public static function getAdditionalInformationFormSchema(): array
    {
        // The package's text fields are single-value; ours are per language, behind one language switch
        $fields = array_values(array_filter(
            parent::getAdditionalInformationFormSchema(),
            fn ($field) => ! in_array($field->getName(), ['alt', 'title', 'caption', 'description'], true),
        ));

        return [
            static::localeField(),
            ...$fields,
            ...static::translatedFields(),
            static::folderField(),
            TextEntry::make('usages')
                ->label(__('filament.media.usages'))
                ->hidden(fn (?Media $record): bool => $record === null) // also the picker's edit modal, which has no record
                ->state(fn (?Media $record): HtmlString => static::usageList($record)),
        ];
    }

    /** @return list<string> content languages, the default one first */
    public static function contentLocales(): array
    {
        $default = config('app.default_content_locale');

        return collect(config('app.available_locales'))->sortBy(fn (string $locale) => $locale !== $default)->values()->all();
    }

    /**
     * Fields of every language are validated, also the hidden ones. After a failed save the
     * language on screen stays when it shows an error, else the first language with one is shown.
     */
    public static function localeToShow(ValidationException $exception, string $active): string
    {
        $failed = collect(array_keys($exception->errors()))
            ->map(fn (string $key): string => Str::afterLast($key, '.'))
            ->intersect(static::contentLocales());

        return $failed->isEmpty() || $failed->contains($active) ? $active : $failed->first();
    }

    /** The folder in the library; offers only the current dashboard's folders. */
    public static function folderField(): Select
    {
        return Select::make('folder_id')
            ->label(__('filament.media_folders.label'))
            ->placeholder(__('filament.media_folders.none'))
            ->options(fn (): array => MediaFolder::paths())
            ->searchable();
    }

    /**
     * The language switch of the picker's edit modal. The edit and create pages have the
     * header switch of the other translatable pages instead, which sets their activeLocale.
     */
    protected static function localeField(): ToggleButtons
    {
        return ToggleButtons::make('content_locale')
            ->label(__('lara-zeus-spatie-translatable::actions.active_locale.label'))
            ->options(collect(static::contentLocales())->mapWithKeys(fn (string $locale) => [$locale => filament('spatie-translatable')->getLocaleLabel($locale) ?? $locale])->all())
            ->formatStateUsing(fn (?string $state): string => $state ?? config('app.default_content_locale'))
            ->inline()
            ->grouped()
            ->live()
            ->dehydrated(false)
            ->hidden(fn ($livewire): bool => property_exists($livewire, 'activeLocale'));
    }

    /**
     * Every text field once per content language; only the switched-to language is shown.
     * The others still save, and an empty one falls back to the default language.
     *
     * @return list<Field>
     */
    protected static function translatedFields(): array
    {
        $default = config('app.default_content_locale');
        $fields = [
            'alt' => fn (string $name) => TextInput::make($name)->label(trans('curator::forms.fields.alt'))->maxLength(255),
            'title' => fn (string $name) => TextInput::make($name)->label(trans('curator::forms.fields.title'))->maxLength(255),
            'copyright' => fn (string $name) => TextInput::make($name)->label(__('filament.media.copyright'))->maxLength(255),
            'caption' => fn (string $name) => Textarea::make($name)->label(trans('curator::forms.fields.caption'))->rows(2),
            'description' => fn (string $name) => Textarea::make($name)->label(trans('curator::forms.fields.description'))->rows(2),
        ];

        $components = [];
        foreach ($fields as $name => $make) {
            foreach (static::contentLocales() as $locale) {
                $components[] = $make("{$name}.{$locale}")
                    ->live(onBlur: true)
                    ->visible(fn (Get $get, $livewire): bool => $locale === static::activeLocale($get, $livewire))
                    ->dehydratedWhenHidden()
                    ->helperText(fn (?string $state): ?string => $locale !== $default && blank($state)
                        ? __('filament.media.uses_default_locale', ['locale' => strtoupper($default)])
                        : null);
            }
        }

        return $components;
    }

    /** The page's header switch where there is one, else the form's own. */
    protected static function activeLocale(Get $get, $livewire): string
    {
        return (property_exists($livewire, 'activeLocale') ? $livewire->activeLocale : $get('content_locale'))
            ?? config('app.default_content_locale');
    }

    protected static function usageList(?Media $record): HtmlString
    {
        $usages = $record ? app(MediaLibrary::class)->usages($record) : [];

        if ($usages === []) {
            return new HtmlString(e(__('filament.media.no_usages')));
        }

        $items = array_map(function (array $usage): string {
            $url = static::usageUrl($usage);
            $label = e($usage['label']);

            return '<li>'.($url ? '<a class="fi-link" href="'.e($url).'">'.$label.'</a>' : $label).'</li>';
        }, $usages);

        return new HtmlString('<ul class="list-disc ps-4">'.implode('', $items).'</ul>');
    }

    /** @param array{type: string, id: int, label: string} $usage */
    protected static function usageUrl(array $usage): ?string
    {
        return rescue(fn (): ?string => match ($usage['type']) {
            'pages' => PageResource::getUrl('edit', ['record' => $usage['id']]),
            'tiles' => TileResource::getUrl('edit', ['record' => $usage['id']]),
            'metric_definitions' => TileResource::getUrl('edit', ['record' => MetricDefinition::withoutGlobalScopes()->find($usage['id'])?->tile_id]),
            'categories' => CategoryResource::getUrl('edit', ['record' => $usage['id']]),
            'footer_navigations' => ManageSiteSettings::getUrl(),
            'settings' => ManageBranding::getUrl(),
            default => null,
        }, null, false);
    }
}
