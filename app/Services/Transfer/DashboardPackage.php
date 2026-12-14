<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Transfer;

/**
 * What a dashboard package holds: a ZIP with `manifest.json`, `content.json` (the
 * dashboard's rows per table) and `media/<path>` (the library files). One definition
 * for exporter and importer, so both always agree on tables, order and references.
 */
final class DashboardPackage
{
    public const FORMAT = 'cividash-dashboard-package';

    public const VERSION = 1;

    /**
     * Tables of a dashboard in insert order, each with its columns that reference another
     * table of the package. A reference to the table itself is written in a second pass.
     */
    public const TABLES = [
        'media_folders' => ['parent_id' => 'media_folders'],
        'curator' => ['folder_id' => 'media_folders'],
        'handlungsdimensionen' => [],
        'sdg_ziele' => [],
        'category_groups' => [],
        'categories' => ['category_group_id' => 'category_groups'],
        'tiles' => ['handlungsdimension_id' => 'handlungsdimensionen'],
        'background_pages' => ['tile_id' => 'tiles'],
        'metric_definitions' => ['tile_id' => 'tiles'],
        'time_periods' => ['tile_id' => 'tiles'],
        'metric_values' => ['metric_definition_id' => 'metric_definitions', 'time_period_id' => 'time_periods'],
        'pages' => ['parent_id' => 'pages'],
        'navigations' => [],
        'footer_navigations' => [],
    ];

    /** The tile–category links, a pivot without tenant column. */
    public const PIVOT = 'category_tile';

    /** Columns that belong to the installation, not to the content. */
    public const DROPPED_COLUMNS = ['id', 'tenant_id', 'uploaded_by'];

    /**
     * Settings groups that travel with the content. Integration holds credentials and
     * tracking points at the source's own analytics, so both stay with each installation.
     */
    public const SETTINGS_GROUPS = ['general', 'branding', 'content', 'dashboard'];

    /** Operational switches the target keeps, e.g. a test instance is never indexed. */
    public const KEPT_SETTINGS = [['general', 'search_indexing'], ['general', 'site_active']];

    /** Settings that hold the id of a category group of the dashboard. */
    public const GROUP_SETTINGS = [['branding', 'tile_color_source_group_id'], ['branding', 'tile_background_category_group_id']];

    /**
     * Settings that hold paths of files on the public disk outside the media library, with
     * the keys that hold a path inside the value (null: the value itself is the path).
     */
    public const FILE_SETTINGS = [
        'branding.typography_custom_font_file' => null,
        'branding.font_faces' => ['src'],
        'content.hero_content' => ['url', 'image'],
    ];

    /**
     * JSON columns that point at other rows of the dashboard by id: navigation items at
     * pages (`page_id`), card grids at tiles (`tiles`).
     */
    public const ID_COLUMNS = [
        'pages' => ['blocks'],
        'tiles' => ['background_blocks'],
        'navigations' => ['navigation_items'],
        'footer_navigations' => ['footer_navigation_items'],
    ];

    /** File types a package may bring along; everything else could be served as a page. */
    public const FILE_EXTENSIONS = [
        'png', 'jpg', 'jpeg', 'jfif', 'gif', 'webp', 'avif', 'svg', 'ico', 'bmp', 'tif', 'tiff', 'heic', 'heif', 'json', 'lottie',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'woff', 'woff2', 'ttf', 'otf',
    ];

    /** Upper bound for content.json, so a crafted package cannot exhaust memory. */
    public const MAX_CONTENT_BYTES = 32 * 1024 * 1024;

    /**
     * Applies $map to every file path a setting holds, see FILE_SETTINGS.
     *
     * @param  \Closure(string): ?string  $map
     */
    public static function mapSettingFiles(string $group, string $name, mixed $value, \Closure $map): mixed
    {
        if (! array_key_exists("{$group}.{$name}", self::FILE_SETTINGS)) {
            return $value;
        }

        $keys = self::FILE_SETTINGS["{$group}.{$name}"];
        if ($keys === null) {
            return is_string($value) && $value !== '' ? $map($value) : $value;
        }

        $walk = function (mixed $data) use (&$walk, $keys, $map): mixed {
            if (! is_array($data)) {
                return $data;
            }
            foreach ($data as $key => $item) {
                $data[$key] = is_array($item) ? $walk($item)
                    : (in_array($key, $keys, true) && is_string($item) && $item !== '' ? $map($item) : $item);
            }

            return $data;
        };

        return $walk($value);
    }

    public static function allowedFile(mixed $path): bool
    {
        return is_string($path) && $path !== '' && ! str_contains($path, '..') && ! str_starts_with($path, '/')
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::FILE_EXTENSIONS, true);
    }
}
