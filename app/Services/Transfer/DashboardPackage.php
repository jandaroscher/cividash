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

    /** Settings that hold a file path on the public disk outside the media library. */
    public const FILE_SETTINGS = [['branding', 'typography_custom_font_file']];
}
