<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Transfer;

use App\Models\Page;
use App\Models\Tenant;
use App\Models\Theme;
use App\Services\Media\MediaLibrary;
use App\Support\Media\TenantPathGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Loads a package from DashboardPackageExporter into a dashboard. The package replaces
 * the dashboard's content: everything is written in one transaction, so the dashboard
 * shows either the old or the new content, and a dry run rolls back at the end.
 */
class DashboardPackageImporter
{
    /** @var array<string, array<int, int>> Old id => new id, per table. */
    private array $ids = [];

    /** @var array<string, string> Old media path => new media path. */
    private array $paths = [];

    public function __construct(private readonly MediaLibrary $library) {}

    /** @throws RuntimeException when the file is not a dashboard package */
    public function import(Tenant $target, string $path, bool $dryRun): DashboardPackageReport
    {
        $this->ids = [];
        $this->paths = [];
        $zip = $this->open($path);
        $content = json_decode((string) $zip->getFromName('content.json'), true);
        $report = new DashboardPackageReport;

        $this->validate($content, $zip, $report);
        if ($report->errors !== []) {
            $zip->close();

            return $report;
        }

        $tables = $content['tables'];
        $directory = TenantPathGenerator::directory($target->id);
        foreach ($tables['curator'] as $media) {
            $this->paths[$media['path']] = $directory.'/'.basename($media['path']);
        }
        foreach ($content['files'] ?? [] as $file) {
            $this->paths[$file] = $directory.'/'.basename($file);
        }

        $oldFiles = DB::table('curator')->where('tenant_id', $target->id)->get(['disk', 'path'])
            ->reject(fn ($m) => in_array($m->path, $this->paths, true))->all();
        $oldPages = DB::table('pages')->where('tenant_id', $target->id)->pluck('id')->all();
        $written = [];

        DB::beginTransaction();
        try {
            $this->replaceRows($target, $tables, $report);
            $this->replaceSettings($target, $content['settings'], $report);
            $this->assignTheme($target, $content['theme'] ?? null, $report);

            if ($dryRun) {
                DB::rollBack();
                $zip->close();

                return $report;
            }

            foreach ($tables['curator'] as $media) {
                $disk = $this->disk($media['disk']);
                Storage::disk($disk)->put($this->paths[$media['path']], $zip->getFromName('media/'.$media['path']));
                $written[] = [$disk, $this->paths[$media['path']]];
            }
            foreach ($content['files'] ?? [] as $file) {
                Storage::disk('public')->put($this->paths[$file], $zip->getFromName('files/'.$file));
                $written[] = ['public', $this->paths[$file]];
            }
            foreach ($this->fileSettings($content['settings']) as $file) {
                if (($data = $zip->getFromName('files/'.$file)) !== false) {
                    Storage::disk('public')->put($file, $data);
                }
            }

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            foreach ($written as [$disk, $file]) {
                Storage::disk($disk)->delete($file);
            }
            $zip->close();
            throw $e;
        }
        $zip->close();

        foreach ($oldFiles as $file) {
            Storage::disk($this->disk($file->disk))->delete($file->path);
        }
        // Rows were written without model events, so the cached page responses are cleared here.
        Page::withoutGlobalScopes()->where('tenant_id', $target->id)->get()->each->flushContentCache();
        foreach ($oldPages as $id) {
            (new Page)->forceFill(['id' => $id, 'tenant_id' => $target->id])->flushContentCache();
        }

        return $report;
    }

    private function open(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.not_a_package'));
        }

        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        if (($manifest['format'] ?? null) !== DashboardPackage::FORMAT) {
            $zip->close();
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.not_a_package'));
        }
        if (($manifest['version'] ?? null) !== DashboardPackage::VERSION) {
            $zip->close();
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.unsupported_version', ['version' => (string) ($manifest['version'] ?? '?')]));
        }

        return $zip;
    }

    /** Checks the whole package before any row is touched, so a broken package changes nothing. */
    private function validate(mixed $content, ZipArchive $zip, DashboardPackageReport $report): void
    {
        $tables = array_merge(array_keys(DashboardPackage::TABLES), [DashboardPackage::PIVOT]);
        if (! is_array($content) || ! is_array($content['tables'] ?? null) || ! is_array($content['settings'] ?? null)) {
            $report->errors[] = __('filament.pages.dashboard_transfer.errors.invalid_content');

            return;
        }

        foreach ($tables as $table) {
            $rows = $content['tables'][$table] ?? null;
            if (! is_array($rows) || array_filter($rows, fn ($row) => ! is_array($row)) !== []) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.invalid_table', ['table' => $table]);

                continue;
            }
            // A package from a newer version may carry columns this installation lacks.
            $unknown = array_diff(array_keys(array_merge(...array_values($rows) ?: [[]])), Schema::getColumnListing($table));
            if ($unknown !== []) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.unknown_columns', ['table' => $table, 'columns' => implode(', ', $unknown)]);
            }
        }

        $names = array_map(fn ($media) => basename((string) ($media['path'] ?? '')), $content['tables']['curator'] ?? []);
        $files = $content['files'] ?? [];
        if (! is_array($files) || array_filter($files, fn ($f) => ! is_string($f) || $zip->locateName('files/'.$f) === false) !== []) {
            $report->errors[] = __('filament.pages.dashboard_transfer.errors.invalid_content');
        }
        $names = array_merge($names, array_map(fn ($f) => basename((string) $f), is_array($files) ? $files : []));

        foreach (array_unique(array_diff_assoc($names, array_unique($names))) as $name) {
            $report->errors[] = __('filament.pages.dashboard_transfer.errors.duplicate_file', ['name' => $name]);
        }

        foreach ($content['tables']['curator'] ?? [] as $media) {
            if (! is_string($media['path'] ?? null) || $zip->locateName('media/'.$media['path']) === false) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.missing_file', ['path' => (string) ($media['path'] ?? '?')]);
            }
        }
    }

    /** @param array<string, list<array<string, mixed>>> $tables */
    private function replaceRows(Tenant $target, array $tables, DashboardPackageReport $report): void
    {
        $tileIds = DB::table('tiles')->where('tenant_id', $target->id)->pluck('id');
        $deletedLinks = DB::table(DashboardPackage::PIVOT)->whereIn('tile_id', $tileIds)->delete();
        foreach (array_reverse(array_keys(DashboardPackage::TABLES)) as $table) {
            $report->counts[$table] = ['deleted' => DB::table($table)->where('tenant_id', $target->id)->delete(), 'created' => 0];
        }

        foreach (DashboardPackage::TABLES as $table => $references) {
            $selfReferences = [];
            foreach ($tables[$table] as $row) {
                $oldId = (int) $row['id'];
                $row = array_diff_key($row, array_flip(DashboardPackage::DROPPED_COLUMNS));
                $row['tenant_id'] = $target->id;

                foreach ($references as $column => $referenced) {
                    if ($row[$column] === null) {
                        continue;
                    }
                    if ($referenced === $table) {
                        $selfReferences[$oldId][$column] = (int) $row[$column];
                        $row[$column] = null;
                    } else {
                        $row[$column] = $this->newId($referenced, $row[$column], "{$table}.{$column}", $report);
                    }
                }

                foreach (MediaLibrary::referenceColumns($table) as $column => $kind) {
                    if (array_key_exists($column, $row)) {
                        $row[$column] = $this->library->mapStoredColumn($row[$column], $kind, $this->mapMedia(...));
                    }
                }

                if ($table === 'curator') {
                    $row['path'] = $this->paths[$row['path']];
                    $row['directory'] = dirname($row['path']);
                    $row['disk'] = $this->disk($row['disk']);
                    $row['source_path'] = null;
                }

                $this->ids[$table][$oldId] = DB::table($table)->insertGetId($row);
                $report->counts[$table]['created']++;
            }

            foreach ($selfReferences as $oldId => $columns) {
                DB::table($table)->where('id', $this->ids[$table][$oldId])->update(array_map(
                    fn ($old) => $this->newId($table, $old, $table, $report),
                    $columns,
                ));
            }
        }

        $links = 0;
        foreach ($tables[DashboardPackage::PIVOT] as $link) {
            $tile = $this->ids['tiles'][(int) $link['tile_id']] ?? null;
            $category = $this->ids['categories'][(int) $link['category_id']] ?? null;
            if ($tile !== null && $category !== null) {
                DB::table(DashboardPackage::PIVOT)->insert(['tile_id' => $tile, 'category_id' => $category]);
                $links++;
            }
        }
        $report->counts[DashboardPackage::PIVOT] = ['deleted' => $deletedLinks, 'created' => $links];
    }

    /** @param list<array{group: string, name: string, payload: string}> $settings */
    private function replaceSettings(Tenant $target, array $settings, DashboardPackageReport $report): void
    {
        $kept = DashboardPackage::KEPT_SETTINGS;
        $deleted = DB::table('settings')->where('tenant_id', $target->id)->whereIn('group', DashboardPackage::SETTINGS_GROUPS)->get(['id', 'group', 'name'])
            ->reject(fn ($s) => in_array([$s->group, $s->name], $kept, true))->pluck('id');
        DB::table('settings')->whereIn('id', $deleted)->delete();

        $created = 0;
        foreach ($settings as $setting) {
            $key = [$setting['group'] ?? null, $setting['name'] ?? null];
            if (! in_array($key[0], DashboardPackage::SETTINGS_GROUPS, true) || in_array($key, $kept, true)) {
                continue;
            }

            $payload = $setting['payload'];
            if (in_array($key, DashboardPackage::GROUP_SETTINGS, true)) {
                $old = json_decode($payload, true);
                $payload = json_encode($old === null ? null : $this->newId('category_groups', $old, implode('.', $key), $report));
            } elseif (in_array($key, MediaLibrary::SETTINGS, true)) {
                $payload = json_encode($this->mapMedia(json_decode($payload, true)), JSON_UNESCAPED_SLASHES);
            }

            DB::table('settings')->insert(['group' => $key[0], 'name' => $key[1], 'payload' => $payload, 'locked' => false, 'tenant_id' => $target->id]);
            $created++;
        }
        $report->counts['settings'] = ['deleted' => $deleted->count(), 'created' => $created];
    }

    private function assignTheme(Tenant $target, ?string $slug, DashboardPackageReport $report): void
    {
        if ($slug === null) {
            return;
        }

        $theme = Theme::where('slug', $slug)->first();
        if ($theme === null) {
            $report->warnings[] = __('filament.pages.dashboard_transfer.warnings.missing_theme', ['theme' => $slug]);

            return;
        }
        DB::table('tenants')->where('id', $target->id)->update(['theme_id' => $theme->id]);
    }

    /** Maps a media reference (library id or file path) to the target's copy. */
    private function mapMedia(mixed $value): mixed
    {
        if (MediaLibrary::isId($value)) {
            return $this->ids['curator'][(int) $value] ?? null;
        }

        return is_string($value) && $value !== '' ? ($this->paths[MediaLibrary::normalizePath($value)] ?? $value) : $value;
    }

    private function newId(string $table, mixed $old, string $where, DashboardPackageReport $report): ?int
    {
        $new = $this->ids[$table][(int) $old] ?? null;
        if ($new === null) {
            $report->warnings[] = __('filament.pages.dashboard_transfer.warnings.dangling_reference', ['reference' => $where, 'id' => (string) $old]);
        }

        return $new;
    }

    /** @return list<string> */
    private function fileSettings(array $settings): array
    {
        return collect($settings)
            ->filter(fn ($s) => in_array([$s['group'], $s['name']], DashboardPackage::FILE_SETTINGS, true))
            ->map(fn ($s) => json_decode($s['payload'], true))
            ->filter(fn ($file) => is_string($file) && $file !== '' && ! str_contains($file, '..'))
            ->values()->all();
    }

    /** The source's disk where this installation has it, otherwise the public disk. */
    private function disk(string $disk): string
    {
        return config("filesystems.disks.{$disk}") !== null ? $disk : 'public';
    }
}
