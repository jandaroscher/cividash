<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name;

    public bool $site_active = true;

    public ?string $favicon = null;

    public bool $english_translation_active = true;

    public bool $search_indexing = false;

    /**
     * The dashboard's own switch only counts where the environment allows indexing at all.
     */
    public function indexingAllowed(): bool
    {
        return config('dashboard.search_indexing') && $this->search_indexing && ! $this->servedOnForeignHost();
    }

    /**
     * A host that matches no dashboard falls back to the default one. When that dashboard has
     * its own domain, the foreign host is a duplicate and must stay out of search engines.
     */
    private function servedOnForeignHost(): bool
    {
        $request = request();
        $domain = $request->attributes->get('resolved_tenant')?->domain;
        // Seeded domains may keep "www." or capitals, which the tenant lookup ignores.
        $bare = fn (string $host): string => preg_replace('/^www\./', '', strtolower($host));

        return $request->attributes->get('resolved_tenant_by') === 'default'
            && filled($domain)
            && $bare($domain) !== $bare($request->getHost());
    }

    /**
     * Get the settings group name for this settings class.
     *
     * @return string The group name used to store and retrieve these settings ('general').
     */
    public static function group(): string
    {
        return 'general';
    }
}
