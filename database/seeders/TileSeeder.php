<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\Tile;
use App\Services\MediaDownloadService;
use App\Services\ParsedTile;
use Filament\Facades\Filament;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Seeder for Tiles from dashboard.json.
 *
 * Seeds tiles (kacheln) from a legacy dashboard.json export.
 * Supports idempotent upserts, background block transformation, and category relationships.
 */
class TileSeeder extends Seeder
{
    protected MediaDownloadService $mediaDownloadService;

    public function __construct()
    {
        $this->mediaDownloadService = new MediaDownloadService;
    }

    /**
     * Create or update Tile records from parsed tile data and synchronize their category relations.
     *
     * @param  Collection<int, ParsedTile>  $tiles  Collection of parsed tiles to seed.
     * @param  array<string, int>  $categoryIdMap  Map of original category ID to database ID (Handlungsfelder).
     * @param  array<string, int>  $dimensionCategoryMap  Map of dimension key to category ID.
     * @param  array<int, int>  $sdgCategoryMap  Map of original SDG ID to category ID.
     * @return array<string, int> Map of original tile ID to database ID.
     */
    public function run(
        Collection $tiles,
        array $categoryIdMap,
        array $dimensionCategoryMap = [],
        array $sdgCategoryMap = [],
    ): array {
        $tileIdMap = [];

        // Console runs skip the tenant scope; legacy IDs are only unique per dashboard.
        $tenantId = (Filament::getTenant() ?? Tenant::where('slug', 'default')->first())?->id;

        foreach ($tiles as $parsedTile) {
            $titleDe = $parsedTile->title;

            // The legacy ID survives a renamed title; matching by title alone would create a
            // second tile with the same legacy ID and break the unique index.
            $query = fn () => $tenantId
                ? Tile::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)
                : Tile::query();
            $tile = $query()->where('legacy_id', $parsedTile->id)->first()
                ?? $query()->whereTranslation('title', 'de', $titleDe)->first();

            $sourceHash = $this->calculateSourceHash($parsedTile);

            if (! $tile) {
                $tile = new Tile;
                $tile->title = [
                    'de' => $parsedTile->title,
                    'en' => $parsedTile->titleEn,
                ];
                $tile->description = [
                    'de' => $parsedTile->description,
                    'en' => $parsedTile->descriptionEn,
                ];
                $iconPath = $this->downloadIcon($parsedTile->icon);
                $tile->icon = $iconPath;
                $tile->position = $parsedTile->position ?? 0;
                $tile->hint = $this->hint($parsedTile);
                $this->setTranslatableBackgroundBlocks($tile, $parsedTile);
                $tile->legacy_id = $parsedTile->id;
                $tile->last_synced_at = now();
                $tile->source_hash = $sourceHash;
                $tile->save();
            } else {
                $needsUpdate = false;

                if ($tile->getTranslation('title', 'de') !== $parsedTile->title) {
                    $tile->setTranslation('title', 'de', $parsedTile->title);
                    $needsUpdate = true;
                }
                if ($parsedTile->titleEn !== null && $tile->getTranslation('title', 'en') !== $parsedTile->titleEn) {
                    $tile->setTranslation('title', 'en', $parsedTile->titleEn);
                    $needsUpdate = true;
                }

                if ($parsedTile->description !== null && $tile->getTranslation('description', 'de') !== $parsedTile->description) {
                    $tile->setTranslation('description', 'de', $parsedTile->description);
                    $needsUpdate = true;
                }
                if ($parsedTile->descriptionEn !== null && $tile->getTranslation('description', 'en') !== $parsedTile->descriptionEn) {
                    $tile->setTranslation('description', 'en', $parsedTile->descriptionEn);
                    $needsUpdate = true;
                }

                $newIcon = $this->downloadIcon($parsedTile->icon);
                if ($tile->icon !== $newIcon) {
                    $tile->icon = $newIcon;
                    $needsUpdate = true;
                }
                if ($tile->position !== ($parsedTile->position ?? 0)) {
                    $tile->position = $parsedTile->position ?? 0;
                    $needsUpdate = true;
                }

                if ($tile->getTranslations('hint') !== array_filter($this->hint($parsedTile))) {
                    $tile->hint = $this->hint($parsedTile);
                    $needsUpdate = true;
                }

                $oldDe = $tile->getTranslation('background_blocks', 'de');
                $oldEn = $tile->getTranslation('background_blocks', 'en');
                $newBlocks = $this->transformBackgroundBlocks($parsedTile);
                $newDeBlocks = $newBlocks['de'] ?? [];
                $newEnBlocks = $newBlocks['en'] ?? [];
                if ($oldDe !== $newDeBlocks || $oldEn !== $newEnBlocks) {
                    $tile->setTranslation('background_blocks', 'de', $newDeBlocks);
                    $tile->setTranslation('background_blocks', 'en', $newEnBlocks);
                    $needsUpdate = true;
                }

                if ($tile->legacy_id !== $parsedTile->id) {
                    $tile->legacy_id = $parsedTile->id;
                    $needsUpdate = true;
                }

                if ($tile->source_hash !== $sourceHash) {
                    $tile->source_hash = $sourceHash;
                    $tile->last_synced_at = now();
                    $needsUpdate = true;
                }

                if ($needsUpdate) {
                    $tile->save();
                }
            }

            // Attach categories across all groups
            $categoryIds = $this->mapCategoryIds($parsedTile->categoryIds, $categoryIdMap);

            if (! empty($dimensionCategoryMap) && $parsedTile->handlungsdimension) {
                $dimensionKey = strtr($parsedTile->handlungsdimension, ['ü' => 'ue', 'ä' => 'ae', 'ö' => 'oe', 'ß' => 'ss']);
                $dimensionCategoryId = $dimensionCategoryMap[$dimensionKey] ?? $dimensionCategoryMap[$parsedTile->handlungsdimension] ?? null;
                if ($dimensionCategoryId) {
                    $categoryIds[] = $dimensionCategoryId;
                }
            }

            if (! empty($sdgCategoryMap)) {
                $sdgCategoryIds = $this->mapSDGZielIds($parsedTile->sdgZielIds, $sdgCategoryMap);
                $categoryIds = array_merge($categoryIds, $sdgCategoryIds);
            }

            $tile->categories()->sync(array_unique($categoryIds));

            $tileIdMap[$parsedTile->id] = $tile->id;

            if ($this->command) {
                $this->command->info("Tile seeded: {$parsedTile->title} (ID: {$tile->id})");
            }
        }

        return $tileIdMap;
    }

    protected function generateSlug(string $title): string
    {
        return Str::slug($title);
    }

    /**
     * Set translatable background blocks on a tile (for new tiles).
     */
    protected function setTranslatableBackgroundBlocks(Tile $tile, ParsedTile $parsedTile): void
    {
        $blocks = $this->transformBackgroundBlocks($parsedTile);
        if ($blocks === null) {
            return;
        }
        $tile->setTranslation('background_blocks', 'de', $blocks['de'] ?? []);
        $tile->setTranslation('background_blocks', 'en', $blocks['en'] ?? []);
    }

    /**
     * Transform tile content into per-locale Fabricator background blocks with jump mark labels.
     *
     * @return array{de: array, en: array}|null
     */
    protected function transformBackgroundBlocks(ParsedTile $tile): ?array
    {
        $deBlocks = [];
        $enBlocks = [];
        $validBlockTypes = $this->getValidBlockTypes();

        if (! empty($tile->backgroundText)) {
            $blockType = $this->validateBlockType('text-image', $validBlockTypes);
            $image = $this->downloadImage($tile->backgroundImage, 'background');

            $deBlocks[] = ['type' => $blockType, 'data' => $this->textImageData('Hintergrund', $tile->backgroundText, $image, $tile->backgroundImageCopyright)];
            $enBlocks[] = ['type' => $blockType, 'data' => $this->textImageData('About', $tile->backgroundTextEn, $image, $tile->backgroundImageCopyright)];
        }

        if (! empty($tile->sliderData)) {
            $deSliderItems = [];
            $enSliderItems = [];
            foreach ($tile->sliderData as $sliderItem) {
                $sliderImagePath = $this->downloadImage($sliderItem['image'] ?? null, 'slider');
                $sliderCopyright = $sliderImagePath ? ($sliderItem['image_copyright'] ?? null) : null;

                $deItem = array_filter([
                    'title' => $sliderItem['title'] ?? null,
                    'description' => $this->paragraphs($sliderItem['text'] ?? null),
                    'image' => $sliderImagePath,
                    'image_copyright' => $sliderCopyright,
                    'link_url' => $sliderItem['link'] ?? null,
                    'link_text' => null,
                ], fn ($value) => $value !== null);

                if (! empty($deItem)) {
                    $deSliderItems[] = $deItem;
                }

                $enItem = array_filter([
                    'title' => $sliderItem['title_en'] ?? null,
                    'description' => $this->paragraphs($sliderItem['text_en'] ?? null),
                    'image' => $sliderImagePath,
                    'image_copyright' => $sliderCopyright,
                    'link_url' => $sliderItem['link'] ?? null,
                    'link_text' => null,
                ], fn ($value) => $value !== null);

                if (! empty($enItem)) {
                    $enSliderItems[] = $enItem;
                }
            }

            if (! empty($deSliderItems)) {
                $blockType = $this->validateBlockType('slider', $validBlockTypes);
                $deBlocks[] = [
                    'type' => $blockType,
                    'data' => [
                        'items' => $deSliderItems,
                        'jump_mark_label' => 'Unser Engagement',
                    ],
                ];
                $enBlocks[] = [
                    'type' => $blockType,
                    'data' => [
                        'items' => $enSliderItems,
                        'jump_mark_label' => 'Engagement',
                    ],
                ];
            }
        }

        if (! empty($tile->contributionText)) {
            $blockType = $this->validateBlockType('text-image', $validBlockTypes);
            $image = $this->downloadImage($tile->contributionImage, 'background');

            $deBlocks[] = ['type' => $blockType, 'data' => $this->textImageData('Ihr Beitrag', $tile->contributionText, $image, $tile->contributionImageCopyright)];
            $enBlocks[] = ['type' => $blockType, 'data' => $this->textImageData('Your contribution', $tile->contributionTextEn, $image, $tile->contributionImageCopyright)];
        }

        if (empty($deBlocks) && empty($enBlocks)) {
            return null;
        }

        if (! $tile->overlayPublic) {
            $hide = fn (array $block) => [...$block, 'data' => [...$block['data'], 'is_active' => false]];
            $deBlocks = array_map($hide, $deBlocks);
            $enBlocks = array_map($hide, $enBlocks);
        }

        return ['de' => $deBlocks, 'en' => $enBlocks];
    }

    /**
     * @return array<string, mixed>
     */
    protected function textImageData(string $heading, ?string $text, ?string $image, ?string $copyright): array
    {
        return array_filter([
            'heading' => $heading,
            'text' => $this->paragraphs($text),
            'image' => $image,
            'image_copyright' => $image ? $copyright : null,
            'jump_mark_label' => $heading,
        ], fn ($value) => $value !== null);
    }

    /**
     * Legacy texts are plain text with line breaks; the blocks render HTML.
     */
    protected function paragraphs(?string $text): ?string
    {
        if ($text === null || trim($text) === '' || $text !== strip_tags($text)) {
            return $text;
        }

        $lines = array_filter(array_map('trim', preg_split('/\R/u', $text)), fn ($line) => $line !== '');

        return implode('', array_map(fn ($line) => '<p>'.e($line).'</p>', $lines));
    }

    /**
     * @return array{de: ?string, en: ?string}
     */
    protected function hint(ParsedTile $tile): array
    {
        return ['de' => $tile->footnote, 'en' => $tile->footnoteEn];
    }

    /**
     * @return array<string>
     */
    protected function getValidBlockTypes(): array
    {
        $registeredBlocks = config('filament-fabricator.page-blocks.register', []);
        $validTypes = [];

        foreach ($registeredBlocks as $blockClass) {
            if (class_exists($blockClass) && method_exists($blockClass, 'getBlockSchema')) {
                try {
                    $schema = $blockClass::getBlockSchema();
                    if ($schema && method_exists($schema, 'getName')) {
                        $validTypes[] = $schema->getName();
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        return $validTypes;
    }

    /**
     * @param  array<string>  $validTypes
     */
    protected function validateBlockType(string $blockType, array $validTypes): string
    {
        if (in_array($blockType, $validTypes)) {
            return $blockType;
        }

        $fallbackType = 'text-image';
        if (in_array($fallbackType, $validTypes)) {
            if ($this->command) {
                $this->command->warn("Block type '{$blockType}' is not registered, falling back to '{$fallbackType}'");
            }

            return $fallbackType;
        }

        if (empty($validTypes)) {
            $errorMessage = "No valid block types registered. Cannot validate block type '{$blockType}'.";
            Log::error($errorMessage, [
                'invalid_block_type' => $blockType,
                'available_types' => $validTypes,
            ]);
            if ($this->command) {
                $this->command->error($errorMessage);
            }
            throw new \RuntimeException($errorMessage);
        }

        $safeFallback = $validTypes[0];
        Log::error("Block type '{$blockType}' and fallback '{$fallbackType}' are not registered, using '{$safeFallback}'", [
            'invalid_block_type' => $blockType,
            'fallback_type' => $fallbackType,
            'available_types' => $validTypes,
            'used_fallback' => $safeFallback,
        ]);
        if ($this->command) {
            $this->command->warn("Block type '{$blockType}' is not registered, and '{$fallbackType}' is also unavailable. Using '{$safeFallback}' as fallback.");
        }

        return $safeFallback;
    }

    protected function calculateSourceHash(ParsedTile $tile): string
    {
        $dataToHash = [
            'id' => $tile->id,
            'title' => $tile->title,
            'title_en' => $tile->titleEn,
            'description' => $tile->description,
            'description_en' => $tile->descriptionEn,
            'position' => $tile->position,
            'icon' => $tile->icon,
            'background_text' => $tile->backgroundText,
            'background_text_en' => $tile->backgroundTextEn,
            'contribution_text' => $tile->contributionText,
            'contribution_text_en' => $tile->contributionTextEn,
            'slider_data' => $tile->sliderData,
            'category_ids' => $tile->categoryIds,
            'handlungsdimension' => $tile->handlungsdimension,
            'sdg_ziel_ids' => $tile->sdgZielIds,
            'background_image' => $tile->backgroundImage,
            'background_image_copyright' => $tile->backgroundImageCopyright,
            'contribution_image' => $tile->contributionImage,
            'contribution_image_copyright' => $tile->contributionImageCopyright,
            'footnote' => $tile->footnote,
            'footnote_en' => $tile->footnoteEn,
            'overlay_public' => $tile->overlayPublic,
        ];

        return hash('sha256', json_encode($dataToHash, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected function downloadIcon(mixed $iconData): ?string
    {
        $systemUrl = $this->mediaDownloadService->extractSystemUrl($iconData);
        if (empty($systemUrl)) {
            return null;
        }

        $downloadedPath = $this->mediaDownloadService->downloadFile($systemUrl, 'tiles');
        if ($downloadedPath && $this->command) {
            $this->command->info("Downloaded icon: {$downloadedPath}");
        } elseif (! $downloadedPath && $this->command && $systemUrl) {
            $this->command->warn("Failed to download icon: {$systemUrl}");
        }

        return $downloadedPath;
    }

    protected function downloadImage(mixed $imageData, string $type): ?string
    {
        $systemUrl = $this->mediaDownloadService->extractSystemUrl($imageData);
        if (empty($systemUrl)) {
            return null;
        }

        $downloadedPath = $this->mediaDownloadService->downloadFile($systemUrl, $type);
        if ($downloadedPath && $this->command) {
            $this->command->info("Downloaded {$type} image: {$downloadedPath}");
        } elseif (! $downloadedPath && $this->command) {
            $this->command->warn("Failed to download {$type} image: {$systemUrl}");
        }

        return $downloadedPath;
    }

    /**
     * @param  array<int>  $originalIds
     * @param  array<string, int>  $idMap
     * @return array<int>
     */
    protected function mapCategoryIds(array $originalIds, array $idMap): array
    {
        return collect($originalIds)
            ->map(fn (int $id) => $idMap[$id] ?? null)
            ->filter()
            ->values()
            ->toArray();
    }

    /**
     * @param  array<int>  $originalIds
     * @param  array<int, int>  $idMap
     * @return array<int>
     */
    protected function mapSDGZielIds(array $originalIds, array $idMap): array
    {
        return collect($originalIds)
            ->map(fn (int $id) => $idMap[$id] ?? null)
            ->filter()
            ->values()
            ->toArray();
    }
}
