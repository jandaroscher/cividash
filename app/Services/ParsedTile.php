<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services;

/**
 * DTO for parsed tile data.
 */
class ParsedTile
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?string $titleEn,
        public readonly ?string $description,
        public readonly ?string $descriptionEn,
        public readonly ?int $position,
        public readonly mixed $icon,
        public readonly ?string $backgroundText,
        public readonly ?string $backgroundTextEn,
        public readonly ?string $contributionText,
        public readonly ?string $contributionTextEn,
        public readonly array $sliderData,
        public readonly array $categoryIds,
        public readonly array $metricIds,
        public readonly ?string $handlungsdimension, // "grün", "gerecht", "produktiv"
        public readonly array $sdgZielIds,
        public readonly mixed $backgroundImage = null,
        public readonly ?string $backgroundImageCopyright = null,
        public readonly mixed $contributionImage = null,
        public readonly ?string $contributionImageCopyright = null,
        public readonly ?string $footnote = null,
        public readonly ?string $footnoteEn = null,
        // Legacy "public = Nein" keeps the tile on the dashboard but hides its overlay.
        public readonly bool $overlayPublic = true,
    ) {}
}
