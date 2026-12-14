<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Transfer;

use App\Models\Tenant;
use App\Models\Theme;
use App\Services\Media\MediaLibrary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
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

        $tables = [];
        foreach (array_keys(DashboardPackage::TABLES) as $table) {
            $tables[$table] = DB::table($table)->where('tenant_id', $tenant->id)->orderBy('id')->get()
                ->map(fn ($row) => (array) $row)->all();
        }
        $tables[DashboardPackage::PIVOT] = DB::table(DashboardPackage::PIVOT)
            ->whereIn('tile_id', array_column($tables['tiles'], 'id'))
            ->orderBy('tile_id')->orderBy('category_id')->get()->map(fn ($row) => (array) $row)->all();

        $temporary = [];
        foreach ($tables['curator'] as $media) {
            if (! Storage::disk($media['disk'])->exists($media['path'])) {
                throw new RuntimeException("Media file {$media['path']} is missing on disk {$media['disk']}.");
            }
            $this->addFile($zip, 'media/'.$media['path'], $media['disk'], $media['path'], $temporary);
        }

        $settings = DB::table('settings')->where('tenant_id', $tenant->id)
            ->whereIn('group', DashboardPackage::SETTINGS_GROUPS)->orderBy('id')->get(['group', 'name', 'payload'])
            ->reject(fn ($s) => in_array([$s->group, $s->name], DashboardPackage::KEPT_SETTINGS, true))
            ->map(fn ($s) => (array) $s)->values()->all();

        $files = $this->referencedFiles($tables, $settings, array_column($tables['curator'], 'path'));
        foreach ($files as $file) {
            $this->addFile($zip, 'files/'.$file, 'public', $file, $temporary);
        }

        foreach ($settings as $setting) {
            $file = in_array([$setting['group'], $setting['name']], DashboardPackage::FILE_SETTINGS, true)
                ? json_decode($setting['payload'], true) : null;
            if (is_string($file) && $file !== '' && ! in_array($file, $files, true) && Storage::disk('public')->exists($file)) {
                $this->addFile($zip, 'files/'.$file, 'public', $file, $temporary);
            }
        }

        $content = [
            'tables' => $tables,
            'settings' => $settings,
            'files' => $files,
            'theme' => $tenant->theme_id ? Theme::find($tenant->theme_id)?->slug : null,
        ];
        $zip->addFromString('content.json', json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $zip->addFromString('manifest.json', json_encode([
            'format' => DashboardPackage::FORMAT,
            'version' => DashboardPackage::VERSION,
            'exported_at' => now()->toIso8601String(),
            'dashboard' => ['slug' => $tenant->slug, 'name' => $tenant->name],
            'counts' => array_map('count', $tables),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $closed = $zip->close();
        array_map('unlink', $temporary);
        if (! $closed) {
            throw new RuntimeException("Cannot write the package to {$path}.");
        }

        return $path;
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
     * Files that content references by path instead of a library id (older content, the
     * admin API), so the target gets them too. Only files that exist on the public disk.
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
                if (! in_array($path, $libraryPaths, true) && ! str_contains($path, '..') && Storage::disk('public')->exists($path)) {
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
            if (in_array([$setting['group'], $setting['name']], MediaLibrary::SETTINGS, true)) {
                $collect(json_decode($setting['payload'], true));
            }
        }

        return array_keys($found);
    }
}
