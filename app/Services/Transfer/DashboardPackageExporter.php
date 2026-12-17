<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Transfer;

use App\Models\Tenant;
use App\Models\Theme;
use App\Services\Media\MediaLibrary;
use App\Settings\TenantAwareDatabaseSettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Writes the whole content of a dashboard into a package that DashboardPackageImporter
 * can load into another dashboard, on this or another installation.
 */
class DashboardPackageExporter
{
    /** @return string Path of the written ZIP file. */
    public function export(Tenant $tenant, ?string $path = null): string
    {
        $path ??= tempnam(sys_get_temp_dir(), 'dashboard-package');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Cannot write the package to {$path}.");
        }

        $temporary = [];
        try {
            [$tables, $settings] = $this->preferLibraryCopies(...$this->content($tenant));

            foreach ($tables['curator'] as $media) {
                if (! DashboardPackage::allowedFile($media['path'])) {
                    throw new RuntimeException("Media file {$media['path']} has a type a package cannot carry.");
                }
                if (! Storage::disk($media['disk'])->exists($media['path'])) {
                    throw new RuntimeException("Media file {$media['path']} is missing on disk {$media['disk']}.");
                }
                $this->addFile($zip, 'media/'.$media['path'], $media['disk'], $media['path'], $temporary);
            }

            $files = $this->referencedFiles($tables, $settings, array_column($tables['curator'], 'path'));
            foreach ($files as $file) {
                $this->addFile($zip, 'files/'.$file, 'public', $file, $temporary);
            }

            $content = [
                'tables' => $tables,
                'settings' => $settings,
                'files' => $files,
                'theme' => $tenant->theme_id ? Theme::find($tenant->theme_id)?->slug : null,
            ];
            $json = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (strlen($json) > DashboardPackage::MAX_CONTENT_BYTES) {
                throw new RuntimeException('The dashboard content is larger than a package can carry.');
            }
            $zip->addFromString('content.json', $json);
            $zip->addFromString('manifest.json', json_encode([
                'format' => DashboardPackage::FORMAT,
                'version' => DashboardPackage::VERSION,
                'schema' => DB::table('migrations')->orderByDesc('id')->value('migration'),
                'exported_at' => now()->toIso8601String(),
                'dashboard' => ['slug' => $tenant->slug, 'name' => $tenant->name],
                'counts' => array_map('count', $tables),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        } catch (Throwable $e) {
            // Drop the pending entries, so closing writes nothing.
            $zip->unchangeAll();
            $zip->close();
            array_map('unlink', $temporary);
            @unlink($path);
            throw $e;
        }

        $closed = $zip->close();
        array_map('unlink', $temporary);
        if (! $closed) {
            @unlink($path);
            throw new RuntimeException("Cannot write the package to {$path}.");
        }

        return $path;
    }

    /**
     * The dashboard's rows per table and its settings that travel with the content.
     *
     * @return array{array<string, list<array<string, mixed>>>, list<array{group: string, name: string, payload: string}>}
     */
    public function content(Tenant $tenant): array
    {
        // One snapshot of all tables, so a reference and the row it points at are read from the same state.
        // Inside an outer transaction PostgreSQL no longer accepts the level; that one decides.
        $outermost = DB::transactionLevel() === 0;

        return DB::transaction(function () use ($tenant, $outermost): array {
            if ($outermost && DB::getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }

            $tables = [];
            foreach (array_keys(DashboardPackage::TABLES) as $table) {
                $tables[$table] = DB::table($table)->where('tenant_id', $tenant->id)->orderBy('id')->get()
                    ->map(fn ($row) => (array) $row)->all();
            }
            $tables[DashboardPackage::PIVOT] = DB::table(DashboardPackage::PIVOT)
                ->whereIn('tile_id', array_column($tables['tiles'], 'id'))
                ->orderBy('tile_id')->orderBy('category_id')->get()->map(fn ($row) => (array) $row)->all();

            // Effective values, so the copy looks the same even where the target's defaults or theme differ.
            $repository = new TenantAwareDatabaseSettingsRepository(config('settings.repositories.database'));
            $settings = [];
            foreach (DashboardPackage::SETTINGS_GROUPS as $group) {
                foreach ($repository->effectivePropertiesFor($tenant, $group) as $name => $value) {
                    if (! in_array([$group, $name], DashboardPackage::KEPT_SETTINGS, true)) {
                        $settings[] = ['group' => $group, 'name' => $name, 'payload' => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)];
                    }
                }
            }

            return [$tables, $settings];
        });
    }

    /**
     * Files on the public disk that the dashboard references by path, outside its library.
     *
     * @return list<string>
     */
    public function filesOf(Tenant $tenant): array
    {
        [$tables, $settings] = $this->content($tenant);

        return $this->referencedFiles($tables, $settings, array_column($tables['curator'], 'path'));
    }

    /**
     * Points references to a file that the library has copied (its source_path) at the
     * library copy, so the package carries the file once. Only where both files are still
     * the same, since a replaced library item must not change what the content shows.
     *
     * @param  array<string, list<array<string, mixed>>>  $tables
     * @param  list<array{group: string, name: string, payload: string}>  $settings
     * @return array{array<string, list<array<string, mixed>>>, list<array{group: string, name: string, payload: string}>}
     */
    private function preferLibraryCopies(array $tables, array $settings): array
    {
        // Content paths resolve on the 'public' disk, so only copies there can stand in for them.
        $candidates = [];
        foreach ($tables['curator'] as $media) {
            $source = MediaLibrary::normalizePath((string) ($media['source_path'] ?? ''));
            if ($source !== '' && $media['disk'] === 'public') {
                $candidates[$source] ??= $media['path'];
            }
        }

        $copies = [];
        $this->mapReferences($tables, $settings, function (mixed $value) use ($candidates, &$copies): mixed {
            $path = is_string($value) && $value !== '' && ! MediaLibrary::isId($value) ? MediaLibrary::normalizePath($value) : null;
            if ($path !== null && isset($candidates[$path]) && ! array_key_exists($path, $copies)) {
                $copies[$path] = $this->sameFile($path, $candidates[$path]) ? $candidates[$path] : null;
            }

            return $value;
        });
        $copies = array_filter($copies);
        if ($copies === []) {
            return [$tables, $settings];
        }

        return $this->mapReferences($tables, $settings, fn (mixed $value): mixed => is_string($value) && $value !== '' && ! MediaLibrary::isId($value)
            ? ($copies[MediaLibrary::normalizePath($value)] ?? $value)
            : $value);
    }

    /**
     * Applies $map to every media reference in content rows and settings.
     *
     * @param  array<string, list<array<string, mixed>>>  $tables
     * @param  list<array{group: string, name: string, payload: string}>  $settings
     * @return array{array<string, list<array<string, mixed>>>, list<array{group: string, name: string, payload: string}>}
     */
    private function mapReferences(array $tables, array $settings, \Closure $map): array
    {
        $library = app(MediaLibrary::class);
        foreach ($tables as $table => $rows) {
            foreach (MediaLibrary::referenceColumns($table) as $column => $kind) {
                foreach ($rows as $i => $row) {
                    if (isset($row[$column])) {
                        $tables[$table][$i][$column] = $library->mapStoredColumn($row[$column], $kind, $map);
                    }
                }
            }
        }
        foreach ($settings as $i => $setting) {
            $value = json_decode($setting['payload'], true);
            $mapped = in_array([$setting['group'], $setting['name']], MediaLibrary::SETTINGS, true)
                ? $map($value)
                : DashboardPackage::mapSettingFiles($setting['group'], $setting['name'], $value, $map);
            if ($mapped !== $value) {
                $settings[$i]['payload'] = json_encode($mapped, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
        }

        return [$tables, $settings];
    }

    private function sameFile(string $source, string $copy): bool
    {
        $disk = Storage::disk('public');
        try {
            return $disk->exists($source) && $disk->exists($copy)
                && $disk->size($source) === $disk->size($copy)
                && is_string($sourceSum = $disk->checksum($source))
                && is_string($copySum = $disk->checksum($copy))
                && hash_equals($sourceSum, $copySum);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Adds a file by path instead of its content: the archive reads it only when it is
     * closed, so a library of several hundred megabytes never sits in memory. Files are
     * stored uncompressed, since images and PDFs are compressed already.
     *
     * @param  list<string>  $temporary  Copies of files from remote disks, deleted after close.
     */
    private function addFile(ZipArchive $zip, string $name, string $disk, string $path, array &$temporary): void
    {
        $storage = Storage::disk($disk);
        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            $source = $storage->path($path);
        } else {
            $source = $temporary[] = tempnam(sys_get_temp_dir(), 'dashboard-media');
            file_put_contents($source, $storage->readStream($path));
        }

        $zip->addFile($source, $name);
        $zip->setCompressionName($name, ZipArchive::CM_STORE);
    }

    /**
     * Files on the public disk that content or settings reference by path instead of a
     * library id (older content, the admin API, fonts, hero images), so the target gets
     * them too. Only files that exist and that a package may carry.
     *
     * @param  array<string, list<array<string, mixed>>>  $tables
     * @param  list<array{group: string, name: string, payload: string}>  $settings
     * @param  list<string>  $libraryPaths
     * @return list<string>
     */
    private function referencedFiles(array $tables, array $settings, array $libraryPaths): array
    {
        $library = app(MediaLibrary::class);
        $found = [];
        $collect = function (mixed $value) use (&$found, $libraryPaths): mixed {
            if (is_string($value) && $value !== '' && ! MediaLibrary::isId($value)) {
                $path = MediaLibrary::normalizePath($value);
                if (! in_array($path, $libraryPaths, true) && DashboardPackage::allowedFile($path) && Storage::disk('public')->exists($path)) {
                    $found[$path] = true;
                }
            }

            return $value;
        };

        foreach ($tables as $table => $rows) {
            foreach (MediaLibrary::referenceColumns($table) as $column => $kind) {
                foreach ($rows as $row) {
                    $library->mapStoredColumn($row[$column] ?? null, $kind, $collect);
                }
            }
        }

        foreach ($settings as $setting) {
            $value = json_decode($setting['payload'], true);
            if (in_array([$setting['group'], $setting['name']], MediaLibrary::SETTINGS, true)) {
                $collect($value);
            }
            DashboardPackage::mapSettingFiles($setting['group'], $setting['name'], $value, $collect);
        }

        return array_keys($found);
    }
}
